<?php

namespace App\Services\Sales;

use App\Enums\AddressType;
use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Services\GST\GstCalculatorService;
use App\Services\Inventory\StockService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesInvoiceService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly GstCalculatorService $gstCalculator,
    ) {}

    public function create(array $data, int $userId, bool $confirm = false): SalesInvoice
    {
        return DB::transaction(function () use ($data, $userId, $confirm): SalesInvoice {
            $branch = Branch::findOrFail($data['branch_id']);
            $customer = Customer::with('addresses')->findOrFail($data['customer_id']);

            $invoiceNumber = $this->generateInvoiceNumber($branch, Carbon::parse($data['invoice_date']));
            $computed = $this->computeTotals($branch, $customer, $data);

            $invoice = SalesInvoice::create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'warehouse_id' => $data['warehouse_id'],
                'customer_id' => $customer->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => DocumentStatus::DRAFT,
                'is_interstate' => $computed['is_interstate'],
                'subtotal' => $computed['totals']['subtotal'],
                'discount_percent' => $data['discount_percent'] ?? 0,
                'discount_amount' => $computed['totals']['discount_amount'],
                'taxable_amount' => $computed['totals']['taxable_amount'],
                'cgst_amount' => $computed['totals']['cgst_amount'],
                'sgst_amount' => $computed['totals']['sgst_amount'],
                'igst_amount' => $computed['totals']['igst_amount'],
                'cess_amount' => $computed['totals']['cess_amount'],
                'total_tax' => $computed['totals']['total_tax'],
                'round_off' => $computed['round_off'],
                'total_amount' => $computed['grand_total'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $invoice->items()->createMany($computed['items']);

            if ($confirm) {
                return $this->confirm($invoice, $userId);
            }

            return $invoice->load(['items.product', 'items.unit', 'customer', 'branch', 'warehouse']);
        });
    }

    public function update(SalesInvoice $invoice, array $data, int $userId, bool $confirm = false): SalesInvoice
    {
        return DB::transaction(function () use ($invoice, $data, $userId, $confirm): SalesInvoice {
            $locked = SalesInvoice::lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status !== DocumentStatus::DRAFT) {
                throw new RuntimeException('Only draft sales invoices can be edited.');
            }

            $branch = Branch::findOrFail($data['branch_id']);
            $customer = Customer::with('addresses')->findOrFail($data['customer_id']);
            $computed = $this->computeTotals($branch, $customer, $data);

            $locked->update([
                'branch_id' => $branch->id,
                'warehouse_id' => $data['warehouse_id'],
                'customer_id' => $customer->id,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'is_interstate' => $computed['is_interstate'],
                'subtotal' => $computed['totals']['subtotal'],
                'discount_percent' => $data['discount_percent'] ?? 0,
                'discount_amount' => $computed['totals']['discount_amount'],
                'taxable_amount' => $computed['totals']['taxable_amount'],
                'cgst_amount' => $computed['totals']['cgst_amount'],
                'sgst_amount' => $computed['totals']['sgst_amount'],
                'igst_amount' => $computed['totals']['igst_amount'],
                'cess_amount' => $computed['totals']['cess_amount'],
                'total_tax' => $computed['totals']['total_tax'],
                'round_off' => $computed['round_off'],
                'total_amount' => $computed['grand_total'],
                'notes' => $data['notes'] ?? null,
            ]);

            $locked->items()->delete();
            $locked->items()->createMany($computed['items']);

            if ($confirm) {
                return $this->confirm($locked, $userId);
            }

            return $locked->load(['items.product', 'items.unit', 'customer', 'branch', 'warehouse']);
        });
    }

    public function confirm(SalesInvoice $invoice, int $userId): SalesInvoice
    {
        return DB::transaction(function () use ($invoice, $userId): SalesInvoice {
            $locked = SalesInvoice::with('items')->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status !== DocumentStatus::DRAFT) {
                throw new RuntimeException('Only draft sales invoices can be confirmed.');
            }

            foreach ($locked->items as $item) {
                $this->stockService->deductStock(
                    businessId: $locked->business_id,
                    warehouseId: $locked->warehouse_id,
                    productId: $item->product_id,
                    quantity: $item->quantity,
                    movementType: StockMovementType::SALE,
                    referenceType: SalesInvoice::class,
                    referenceId: $locked->id,
                    notes: "Sales Invoice {$locked->invoice_number}",
                    createdBy: $userId,
                );
            }

            $locked->update(['status' => DocumentStatus::CONFIRMED]);

            return $locked->load(['items.product', 'items.unit', 'customer', 'branch', 'warehouse']);
        });
    }

    public function cancel(SalesInvoice $invoice, int $userId): SalesInvoice
    {
        return DB::transaction(function () use ($invoice, $userId): SalesInvoice {
            $locked = SalesInvoice::with('items')->lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status === DocumentStatus::CANCELLED) {
                throw new RuntimeException('Sales invoice is already cancelled.');
            }

            if ($locked->status === DocumentStatus::CONFIRMED) {
                foreach ($locked->items as $item) {
                    $avgCost = $this->stockService->getAverageCost($locked->warehouse_id, $item->product_id);
                    $this->stockService->addStock(
                        businessId: $locked->business_id,
                        warehouseId: $locked->warehouse_id,
                        productId: $item->product_id,
                        quantity: $item->quantity,
                        unitCost: $avgCost,
                        movementType: StockMovementType::ADJUSTMENT_IN,
                        referenceType: SalesInvoice::class,
                        referenceId: $locked->id,
                        notes: "Cancelled Sales Invoice {$locked->invoice_number}",
                        createdBy: $userId,
                    );
                }
            }

            $locked->update(['status' => DocumentStatus::CANCELLED]);

            return $locked;
        });
    }

    private function computeTotals(Branch $branch, Customer $customer, array $data): array
    {
        $customerStateCode = $this->resolveCustomerStateCode($customer);
        $isInterstate = $this->gstCalculator->isInterstate($branch->state_code, $customerStateCode);

        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $products = Product::with(['hsnCode', 'gstRate'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $invoiceDiscountPct = (float) ($data['discount_percent'] ?? 0);
        $calculatedLines = [];
        $itemPayloads = [];

        foreach ($data['items'] as $row) {
            /** @var Product $product */
            $product = $products->get($row['product_id']);
            if (! $product) {
                throw new RuntimeException('Selected product not found.');
            }

            $qty = (string) $row['quantity'];
            $unitPrice = (string) $row['unit_price'];
            $lineDiscPct = (float) ($row['discount_percent'] ?? 0);

            // Combine line discount and invoice-level discount before GST
            $gross = (float) $qty * (float) $unitPrice;
            $lineDiscAmt = $gross * ($lineDiscPct / 100);
            $afterLineDisc = $gross - $lineDiscAmt;
            $invDiscAmt = $afterLineDisc * ($invoiceDiscountPct / 100);
            $totalLineDiscAmt = round($lineDiscAmt + $invDiscAmt, 2);

            $gstRate = $product->gstRate;
            $gstPercent = $gstRate
                ? (string) ((float) $gstRate->igst_rate > 0 ? $gstRate->igst_rate : ((float) $gstRate->cgst_rate + (float) $gstRate->sgst_rate))
                : '0';
            $cessPercent = $gstRate ? (string) $gstRate->cess_rate : '0';

            $calc = $this->gstCalculator->calculateLine(
                quantity: $qty,
                unitPrice: $unitPrice,
                gstRatePercent: $gstPercent,
                isInterstate: $isInterstate,
                isTaxInclusive: false,
                discountPercent: '0',
                discountAmount: number_format($totalLineDiscAmt, 2, '.', ''),
                cessRatePercent: $cessPercent,
            );

            $calculatedLines[] = $calc;
            $itemPayloads[] = [
                'product_id' => $product->id,
                'unit_id' => $product->unit_id,
                'hsn_code' => $product->hsnCode?->code,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_percent' => $lineDiscPct,
                'discount_amount' => $calc['discount_amount'],
                'taxable_amount' => $calc['taxable_amount'],
                'cgst_rate' => $calc['cgst_rate'],
                'sgst_rate' => $calc['sgst_rate'],
                'igst_rate' => $calc['igst_rate'],
                'cess_rate' => $calc['cess_rate'],
                'cgst_amount' => $calc['cgst_amount'],
                'sgst_amount' => $calc['sgst_amount'],
                'igst_amount' => $calc['igst_amount'],
                'cess_amount' => $calc['cess_amount'],
                'total_amount' => $calc['total_amount'],
            ];
        }

        $docTotals = $this->gstCalculator->calculateDocument($calculatedLines, applyRoundOff: false);
        $roundOff = round((float) ($data['round_off'] ?? 0), 2);
        $grandTotal = round((float) $docTotals['taxable_amount'] + (float) $docTotals['total_tax'] + $roundOff, 2);

        return [
            'is_interstate' => $isInterstate,
            'items' => $itemPayloads,
            'totals' => $docTotals,
            'round_off' => number_format($roundOff, 2, '.', ''),
            'grand_total' => number_format($grandTotal, 2, '.', ''),
        ];
    }

    private function resolveCustomerStateCode(Customer $customer): ?string
    {
        $billing = $customer->addresses
            ->firstWhere('address_type', AddressType::BILLING)
            ?? $customer->addresses->first();

        if ($billing?->state_code) {
            return $billing->state_code;
        }

        if ($customer->gstin && strlen($customer->gstin) >= 2) {
            return substr($customer->gstin, 0, 2);
        }

        return null;
    }

    private function generateInvoiceNumber(Branch $branch, Carbon $date): string
    {
        $fyStartYear = $date->month >= 4 ? $date->year : $date->year - 1;
        $fy = sprintf('%02d%02d', $fyStartYear % 100, ($fyStartYear + 1) % 100);
        $prefix = "INV-{$branch->code}-{$fy}-";

        $lastNumber = SalesInvoice::withTrashed()
            ->where('business_id', $branch->business_id)
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($lastNumber && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
