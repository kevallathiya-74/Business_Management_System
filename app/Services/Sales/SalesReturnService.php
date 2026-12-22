<?php

namespace App\Services\Sales;

use App\Enums\AddressType;
use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesCreditNote;
use App\Models\SalesReturn;
use App\Services\GST\GstCalculatorService;
use App\Services\Inventory\StockService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalesReturnService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly GstCalculatorService $gstCalculator,
    ) {}

    public function create(array $data, int $userId, bool $confirm = false, bool $generateCreditNote = true): SalesReturn
    {
        return DB::transaction(function () use ($data, $userId, $confirm, $generateCreditNote): SalesReturn {
            $branch = Branch::findOrFail($data['branch_id']);
            $customer = Customer::with('addresses')->findOrFail($data['customer_id']);

            $returnNumber = $this->generateSequenceNumber(
                SalesReturn::class,
                'return_number',
                "SR-{$branch->code}",
                $branch->business_id,
                Carbon::parse($data['return_date'])
            );

            $computed = $this->computeTotals($branch, $customer, $data['items']);

            $salesReturn = SalesReturn::create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'warehouse_id' => $data['warehouse_id'],
                'customer_id' => $customer->id,
                'sales_invoice_id' => $data['sales_invoice_id'] ?? null,
                'return_number' => $returnNumber,
                'return_date' => $data['return_date'],
                'status' => DocumentStatus::DRAFT,
                'is_interstate' => $computed['is_interstate'],
                'subtotal' => $computed['totals']['subtotal'],
                'taxable_amount' => $computed['totals']['taxable_amount'],
                'cgst_amount' => $computed['totals']['cgst_amount'],
                'sgst_amount' => $computed['totals']['sgst_amount'],
                'igst_amount' => $computed['totals']['igst_amount'],
                'cess_amount' => $computed['totals']['cess_amount'],
                'total_tax' => $computed['totals']['total_tax'],
                'total_amount' => $computed['totals']['total_amount'],
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $salesReturn->items()->createMany($computed['items']);

            if ($confirm) {
                return $this->confirm($salesReturn, $userId, $generateCreditNote);
            }

            return $salesReturn->load(['items.product', 'items.unit', 'customer', 'branch', 'warehouse', 'creditNotes']);
        });
    }

    public function confirm(SalesReturn $salesReturn, int $userId, bool $generateCreditNote = true): SalesReturn
    {
        return DB::transaction(function () use ($salesReturn, $userId, $generateCreditNote): SalesReturn {
            $locked = SalesReturn::with(['items.product', 'branch', 'creditNotes'])
                ->lockForUpdate()
                ->findOrFail($salesReturn->id);

            if ($locked->status !== DocumentStatus::DRAFT) {
                throw new RuntimeException('Only draft sales returns can be confirmed.');
            }

            foreach ($locked->items as $item) {
                $avgCost = $this->stockService->getAverageCost($locked->warehouse_id, $item->product_id);
                $unitCost = (float) $avgCost > 0
                    ? $avgCost
                    : (string) ($item->product?->purchase_price ?? $item->unit_price);

                $this->stockService->addStock(
                    businessId: $locked->business_id,
                    warehouseId: $locked->warehouse_id,
                    productId: $item->product_id,
                    quantity: $item->quantity,
                    unitCost: $unitCost,
                    movementType: StockMovementType::SALES_RETURN,
                    referenceType: SalesReturn::class,
                    referenceId: $locked->id,
                    notes: "Sales Return {$locked->return_number}",
                    createdBy: $userId,
                );
            }

            $locked->update(['status' => DocumentStatus::CONFIRMED]);

            if ($generateCreditNote && $locked->creditNotes->isEmpty()) {
                $creditNoteNumber = $this->generateSequenceNumber(
                    SalesCreditNote::class,
                    'credit_note_number',
                    "CN-{$locked->branch->code}",
                    $locked->business_id,
                    Carbon::parse($locked->return_date)
                );

                SalesCreditNote::create([
                    'business_id' => $locked->business_id,
                    'branch_id' => $locked->branch_id,
                    'customer_id' => $locked->customer_id,
                    'sales_return_id' => $locked->id,
                    'sales_invoice_id' => $locked->sales_invoice_id,
                    'credit_note_number' => $creditNoteNumber,
                    'credit_note_date' => $locked->return_date,
                    'status' => DocumentStatus::CONFIRMED,
                    'subtotal' => $locked->taxable_amount,
                    'total_tax' => $locked->total_tax,
                    'total_amount' => $locked->total_amount,
                    'reason' => $locked->reason ?? "Credit note for {$locked->return_number}",
                    'notes' => $locked->notes,
                    'created_by' => $userId,
                ]);
            }

            return $locked->load(['items.product', 'items.unit', 'customer', 'branch', 'warehouse', 'creditNotes']);
        });
    }

    private function computeTotals(Branch $branch, Customer $customer, array $items): array
    {
        $billing = $customer->addresses->firstWhere('address_type', AddressType::BILLING)
            ?? $customer->addresses->first();
        $customerStateCode = $billing?->state_code
            ?? (($customer->gstin && strlen($customer->gstin) >= 2) ? substr($customer->gstin, 0, 2) : null);

        $isInterstate = $this->gstCalculator->isInterstate($branch->state_code, $customerStateCode);

        $productIds = collect($items)->pluck('product_id')->unique()->all();
        $products = Product::with('gstRate')->whereIn('id', $productIds)->get()->keyBy('id');

        $calculatedLines = [];
        $itemPayloads = [];

        foreach ($items as $row) {
            /** @var Product $product */
            $product = $products->get($row['product_id']);
            if (! $product) {
                throw new RuntimeException('Selected product not found.');
            }

            $gstRate = $product->gstRate;
            $gstPercent = $gstRate
                ? (string) ((float) $gstRate->igst_rate > 0 ? $gstRate->igst_rate : ((float) $gstRate->cgst_rate + (float) $gstRate->sgst_rate))
                : '0';
            $cessPercent = $gstRate ? (string) $gstRate->cess_rate : '0';

            $calc = $this->gstCalculator->calculateLine(
                quantity: (string) $row['quantity'],
                unitPrice: (string) $row['unit_price'],
                gstRatePercent: $gstPercent,
                isInterstate: $isInterstate,
                isTaxInclusive: false,
                discountPercent: '0',
                discountAmount: '0',
                cessRatePercent: $cessPercent,
            );

            $calculatedLines[] = $calc;
            $itemPayloads[] = [
                'product_id' => $product->id,
                'unit_id' => $product->unit_id,
                'quantity' => (string) $row['quantity'],
                'unit_price' => (string) $row['unit_price'],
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

        return [
            'is_interstate' => $isInterstate,
            'items' => $itemPayloads,
            'totals' => $docTotals,
        ];
    }

    private function generateSequenceNumber(string $modelClass, string $column, string $prefixBase, int $businessId, Carbon $date): string
    {
        $fyStartYear = $date->month >= 4 ? $date->year : $date->year - 1;
        $fy = sprintf('%02d%02d', $fyStartYear % 100, ($fyStartYear + 1) % 100);
        $prefix = "{$prefixBase}-{$fy}-";

        $lastNumber = $modelClass::withTrashed()
            ->where('business_id', $businessId)
            ->where($column, 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value($column);

        $nextSeq = 1;
        if ($lastNumber && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
