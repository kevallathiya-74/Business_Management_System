<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; margin: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; padding: 4px 0; }
        .items-table { margin-top: 14px; }
        .items-table th, .items-table td { border: 1px solid #cbd5e1; padding: 6px; }
        .items-table th { background-color: #f1f5f9; font-size: 10px; text-align: left; }
        .num { text-align: right; }
        .muted { color: #64748b; font-size: 10px; }
        .totals-table { width: 42%; margin-left: 58%; margin-top: 12px; }
        .totals-table td { padding: 3px 6px; }
        .grand td { border-top: 1px solid #0f172a; font-weight: bold; font-size: 12px; padding-top: 6px; }
    </style>
</head>
<body>
    @php
        $billing = $invoice->customer?->addresses->firstWhere('address_type', \App\Enums\AddressType::BILLING)
            ?? $invoice->customer?->addresses->first();
    @endphp
    <table class="header-table" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 10px;">
        <tr>
            <td style="width: 60%;">
                <div style="font-size: 16px; font-weight: bold;">TAX INVOICE</div>
                <div style="font-weight: bold; margin-top: 4px;">{{ $invoice->business?->legal_name ?? $invoice->business?->name }}</div>
                <div class="muted">{{ $invoice->branch?->name }} — {{ $invoice->branch?->address_line_1 }}, {{ $invoice->branch?->city }}, {{ $invoice->branch?->state }}</div>
                <div class="muted">GSTIN: {{ $invoice->branch?->gstin ?? $invoice->business?->gstin ?? '—' }}</div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div style="font-size: 13px; font-weight: bold;">{{ $invoice->invoice_number }}</div>
                <div class="muted">Date: {{ $invoice->invoice_date?->format('d M Y') }}</div>
                @if ($invoice->due_date)
                    <div class="muted">Due: {{ $invoice->due_date->format('d M Y') }}</div>
                @endif
                <div class="muted">Status: {{ strtoupper($invoice->status->value) }}</div>
            </td>
        </tr>
    </table>

    <table class="header-table" style="margin-top: 10px;">
        <tr>
            <td style="width: 60%;">
                <div class="muted" style="font-weight: bold;">BILL TO</div>
                <div style="font-weight: bold;">{{ $invoice->customer?->name }}</div>
                @if ($billing)
                    <div class="muted">{{ $billing->address_line_1 }}, {{ $billing->city }}, {{ $billing->state }} {{ $billing->postal_code }}</div>
                @endif
                <div class="muted">GSTIN: {{ $invoice->customer?->gstin ?? 'Unregistered' }}</div>
            </td>
            <td style="width: 40%; text-align: right;">
                <div class="muted" style="font-weight: bold;">SUPPLY TYPE</div>
                <div>{{ $invoice->is_interstate ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}</div>
                <div class="muted">Warehouse: {{ $invoice->warehouse?->name }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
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
                    <td>{{ $item->hsn_code ?? '—' }}</td>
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

    <table class="totals-table">
        <tr><td>Subtotal</td><td class="num">INR {{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="num">-INR {{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
        <tr><td>Taxable Amount</td><td class="num">INR {{ number_format((float) $invoice->taxable_amount, 2) }}</td></tr>
        @if ($invoice->is_interstate)
            <tr><td>IGST</td><td class="num">INR {{ number_format((float) $invoice->igst_amount, 2) }}</td></tr>
        @else
            <tr><td>CGST</td><td class="num">INR {{ number_format((float) $invoice->cgst_amount, 2) }}</td></tr>
            <tr><td>SGST</td><td class="num">INR {{ number_format((float) $invoice->sgst_amount, 2) }}</td></tr>
        @endif
        <tr><td>Round Off</td><td class="num">INR {{ number_format((float) $invoice->round_off, 2) }}</td></tr>
        <tr class="grand"><td>Grand Total</td><td class="num">INR {{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
    </table>

    @if ($invoice->notes)
        <div style="margin-top: 14px; border-top: 1px solid #cbd5e1; padding-top: 8px;">
            <div class="muted" style="font-weight: bold;">Notes</div>
            <div>{{ $invoice->notes }}</div>
        </div>
    @endif
</body>
</html>
