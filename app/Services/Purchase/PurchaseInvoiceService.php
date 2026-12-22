<?php

namespace App\Services\Purchase;

use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GST\GstCalculatorService;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseInvoiceService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly GstCalculatorService $gstCalculator,
    ) {}

    public function create(
        int $businessId,
        Branch $branch,
        Warehouse $warehouse,
        User $user,
        array $validated,
        bool $confirmImmediately = false,
    ): PurchaseInvoice {
        return DB::transaction(function () use ($businessId, $branch, $warehouse, $user, $validated, $confirmImmediately): PurchaseInvoice {
            $supplier = Supplier::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->with('addresses')
                ->findOrFail((int) $validated['supplier_id']);

            $supplierStateCode = $supplier->addresses->firstWhere('is_default', true)?->state_code
                ?? $supplier->addresses->first()?->state_code;

            $isInterstate = $this->gstCalculator->isInterstate($supplierStateCode, $branch->state_code);

            [$itemsPayload, $docTotals] = $this->calculateItemsAndTotals(
                $businessId,
                $validated['items'],
                $isInterstate
            );

            $invoiceNumber = $this->generateInvoiceNumber($businessId, $branch);

            $invoice = PurchaseInvoice::create([
                'business_id' => $businessId,
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $supplier->id,
                'invoice_number' => $invoiceNumber,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'] ?? null,
                'status' => $confirmImmediately ? DocumentStatus::CONFIRMED->value : DocumentStatus::DRAFT->value,
                'is_interstate' => $isInterstate,
                'subtotal' => $docTotals['subtotal'],
                'discount_percent' => '0.00',
                'discount_amount' => $docTotals['discount_amount'],
                'taxable_amount' => $docTotals['taxable_amount'],
                'cgst_amount' => $docTotals['cgst_amount'],
                'sgst_amount' => $docTotals['sgst_amount'],
                'igst_amount' => $docTotals['igst_amount'],
                'cess_amount' => $docTotals['cess_amount'],
                'total_tax' => $docTotals['total_tax'],
                'round_off' => $docTotals['round_off'],
                'total_amount' => $docTotals['total_amount'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            foreach ($itemsPayload as $item) {
                $invoice->items()->create($item);
            }

            if ($confirmImmediately) {
                $invoice->load('items');
                $this->applyStockInbound($invoice, $user);
            }

            return $invoice->fresh(['branch', 'warehouse', 'supplier', 'items.product', 'items.unit']);
        });
    }

    public function updateDraft(
        PurchaseInvoice $invoice,
        Branch $branch,
        Warehouse $warehouse,
        array $validated,
    ): PurchaseInvoice {
        return DB::transaction(function () use ($invoice, $branch, $warehouse, $validated): PurchaseInvoice {
            $locked = PurchaseInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== DocumentStatus::DRAFT) {
                throw new RuntimeException('Only draft purchase invoices can be edited.');
            }

            $supplier = Supplier::query()
                ->where('business_id', $locked->business_id)
                ->with('addresses')
                ->findOrFail((int) $validated['supplier_id']);

            $supplierStateCode = $supplier->addresses->firstWhere('is_default', true)?->state_code
                ?? $supplier->addresses->first()?->state_code;

            $isInterstate = $this->gstCalculator->isInterstate($supplierStateCode, $branch->state_code);

            [$itemsPayload, $docTotals] = $this->calculateItemsAndTotals(
                $locked->business_id,
                $validated['items'],
                $isInterstate
            );

            $locked->update([
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'supplier_id' => $supplier->id,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'invoice_date' => $validated['invoice_date'],
                'due_date' => $validated['due_date'] ?? null,
                'is_interstate' => $isInterstate,
                'subtotal' => $docTotals['subtotal'],
                'discount_amount' => $docTotals['discount_amount'],
                'taxable_amount' => $docTotals['taxable_amount'],
                'cgst_amount' => $docTotals['cgst_amount'],
                'sgst_amount' => $docTotals['sgst_amount'],
                'igst_amount' => $docTotals['igst_amount'],
                'cess_amount' => $docTotals['cess_amount'],
                'total_tax' => $docTotals['total_tax'],
                'round_off' => $docTotals['round_off'],
                'total_amount' => $docTotals['total_amount'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $locked->items()->delete();
            foreach ($itemsPayload as $item) {
                $locked->items()->create($item);
            }

            return $locked->fresh(['branch', 'warehouse', 'supplier', 'items.product', 'items.unit']);
        });
    }

    public function confirm(PurchaseInvoice $invoice, User $user): PurchaseInvoice
    {
        return DB::transaction(function () use ($invoice, $user): PurchaseInvoice {
            $locked = PurchaseInvoice::query()
                ->with('items')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== DocumentStatus::DRAFT) {
                throw new RuntimeException('Only draft purchase invoices can be confirmed.');
            }

            $locked->update(['status' => DocumentStatus::CONFIRMED->value]);
            $this->applyStockInbound($locked, $user);

            return $locked->fresh(['branch', 'warehouse', 'supplier', 'items']);
        });
    }

    public function cancel(PurchaseInvoice $invoice, User $user): PurchaseInvoice
    {
        return DB::transaction(function () use ($invoice, $user): PurchaseInvoice {
            $locked = PurchaseInvoice::query()
                ->with('items')
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === DocumentStatus::CANCELLED) {
                throw new RuntimeException('Purchase invoice is already cancelled.');
            }

            if ($locked->status === DocumentStatus::CONFIRMED) {
                foreach ($locked->items as $item) {
                    $this->stockService->deductStock(
                        businessId: (int) $locked->business_id,
                        warehouseId: (int) $locked->warehouse_id,
                        productId: (int) $item->product_id,
                        quantity: $item->quantity,
                        movementType: StockMovementType::ADJUSTMENT_OUT,
                        referenceType: 'purchase_invoice_cancel',
                        referenceId: (int) $locked->id,
                        notes: "Cancelled Purchase Invoice {$locked->invoice_number}",
                        createdBy: $user->id,
                    );
                }
            }

            $locked->update(['status' => DocumentStatus::CANCELLED->value]);

            return $locked->fresh();
        });
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, string>}
     */
    private function calculateItemsAndTotals(int $businessId, array $rawItems, bool $isInterstate): array
    {
        $productIds = collect($rawItems)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->all();
        $products = Product::query()
            ->where('business_id', $businessId)
            ->with(['gstRate', 'hsnCode', 'unit'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $itemsPayload = [];
        $calculatedLines = [];

        foreach ($rawItems as $rawItem) {
            $product = $products->get((int) $rawItem['product_id']);
            if (! $product) {
                throw new RuntimeException('Selected product does not belong to this business.');
            }

            $gstRate = $product->gstRate;
            $gstPercent = $gstRate
                ? (string) ((float) $gstRate->igst_rate > 0 ? $gstRate->igst_rate : ((float) $gstRate->cgst_rate + (float) $gstRate->sgst_rate))
                : '0';
            $cessPercent = $gstRate ? (string) $gstRate->cess_rate : '0';

            $line = $this->gstCalculator->calculateLine(
                quantity: $rawItem['quantity'],
                unitPrice: $rawItem['unit_cost'],
                gstRatePercent: $gstPercent,
                isInterstate: $isInterstate,
                isTaxInclusive: false,
                discountPercent: $rawItem['discount_percent'] ?? '0',
                discountAmount: '0',
                cessRatePercent: $cessPercent,
            );

            $calculatedLines[] = $line;

            $itemsPayload[] = [
                'product_id' => $product->id,
                'unit_id' => $product->unit_id,
                'hsn_code' => $product->hsnCode?->code,
                'quantity' => number_format((float) $rawItem['quantity'], 4, '.', ''),
                'unit_cost' => number_format((float) $rawItem['unit_cost'], 4, '.', ''),
                'discount_percent' => number_format((float) ($rawItem['discount_percent'] ?? 0), 2, '.', ''),
                'discount_amount' => $line['discount_amount'],
                'taxable_amount' => $line['taxable_amount'],
                'cgst_rate' => $line['cgst_rate'],
                'sgst_rate' => $line['sgst_rate'],
                'igst_rate' => $line['igst_rate'],
                'cess_rate' => $line['cess_rate'],
                'cgst_amount' => $line['cgst_amount'],
                'sgst_amount' => $line['sgst_amount'],
                'igst_amount' => $line['igst_amount'],
                'cess_amount' => $line['cess_amount'],
                'total_amount' => $line['total_amount'],
            ];
        }

        $docTotals = $this->gstCalculator->calculateDocument($calculatedLines, true);

        return [$itemsPayload, $docTotals];
    }

    private function applyStockInbound(PurchaseInvoice $invoice, User $user): void
    {
        foreach ($invoice->items as $item) {
            $qty = (float) $item->quantity;
            $effectiveUnitCost = $qty > 0
                ? bcdiv((string) $item->taxable_amount, (string) $item->quantity, 4)
                : (string) $item->unit_cost;

            $this->stockService->addStock(
                businessId: (int) $invoice->business_id,
                warehouseId: (int) $invoice->warehouse_id,
                productId: (int) $item->product_id,
                quantity: $item->quantity,
                unitCost: $effectiveUnitCost,
                movementType: StockMovementType::PURCHASE,
                referenceType: 'purchase_invoice',
                referenceId: (int) $invoice->id,
                notes: "Purchase Invoice {$invoice->invoice_number}",
                createdBy: $user->id,
            );
        }
    }

    private function generateInvoiceNumber(int $businessId, Branch $branch): string
    {
        $prefix = 'PINV-'.strtoupper($branch->code).'-'.now()->format('Ym').'-';

        $latest = PurchaseInvoice::withTrashed()
            ->where('business_id', $businessId)
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
