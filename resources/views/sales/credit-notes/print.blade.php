<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Credit Note {{ $creditNote->credit_note_number }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #0f172a; margin: 24px; font-size: 13px; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 16px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; text-decoration: none; color: #0f172a; font-size: 12px; }
        .btn-primary { background: #047857; border-color: #047857; color: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; border: 1px solid #cbd5e1; padding: 24px; }
        .row { display: flex; justify-content: space-between; gap: 24px; }
        .muted { color: #64748b; font-size: 12px; }
        .mono { font-family: ui-monospace, monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; color: #475569; }
        .num { text-align: right; font-family: ui-monospace, monospace; }
        @media print { .toolbar { display: none; } body { margin: 0; } .sheet { border: none; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('sales-credit-notes.show', $creditNote) }}" class="btn">Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print Credit Note</button>
    </div>
    <div class="sheet">
        <div class="row" style="border-bottom: 1px solid #cbd5e1; padding-bottom: 14px;">
            <div>
                <h1 style="font-size: 20px; margin: 0;">CREDIT NOTE</h1>
                <p class="muted" style="margin: 4px 0 0;">{{ $creditNote->business?->legal_name ?? $creditNote->business?->name }}</p>
                <p class="muted" style="margin: 2px 0 0;">{{ $creditNote->branch?->name }} — GSTIN: {{ $creditNote->branch?->gstin ?? $creditNote->business?->gstin ?? '—' }}</p>
            </div>
            <div style="text-align: right;">
                <div class="mono" style="font-size: 15px; font-weight: 700;">{{ $creditNote->credit_note_number }}</div>
                <div class="muted">Date: {{ $creditNote->credit_note_date?->format('d M Y') }}</div>
                @if ($creditNote->salesInvoice)
                    <div class="muted">Against Invoice: {{ $creditNote->salesInvoice->invoice_number }}</div>
                @endif
            </div>
        </div>

        <div style="margin-top: 14px;">
            <div class="muted" style="font-weight: 600;">ISSUED TO</div>
            <div style="font-weight: 600; margin-top: 4px;">{{ $creditNote->customer?->name }}</div>
            <div class="mono muted">GSTIN: {{ $creditNote->customer?->gstin ?? 'Unregistered' }}</div>
            @if ($creditNote->reason)
                <div class="muted" style="margin-top: 4px;">Reason: {{ $creditNote->reason }}</div>
            @endif
        </div>

        @if ($creditNote->salesReturn && $creditNote->salesReturn->items->isNotEmpty())
            <table>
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

        <table style="width: 260px; margin-left: auto; margin-top: 16px;">
            <tr><td style="border: none;">Taxable</td><td class="num" style="border: none;">₹{{ number_format((float) $creditNote->subtotal, 2) }}</td></tr>
            <tr><td style="border: none;">GST</td><td class="num" style="border: none;">₹{{ number_format((float) $creditNote->total_tax, 2) }}</td></tr>
            <tr><td style="border: none; border-top: 1px solid #0f172a; font-weight: 700;">Total Credit</td><td class="num" style="border: none; border-top: 1px solid #0f172a; font-weight: 700;">₹{{ number_format((float) $creditNote->total_amount, 2) }}</td></tr>
        </table>
    </div>
</body>
</html>
