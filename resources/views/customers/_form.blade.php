@php
    $party = $customer ?? $supplier ?? null;
    $sameAsBilling = old('same_as_billing', false);
@endphp

<div class="space-y-6" x-data="{ sameAsBilling: {{ $sameAsBilling ? 'true' : 'false' }} }">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <x-input
            label="Contact / Party name"
            name="name"
            :value="$party->name ?? ''"
            required
            placeholder="e.g. Rajesh Patel"
        />

        <x-input
            label="Company / Trade name"
            name="company_name"
            :value="$party->company_name ?? ''"
            placeholder="e.g. Patel Industrial Hardware Pvt Ltd"
        />

        <x-input
            label="GSTIN"
            name="gstin"
            :value="$party->gstin ?? ''"
            mono
            maxlength="15"
            hint="15-char Indian GSTIN (e.g. 24AAACC1206D1ZM)"
            placeholder="24AAACC1206D1ZM"
        />

        <x-input
            label="PAN"
            name="pan"
            :value="$party->pan ?? ''"
            mono
            maxlength="20"
            placeholder="AAACC1206D"
        />

        <x-input
            label="Phone"
            name="phone"
            :value="$party->phone ?? ''"
            placeholder="+91 98765 43210"
        />

        <x-input
            label="Email"
            name="email"
            type="email"
            :value="$party->email ?? ''"
            placeholder="accounts@example.com"
        />
    </div>

    <div class="pt-4 border-t border-border">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted mb-3">Billing Address</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="sm:col-span-2 lg:col-span-3">
                <x-input
                    label="Address line 1"
                    name="billing_address_line_1"
                    :value="$billingAddress->address_line_1 ?? ''"
                    placeholder="Plot / Street / Building"
                />
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <x-input
                    label="Address line 2"
                    name="billing_address_line_2"
                    :value="$billingAddress->address_line_2 ?? ''"
                    placeholder="Area / Industrial Estate / Landmark"
                />
            </div>

            <x-input
                label="City"
                name="billing_city"
                :value="$billingAddress->city ?? ''"
                placeholder="e.g. Ahmedabad"
            />

            <x-input
                label="State"
                name="billing_state"
                :value="$billingAddress->state ?? ''"
                placeholder="e.g. Gujarat"
            />

            <x-input
                label="State code (GST)"
                name="billing_state_code"
                :value="$billingAddress->state_code ?? ''"
                mono
                maxlength="10"
                placeholder="e.g. 24"
            />

            <x-input
                label="Postal code"
                name="billing_postal_code"
                :value="$billingAddress->postal_code ?? ''"
                mono
                placeholder="380015"
            />

            <x-input
                label="Country"
                name="billing_country"
                :value="$billingAddress->country ?? 'India'"
            />
        </div>
    </div>

    <div class="pt-4 border-t border-border">
        <div class="flex items-center justify-between gap-4 mb-3">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Shipping Address</h3>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-secondary cursor-pointer">
                <input
                    type="checkbox"
                    name="same_as_billing"
                    value="1"
                    x-model="sameAsBilling"
                    class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
                />
                <span>Same as billing address</span>
            </label>
        </div>

        <div x-show="!sameAsBilling" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="sm:col-span-2 lg:col-span-3">
                <x-input
                    label="Address line 1"
                    name="shipping_address_line_1"
                    :value="$shippingAddress->address_line_1 ?? ''"
                    placeholder="Warehouse / Delivery Street"
                />
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <x-input
                    label="Address line 2"
                    name="shipping_address_line_2"
                    :value="$shippingAddress->address_line_2 ?? ''"
                    placeholder="Area / Industrial Estate / Landmark"
                />
            </div>

            <x-input
                label="City"
                name="shipping_city"
                :value="$shippingAddress->city ?? ''"
                placeholder="e.g. Surat"
            />

            <x-input
                label="State"
                name="shipping_state"
                :value="$shippingAddress->state ?? ''"
                placeholder="e.g. Gujarat"
            />

            <x-input
                label="State code (GST)"
                name="shipping_state_code"
                :value="$shippingAddress->state_code ?? ''"
                mono
                maxlength="10"
                placeholder="e.g. 24"
            />

            <x-input
                label="Postal code"
                name="shipping_postal_code"
                :value="$shippingAddress->postal_code ?? ''"
                mono
                placeholder="395003"
            />

            <x-input
                label="Country"
                name="shipping_country"
                :value="$shippingAddress->country ?? 'India'"
            />
        </div>
    </div>

    <div class="pt-4 border-t border-border space-y-4">
        <div class="space-y-1.5">
            <label for="notes" class="block text-xs font-medium text-ink-secondary">Notes</label>
            <textarea
                id="notes"
                name="notes"
                rows="2"
                class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-ink placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 focus:border-emerald-700"
                placeholder="Optional internal notes..."
            >{{ old('notes', $party->notes ?? '') }}</textarea>
            @error('notes')
                <p class="text-xs text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $party->is_active ?? true))
                class="w-4 h-4 rounded border-border text-accent-strong focus:ring-emerald-600/20"
            />
            <span>Active</span>
        </label>
    </div>
</div>
