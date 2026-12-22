@extends('layouts.app')

@section('title', 'Business Settings')

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-ink-muted hover:text-ink">Dashboard</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">Business Settings</span>
@endsection

@section('content')
    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-ink">Business Profile &amp; GST Settings</h1>
            <p class="mt-0.5 text-xs text-ink-muted">Configure legal entity, GSTIN, registered address, and fiscal year start.</p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('settings.business.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="name" label="Trade Name" :value="$business->name" required />
                    <x-input name="legal_name" label="Legal Name" :value="$business->legal_name" />
                    <x-input name="gstin" label="GSTIN" :value="$business->gstin" :mono="true" placeholder="24AABCA1234F1Z5" />
                    <x-input name="pan" label="PAN" :value="$business->pan" :mono="true" placeholder="AABCA1234F" />
                    <x-input name="email" type="email" label="Business Email" :value="$business->email" />
                    <x-input name="phone" label="Phone" :value="$business->phone" />
                </div>

                <div class="border-t border-border pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-input name="address_line_1" label="Address Line 1" :value="$business->address_line_1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input name="address_line_2" label="Address Line 2" :value="$business->address_line_2" />
                    </div>
                    <x-input name="city" label="City" :value="$business->city" />
                    <x-input name="state" label="State" :value="$business->state" />
                    <x-input name="state_code" label="State Code" :value="$business->state_code" :mono="true" placeholder="24" />
                    <x-input name="postal_code" label="Postal Code" :value="$business->postal_code" :mono="true" />
                </div>

                <div class="border-t border-border pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-select
                        name="fiscal_year_start_month"
                        label="Fiscal Year Start Month"
                        :selected="$business->fiscal_year_start_month"
                        :options="[
                            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April (India FY)',
                            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                        ]"
                        required
                    />
                    <x-input label="Currency" :value="$business->currency_code . ' (' . $business->currency_symbol . ')'" disabled />
                </div>

                @can('settings.edit')
                    <div class="flex justify-end pt-2">
                        <x-button type="submit">Save Settings</x-button>
                    </div>
                @endcan
            </form>
        </x-card>
    </div>
@endsection
