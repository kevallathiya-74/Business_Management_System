<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Credit Note {{ $creditNote->credit_note_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; margin: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .items-table { margin-top: 14px; }
        .items-table th, .items-table td { border: 1px solid #cbd5e1; padding: 6px; }
        .items-table th { background-color: #f1f5f9; font-size: 10px; text-align: left; }
        .num { text-align: right; }
        .muted { color: #64748b; font-size: 10px; }
        .totals-table { width: 40%; margin-left: 60%; margin-top: 12px; }
        .totals-table td { padding: 3px 6px; }
        .grand td { border-top: 1px solid #0f172a; font-weight: bold; font-size: 12px; padding-top: 6px; }
    </style>
</head>
<body>
    <table style="border-bottom: 1px solid #cbd5e1; padding-bottom: 10px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div style="font-size: 16px; font-weight: bold;">CREDIT NOTE</div>
                <div style="font-weight: bold; margin-top: 4px;">{{ $creditNote->business?->legal_name ?? $creditNote->business?->name }}</div>
                <div class="muted">{{ $creditNote->branch?->name }} — GSTIN: {{ $creditNote->branch?->gstin ?? $creditNote->business?->gstin ?? '—' }}</div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: top;">
                <div style="font-size: 13px; font-weight: bold;">{{ $creditNote->credit_note_number }}</div>
                <div class="muted">Date: {{ $creditNote->credit_note_date?->format('d M Y') }}</div>
                @if ($creditNote->salesInvoice)
                    <div class="muted">Against Invoice: {{ $creditNote->salesInvoice->invoice_number }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div style="margin-top: 10px;">
        <div class="muted" style="font-weight: bold;">ISSUED TO</div>
        <div style="font-weight: bold;">{{ $creditNote->customer?->name }}</div>
        <div class="muted">GSTIN: {{ $creditNote->customer?->gstin ?? 'Unregistered' }}</div>
        @if ($creditNote->reason)
            <div class="muted">Reason: {{ $creditNote->reason }}</div>
        @endif
    </div>

    @if ($creditNote->salesReturn && $creditNote->salesReturn->items->isNotEmpty())
        <table class="items-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Taxable</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($creditNote->salesReturn->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $item->product?->name }}</td>
                        <td class="num">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                        <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->taxable_amount, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->total_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="totals-table">
        <tr><td>Taxable</td><td class="num">INR {{ number_format((float) $creditNote->subtotal, 2) }}</td></tr>
        <tr><td>GST</td><td class="num">INR {{ number_format((float) $creditNote->total_tax, 2) }}</td></tr>
        <tr class="grand"><td>Total Credit</td><td class="num">INR {{ number_format((float) $creditNote->total_amount, 2) }}</td></tr>
    </table>
</body>
</html>
