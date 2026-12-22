<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 24px; font-size: 13px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 20px; font-weight: 700; }
        .meta { text-align: right; }
        .grid { display: flex; justify-content: space-between; gap: 24px; margin-bottom: 16px; }
        .box { flex: 1; border: 1px solid #cbd5e1; padding: 10px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f8fafc; font-size: 12px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { width: 300px; margin-left: auto; }
        .totals td { border: none; padding: 3px 6px; }
        .totals tr.grand td { border-top: 2px solid #0f172a; font-weight: 700; font-size: 14px; padding-top: 6px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 6px 14px; cursor: pointer;">Print Invoice</button>
    </div>

    <div class="header">
        <div>
            <div class="title">{{ $invoice->business?->legal_name ?? $invoice->business?->name }}</div>
            <div>{{ $invoice->branch?->name }}</div>
            @if ($invoice->branch?->gstin)
                <div>GSTIN: {{ $invoice->branch->gstin }}</div>
            @endif
        </div>
        <div class="meta">
            <div class="title">PURCHASE INVOICE</div>
            <div><strong>{{ $invoice->invoice_number }}</strong></div>
            <div>Date: {{ $invoice->invoice_date->format('d M Y') }}</div>
            @if ($invoice->supplier_invoice_number)
                <div>Supplier Ref: {{ $invoice->supplier_invoice_number }}</div>
            @endif
        </div>
    </div>

    <div class="grid">
        <div class="box">
            <strong>Supplier</strong><br>
            {{ $invoice->supplier?->name }}<br>
            @if ($invoice->supplier?->company_name)
                {{ $invoice->supplier->company_name }}<br>
            @endif
            @if ($invoice->supplier?->gstin)
                GSTIN: {{ $invoice->supplier->gstin }}<br>
            @endif
        </div>
        <div class="box">
            <strong>Receiving Warehouse</strong><br>
            {{ $invoice->warehouse?->name }}<br>
            Branch: {{ $invoice->branch?->name }}<br>
            Supply Type: {{ $invoice->is_interstate ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>HSN</th>
                <th class="num">Qty</th>
                <th class="num">Rate</th>
                <th class="num">Taxable</th>
                <th class="num">GST</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                @php
                    $tax = (float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount + (float) $item->cess_amount;
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->product?->name }} ({{ $item->product?->sku }})</td>
                    <td>{{ $item->hsn_code ?? '—' }}</td>
                    <td class="num">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit?->short_name }}</td>
                    <td class="num">₹{{ number_format((float) $item->unit_cost, 2) }}</td>
                    <td class="num">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                    <td class="num">₹{{ number_format($tax, 2) }}</td>
                    <td class="num">₹{{ number_format((float) $item->total_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Taxable Amount</td><td class="num">₹{{ number_format((float) $invoice->taxable_amount, 2) }}</td></tr>
        @if ($invoice->is_interstate)
            <tr><td>IGST</td><td class="num">₹{{ number_format((float) $invoice->igst_amount, 2) }}</td></tr>
        @else
            <tr><td>CGST</td><td class="num">₹{{ number_format((float) $invoice->cgst_amount, 2) }}</td></tr>
            <tr><td>SGST</td><td class="num">₹{{ number_format((float) $invoice->sgst_amount, 2) }}</td></tr>
        @endif
        <tr><td>Round Off</td><td class="num">₹{{ number_format((float) $invoice->round_off, 2) }}</td></tr>
        <tr class="grand"><td>Total</td><td class="num">₹{{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
    </table>
</body>
</html>
