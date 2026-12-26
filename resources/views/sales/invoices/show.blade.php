@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('breadcrumbs')
    <a href="{{ route('sales-invoices.index') }}" class="text-ink-muted hover:text-ink transition-colors">Sales Invoices</a>
    <x-lucide-chevron-right class="w-3.5 h-3.5 text-slate-400" stroke-width="1.5" />
    <span class="text-ink font-medium">{{ $invoice->invoice_number }}</span>
@endsection

@section('header')
    @php
        $statusVariant = match ($invoice->status->value) {
            'confirmed' => 'success',
            'cancelled' => 'danger',
            default => 'warning',
        };
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-ink tracking-tight font-mono">{{ $invoice->invoice_number }}</h1>
                <x-badge :variant="$statusVariant" dot>{{ ucfirst($invoice->status->value) }}</x-badge>
            </div>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $invoice->invoice_date?->format('d M Y') }} · {{ $invoice->branch?->name }} · {{ $invoice->warehouse?->name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('sales-invoices.print', $invoice)" target="_blank" rel="noopener noreferrer" variant="secondary" size="sm">
                <x-lucide-printer class="w-4 h-4" stroke-width="1.5" />
                <span>Print</span>
            </x-button>
            <x-button :href="route('sales-invoices.pdf', $invoice)" variant="secondary" size="sm">
                <x-lucide-download class="w-4 h-4" stroke-width="1.5" />
                <span>PDF</span>
            </x-button>

            @if ($invoice->status === \App\Enums\DocumentStatus::DRAFT)
                @can('sales.edit')
                    <x-button :href="route('sales-invoices.edit', $invoice)" variant="secondary" size="sm">Edit</x-button>
                @endcan
                @can('sales.create')
                    <form method="POST" action="{{ route('sales-invoices.confirm', $invoice) }}">
                        @csrf
                        <x-button type="submit" size="sm">Confirm &amp; Deduct Stock</x-button>
                    </form>
                @endcan
                @can('sales.delete')
                    <form method="POST" action="{{ route('sales-invoices.destroy', $invoice) }}" onsubmit="return confirm('Delete this draft invoice?')">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm">Delete</x-button>
                    </form>
                @endcan
            @elseif ($invoice->status === \App\Enums\DocumentStatus::CONFIRMED)
                @can('sales.return')
                    <x-button :href="route('sales-returns.create', ['sales_invoice_id' => $invoice->id])" variant="secondary" size="sm">
                        <x-lucide-rotate-ccw class="w-4 h-4" stroke-width="1.5" />
                        <span>Sales Return</span>
                    </x-button>
                @endcan
                @can('sales.edit')
                    <form method="POST" action="{{ route('sales-invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice and restore stock?')">
                        @csrf
                        <x-button type="submit" variant="danger" size="sm">Cancel Invoice</x-button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $billing = $invoice->customer?->addresses->firstWhere('address_type', \App\Enums\AddressType::BILLING)
            ?? $invoice->customer?->addresses->first();
    @endphp
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-card title="Seller / Branch">
                <dl class="space-y-1.5 text-sm">
                    <div class="font-medium text-ink">{{ $invoice->business?->legal_name ?? $invoice->business?->name }}</div>
                    <div class="text-ink-secondary">{{ $invoice->branch?->name }} ({{ $invoice->branch?->code }})</div>
                    <div class="text-xs text-ink-muted">{{ $invoice->branch?->address_line_1 }}, {{ $invoice->branch?->city }}, {{ $invoice->branch?->state }}</div>
                    <div class="text-xs font-mono text-ink-secondary">GSTIN: {{ $invoice->branch?->gstin ?? $invoice->business?->gstin ?? '—' }}</div>
                </dl>
            </x-card>

            <x-card title="Customer">
                <dl class="space-y-1.5 text-sm">
                    <div class="font-medium text-ink">
                        <a href="{{ route('customers.show', $invoice->customer) }}" class="hover:text-accent-strong transition-colors">
                            {{ $invoice->customer?->name }}
                        </a>
                    </div>
                    @if ($invoice->customer?->company_name)
                        <div class="text-ink-secondary">{{ $invoice->customer->company_name }}</div>
                    @endif
                    @if ($billing)
                        <div class="text-xs text-ink-muted">{{ $billing->address_line_1 }}, {{ $billing->city }}, {{ $billing->state }} {{ $billing->postal_code }}</div>
                    @endif
                    <div class="text-xs font-mono text-ink-secondary">GSTIN: {{ $invoice->customer?->gstin ?? 'Unregistered' }}</div>
                </dl>
            </x-card>

            <x-card title="Tax & Dispatch Info">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Supply Type</dt>
                        <dd class="font-medium text-ink">{{ $invoice->is_interstate ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Warehouse</dt>
                        <dd class="text-ink">{{ $invoice->warehouse?->name }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Due Date</dt>
                        <dd class="text-ink tabular-nums">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Created By</dt>
                        <dd class="text-ink">{{ $invoice->creator?->name ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <x-card title="Line Items" padding="none">
            <x-table>
                <x-slot:head>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-4 py-3">HSN</th>
                    <th class="px-4 py-3 text-right">Qty</th>
                    <th class="px-4 py-3 text-right">Rate (₹)</th>
                    <th class="px-4 py-3 text-right">Disc (₹)</th>
                    <th class="px-4 py-3 text-right">Taxable (₹)</th>
                    @if ($invoice->is_interstate)
                        <th class="px-4 py-3 text-right">IGST</th>
                    @else
                        <th class="px-4 py-3 text-right">CGST</th>
                        <th class="px-4 py-3 text-right">SGST</th>
                    @endif
                    <th class="px-5 py-3 text-right">Total (₹)</th>
                </x-slot:head>

                <x-slot:body>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-medium text-ink">{{ $item->product?->name }}</div>
                                <div class="text-xs font-mono text-ink-muted">{{ $item->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-secondary">{{ $item->hsn_code ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                {{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">₹{{ number_format((float) $item->discount_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                            @if ($invoice->is_interstate)
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                    ₹{{ number_format((float) $item->igst_amount, 2) }}
                                    <span class="block text-[11px] text-ink-muted">{{ (float) $item->igst_rate }}%</span>
                                </td>
                            @else
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                    ₹{{ number_format((float) $item->cgst_amount, 2) }}
                                    <span class="block text-[11px] text-ink-muted">{{ (float) $item->cgst_rate }}%</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                    ₹{{ number_format((float) $item->sgst_amount, 2) }}
                                    <span class="block text-[11px] text-ink-muted">{{ (float) $item->sgst_rate }}%</span>
                                </td>
                            @endif
                            <td class="px-5 py-3 text-right font-mono text-sm font-medium text-ink tabular-nums">
                                ₹{{ number_format((float) $item->total_amount, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-table>
        </x-card>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                @if ($invoice->notes)
                    <x-card title="Notes">
                        <p class="text-sm text-ink-secondary whitespace-pre-line">{{ $invoice->notes }}</p>
                    </x-card>
                @endif

                @if ($invoice->returns->isNotEmpty() || $invoice->creditNotes->isNotEmpty())
                    <x-card title="Linked Returns & Credit Notes">
                        <ul class="divide-y divide-border text-sm">
                            @foreach ($invoice->returns as $ret)
                                <li class="py-2 flex items-center justify-between">
                                    <a href="{{ route('sales-returns.show', $ret) }}" class="font-mono text-accent-strong hover:underline">{{ $ret->return_number }}</a>
                                    <span class="text-xs text-ink-muted">{{ $ret->return_date?->format('d M Y') }} · ₹{{ number_format((float) $ret->total_amount, 2) }}</span>
                                </li>
                            @endforeach
                            @foreach ($invoice->creditNotes as $cn)
                                <li class="py-2 flex items-center justify-between">
                                    <a href="{{ route('sales-credit-notes.show', $cn) }}" class="font-mono text-accent-strong hover:underline">{{ $cn->credit_note_number }}</a>
                                    <span class="text-xs text-ink-muted">{{ $cn->credit_note_date?->format('d M Y') }} · ₹{{ number_format((float) $cn->total_amount, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                @endif
            </div>

            <x-card title="Tax Summary">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Subtotal</dt>
                        <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->subtotal, 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Discount</dt>
                        <dd class="font-mono tabular-nums text-ink">-₹{{ number_format((float) $invoice->discount_amount, 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Taxable Value</dt>
                        <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->taxable_amount, 2) }}</dd>
                    </div>
                    @if ($invoice->is_interstate)
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">IGST</dt>
                            <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->igst_amount, 2) }}</dd>
                        </div>
                    @else
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">CGST</dt>
                            <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->cgst_amount, 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">SGST</dt>
                            <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->sgst_amount, 2) }}</dd>
                        </div>
                    @endif
                    @if ((float) $invoice->cess_amount > 0)
                        <div class="flex justify-between">
                            <dt class="text-ink-muted">Cess</dt>
                            <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->cess_amount, 2) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-ink-muted">Round Off</dt>
                        <dd class="font-mono tabular-nums text-ink">₹{{ number_format((float) $invoice->round_off, 2) }}</dd>
                    </div>
                    <div class="pt-2.5 border-t border-border flex justify-between text-base font-semibold text-ink">
                        <dt>Grand Total</dt>
                        <dd class="font-mono tabular-nums">₹{{ number_format((float) $invoice->total_amount, 2) }}</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>
@endsection
