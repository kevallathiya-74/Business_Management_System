<?php

namespace App\Http\Controllers;

use App\Enums\AddressType;
use App\Enums\DocumentStatus;
use App\Http\Requests\Masters\StoreCustomerRequest;
use App\Http\Requests\Masters\UpdateCustomerRequest;
use App\Models\Business;
use App\Models\Customer;
use App\Models\SalesCreditNote;
use App\Models\SalesReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    private function syncAddresses(Customer $customer, array $validated): void
    {
        if (! empty($validated['billing_address_line_1'])) {
            $customer->addresses()->updateOrCreate(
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
            $customer->addresses()->updateOrCreate(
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
            $customer->addresses()->updateOrCreate(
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
        Gate::authorize('customers.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');
        $state = trim((string) $request->input('state', ''));

        $customers = Customer::query()
            ->where('business_id', $businessId)
            ->with('addresses')
            ->withCount('salesInvoices')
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

        return view('customers.index', compact('customers', 'search', 'status', 'state'));
    }

    public function create(): View
    {
        Gate::authorize('customers.create');

        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        Gate::authorize('customers.create');

        $validated = $request->validated();
        $businessId = $this->resolveBusinessId($request);

        $customer = DB::transaction(function () use ($validated, $businessId): Customer {
            $customer = Customer::create([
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

            $this->syncAddresses($customer, $validated);

            return $customer;
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer \"{$customer->name}\" created successfully.");
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('customers.view');

        $customer->load(['addresses', 'salesInvoices.branch']);

        $salesReturns = SalesReturn::query()
            ->where('customer_id', $customer->id)
            ->with('branch')
            ->get();

        $salesCreditNotes = SalesCreditNote::query()
            ->where('customer_id', $customer->id)
            ->with('branch')
            ->get();

        $ledgerEntries = collect();

        foreach ($customer->salesInvoices as $invoice) {
            $ledgerEntries->push([
                'date' => $invoice->invoice_date,
                'sort_at' => $invoice->invoice_date?->format('Y-m-d').' '.($invoice->created_at?->format('H:i:s') ?? '00:00:00'),
                'type' => 'Sales Invoice',
                'variant' => 'info',
                'number' => $invoice->invoice_number,
                'branch' => $invoice->branch?->name ?? '—',
                'status' => $invoice->status instanceof DocumentStatus ? $invoice->status->value : (string) $invoice->status,
                'taxable_amount' => (float) $invoice->taxable_amount,
                'total_tax' => (float) $invoice->total_tax,
                'total_amount' => (float) $invoice->total_amount,
                'is_credit' => false,
            ]);
        }

        foreach ($salesReturns as $return) {
            $ledgerEntries->push([
                'date' => $return->return_date,
                'sort_at' => $return->return_date?->format('Y-m-d').' '.($return->created_at?->format('H:i:s') ?? '00:00:00'),
                'type' => 'Sales Return',
                'variant' => 'warning',
                'number' => $return->return_number,
                'branch' => $return->branch?->name ?? '—',
                'status' => $return->status instanceof DocumentStatus ? $return->status->value : (string) $return->status,
                'taxable_amount' => (float) $return->taxable_amount,
                'total_tax' => (float) $return->total_tax,
                'total_amount' => (float) $return->total_amount,
                'is_credit' => true,
            ]);
        }

        foreach ($salesCreditNotes as $creditNote) {
            $ledgerEntries->push([
                'date' => $creditNote->credit_note_date,
                'sort_at' => $creditNote->credit_note_date?->format('Y-m-d').' '.($creditNote->created_at?->format('H:i:s') ?? '00:00:00'),
                'type' => 'Credit Note',
                'variant' => 'neutral',
                'number' => $creditNote->credit_note_number,
                'branch' => $creditNote->branch?->name ?? '—',
                'status' => $creditNote->status instanceof DocumentStatus ? $creditNote->status->value : (string) $creditNote->status,
                'taxable_amount' => (float) $creditNote->subtotal,
                'total_tax' => (float) $creditNote->total_tax,
                'total_amount' => (float) $creditNote->total_amount,
                'is_credit' => true,
            ]);
        }

        $ledgerEntries = $ledgerEntries->sortBy('sort_at')->values();

        $totalInvoicedValue = (float) $customer->salesInvoices
            ->filter(fn ($inv) => $inv->status !== DocumentStatus::CANCELLED)
            ->sum('total_amount');

        $totalReturnsValue = (float) $salesReturns
            ->filter(fn ($ret) => $ret->status !== DocumentStatus::CANCELLED)
            ->sum('total_amount');

        $totalCreditNotesValue = (float) $salesCreditNotes
            ->filter(fn ($cn) => $cn->status !== DocumentStatus::CANCELLED)
            ->sum('total_amount');

        $billingAddress = $customer->addresses->firstWhere('address_type', AddressType::BILLING);
        $shippingAddress = $customer->addresses->firstWhere('address_type', AddressType::SHIPPING);

        return view('customers.show', compact(
            'customer',
            'billingAddress',
            'shippingAddress',
            'ledgerEntries',
            'totalInvoicedValue',
            'totalReturnsValue',
            'totalCreditNotesValue'
        ));
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('customers.edit');

        $customer->load('addresses');
        $billingAddress = $customer->addresses->firstWhere('address_type', AddressType::BILLING);
        $shippingAddress = $customer->addresses->firstWhere('address_type', AddressType::SHIPPING);

        return view('customers.edit', compact('customer', 'billingAddress', 'shippingAddress'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('customers.edit');

        $validated = $request->validated();

        DB::transaction(function () use ($customer, $validated): void {
            $customer->update([
                'name' => $validated['name'],
                'company_name' => $validated['company_name'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'gstin' => $validated['gstin'] ?? null,
                'pan' => $validated['pan'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $this->syncAddresses($customer, $validated);
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer \"{$customer->name}\" updated successfully.");
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('customers.delete');

        $name = $customer->name;
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', "Customer \"{$name}\" deleted.");
    }
}
