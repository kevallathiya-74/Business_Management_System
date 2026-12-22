<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #0f172a; margin: 24px; font-size: 13px; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 16px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; text-decoration: none; color: #0f172a; font-size: 12px; }
        .btn-primary { background: #047857; border-color: #047857; color: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 24px; }
        .row { display: flex; justify-content: space-between; gap: 24px; }
        .title { font-size: 20px; font-weight: 700; margin: 0; }
        .muted { color: #64748b; font-size: 12px; }
        .mono { font-family: ui-monospace, monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #475569; }
        .num { text-align: right; font-family: ui-monospace, monospace; }
        .totals { width: 280px; margin-left: auto; margin-top: 16px; }
        .totals td { border: none; padding: 4px 6px; }
        .totals tr.grand td { border-top: 1px solid #0f172a; font-weight: 700; font-size: 14px; padding-top: 8px; }
        @media print { .toolbar { display: none; } body { margin: 0; } .sheet { border: none; } }
    </style>
</head>
<body>
    @php
        $billing = $invoice->customer?->addresses->firstWhere('address_type', \App\Enums\AddressType::BILLING)
            ?? $invoice->customer?->addresses->first();
    @endphp
    <div class="toolbar">
        <a href="{{ route('sales-invoices.show', $invoice) }}" class="btn">Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print Invoice</button>
    </div>

    <div class="sheet">
        <div class="row" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 14px;">
            <div>
                <h1 class="title">TAX INVOICE</h1>
                <p class="muted" style="margin: 4px 0 0;">{{ $invoice->business?->legal_name ?? $invoice->business?->name }}</p>
                <p class="muted" style="margin: 2px 0 0;">{{ $invoice->branch?->name }} — {{ $invoice->branch?->address_line_1 }}, {{ $invoice->branch?->city }}, {{ $invoice->branch?->state }}</p>
                <p class="mono" style="margin: 4px 0 0; font-size: 12px;">GSTIN: {{ $invoice->branch?->gstin ?? $invoice->business?->gstin ?? '—' }}</p>
            </div>
            <div style="text-align: right;">
                <div class="mono" style="font-size: 15px; font-weight: 700;">{{ $invoice->invoice_number }}</div>
                <div class="muted">Date: {{ $invoice->invoice_date?->format('d M Y') }}</div>
                @if ($invoice->due_date)
                    <div class="muted">Due: {{ $invoice->due_date->format('d M Y') }}</div>
                @endif
                <div class="muted">Status: {{ strtoupper($invoice->status->value) }}</div>
            </div>
        </div>

        <div class="row" style="margin-top: 14px;">
            <div>
                <div class="muted" style="font-weight: 600;">BILL TO</div>
                <div style="font-weight: 600; margin-top: 4px;">{{ $invoice->customer?->name }}</div>
                @if ($billing)
                    <div class="muted">{{ $billing->address_line_1 }}, {{ $billing->city }}, {{ $billing->state }} {{ $billing->postal_code }}</div>
                @endif
                <div class="mono" style="font-size: 12px; margin-top: 2px;">GSTIN: {{ $invoice->customer?->gstin ?? 'Unregistered' }}</div>
            </div>
            <div style="text-align: right;">
                <div class="muted" style="font-weight: 600;">SUPPLY TYPE</div>
                <div style="margin-top: 4px;">{{ $invoice->is_interstate ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}</div>
                <div class="muted">Warehouse: {{ $invoice->warehouse?->name }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>HSN</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Disc</th>
                    <th class="num">Taxable</th>
                    <th class="num">GST</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $idx => $item)
                    @php
                        $taxAmt = (float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount + (float) $item->cess_amount;
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item->product?->name }}</td>
                        <td class="mono">{{ $item->hsn_code ?? '—' }}</td>
                        <td class="num">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                        <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->discount_amount, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->taxable_amount, 2) }}</td>
                        <td class="num">{{ number_format($taxAmt, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Subtotal</td><td class="num">₹{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
            <tr><td>Discount</td><td class="num">-₹{{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
            <tr><td>Taxable Amount</td><td class="num">₹{{ number_format((float) $invoice->taxable_amount, 2) }}</td></tr>
            @if ($invoice->is_interstate)
                <tr><td>IGST</td><td class="num">₹{{ number_format((float) $invoice->igst_amount, 2) }}</td></tr>
            @else
                <tr><td>CGST</td><td class="num">₹{{ number_format((float) $invoice->cgst_amount, 2) }}</td></tr>
                <tr><td>SGST</td><td class="num">₹{{ number_format((float) $invoice->sgst_amount, 2) }}</td></tr>
            @endif
            <tr><td>Round Off</td><td class="num">₹{{ number_format((float) $invoice->round_off, 2) }}</td></tr>
            <tr class="grand"><td>Grand Total</td><td class="num">₹{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
        </table>

        @if ($invoice->notes)
            <div style="margin-top: 18px; border-top: 1px solid #e2e8f0; padding-top: 10px;">
                <div class="muted" style="font-weight: 600;">Notes</div>
                <div>{{ $invoice->notes }}</div>
            </div>
        @endif
    </div>
</body>
</html>
