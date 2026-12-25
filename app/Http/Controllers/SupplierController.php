<?php

namespace App\Http\Controllers;

use App\Enums\AddressType;
use App\Enums\DocumentStatus;
use App\Http\Requests\Masters\StoreSupplierRequest;
use App\Http\Requests\Masters\UpdateSupplierRequest;
use App\Models\Business;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    private function syncAddresses(Supplier $supplier, array $validated): void
    {
        if (! empty($validated['billing_address_line_1'])) {
            $supplier->addresses()->updateOrCreate(
                ['address_type' => AddressType::BILLING->value],
                [
                    'address_line_1' => $validated['billing_address_line_1'],
                    'address_line_2' => $validated['billing_address_line_2'] ?? null,
                    'city' => $validated['billing_city'],
                    'state' => $validated['billing_state'],
                    'state_code' => $validated['billing_state_code'] ?? null,
                    'postal_code' => $validated['billing_postal_code'] ?? null,
                    'country' => ($validated['billing_country'] ?? null) ?: 'India',
                    'is_default' => true,
                ]
            );
        }

        if (! empty($validated['same_as_billing']) && ! empty($validated['billing_address_line_1'])) {
            $supplier->addresses()->updateOrCreate(
                ['address_type' => AddressType::SHIPPING->value],
                [
                    'address_line_1' => $validated['billing_address_line_1'],
                    'address_line_2' => $validated['billing_address_line_2'] ?? null,
                    'city' => $validated['billing_city'],
                    'state' => $validated['billing_state'],
                    'state_code' => $validated['billing_state_code'] ?? null,
                    'postal_code' => $validated['billing_postal_code'] ?? null,
                    'country' => ($validated['billing_country'] ?? null) ?: 'India',
                    'is_default' => false,
                ]
            );
        } elseif (! empty($validated['shipping_address_line_1'])) {
            $supplier->addresses()->updateOrCreate(
                ['address_type' => AddressType::SHIPPING->value],
                [
                    'address_line_1' => $validated['shipping_address_line_1'],
                    'address_line_2' => $validated['shipping_address_line_2'] ?? null,
                    'city' => $validated['shipping_city'],
                    'state' => $validated['shipping_state'],
                    'state_code' => $validated['shipping_state_code'] ?? null,
                    'postal_code' => $validated['shipping_postal_code'] ?? null,
                    'country' => ($validated['shipping_country'] ?? null) ?: 'India',
                    'is_default' => false,
                ]
            );
        }
    }

    public function index(Request $request): View
    {
        Gate::authorize('suppliers.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');
        $state = trim((string) $request->input('state', ''));

        $suppliers = Supplier::query()
            ->where('business_id', $businessId)
            ->with('addresses')
            ->withCount('purchaseInvoices')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($state !== '', function ($query) use ($state): void {
                $query->whereHas('addresses', fn ($q) => $q->where('state', 'like', "%{$state}%"));
            })
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers', 'search', 'status', 'state'));
    }

    public function create(): View
    {
        Gate::authorize('suppliers.create');

        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        Gate::authorize('suppliers.create');

        $validated = $request->validated();
        $businessId = $this->resolveBusinessId($request);

        $supplier = DB::transaction(function () use ($validated, $businessId): Supplier {
            $supplier = Supplier::create([
                'business_id' => $businessId,
                'name' => $validated['name'],
                'company_name' => $validated['company_name'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'gstin' => $validated['gstin'] ?? null,
                'pan' => $validated['pan'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $this->syncAddresses($supplier, $validated);

            return $supplier;
        });

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Supplier \"{$supplier->name}\" created successfully.");
    }

    public function show(Supplier $supplier): View
    {
        Gate::authorize('suppliers.view');

        $supplier->load(['addresses', 'purchaseInvoices.branch']);

        $purchaseReturns = PurchaseReturn::query()
            ->where('supplier_id', $supplier->id)
            ->with('branch')
            ->get();

        $ledgerEntries = collect();

        foreach ($supplier->purchaseInvoices as $invoice) {
            $ledgerEntries->push([
                'date' => $invoice->invoice_date,
                'sort_at' => $invoice->invoice_date?->format('Y-m-d').' '.($invoice->created_at?->format('H:i:s') ?? '00:00:00'),
                'type' => 'Purchase Invoice',
                'variant' => 'info',
                'number' => $invoice->invoice_number,
                'reference' => $invoice->supplier_invoice_number,
                'branch' => $invoice->branch?->name ?? '—',
                'status' => $invoice->status instanceof DocumentStatus ? $invoice->status->value : (string) $invoice->status,
                'taxable_amount' => (float) $invoice->taxable_amount,
                'total_tax' => (float) $invoice->total_tax,
                'total_amount' => (float) $invoice->total_amount,
                'is_return' => false,
            ]);
        }

        foreach ($purchaseReturns as $return) {
            $ledgerEntries->push([
                'date' => $return->return_date,
                'sort_at' => $return->return_date?->format('Y-m-d').' '.($return->created_at?->format('H:i:s') ?? '00:00:00'),
                'type' => 'Purchase Return',
                'variant' => 'warning',
                'number' => $return->return_number,
                'reference' => null,
                'branch' => $return->branch?->name ?? '—',
                'status' => $return->status instanceof DocumentStatus ? $return->status->value : (string) $return->status,
                'taxable_amount' => (float) $return->taxable_amount,
                'total_tax' => (float) $return->total_tax,
                'total_amount' => (float) $return->total_amount,
                'is_return' => true,
            ]);
        }

        $ledgerEntries = $ledgerEntries->sortBy('sort_at')->values();

        $totalPurchasedValue = (float) $supplier->purchaseInvoices
            ->filter(fn ($inv) => $inv->status !== DocumentStatus::CANCELLED)
            ->sum('total_amount');

        $totalReturnsValue = (float) $purchaseReturns
            ->filter(fn ($ret) => $ret->status !== DocumentStatus::CANCELLED)
            ->sum('total_amount');

        $billingAddress = $supplier->addresses->firstWhere('address_type', AddressType::BILLING);
        $shippingAddress = $supplier->addresses->firstWhere('address_type', AddressType::SHIPPING);

        return view('suppliers.show', compact(
            'supplier',
            'billingAddress',
            'shippingAddress',
            'ledgerEntries',
            'totalPurchasedValue',
            'totalReturnsValue'
        ));
    }

    public function edit(Supplier $supplier): View
    {
        Gate::authorize('suppliers.edit');

        $supplier->load('addresses');
        $billingAddress = $supplier->addresses->firstWhere('address_type', AddressType::BILLING);
        $shippingAddress = $supplier->addresses->firstWhere('address_type', AddressType::SHIPPING);

        return view('suppliers.edit', compact('supplier', 'billingAddress', 'shippingAddress'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        Gate::authorize('suppliers.edit');

        $validated = $request->validated();

        DB::transaction(function () use ($supplier, $validated): void {
            $supplier->update([
                'name' => $validated['name'],
                'company_name' => $validated['company_name'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'gstin' => $validated['gstin'] ?? null,
                'pan' => $validated['pan'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $this->syncAddresses($supplier, $validated);
        });

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Supplier \"{$supplier->name}\" updated successfully.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('suppliers.delete');

        $name = $supplier->name;
        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Supplier \"{$name}\" deleted.");
    }
}
