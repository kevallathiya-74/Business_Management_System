<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Barcode Labels</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Fira Sans', system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }

        .toolbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 16px 24px;
        }

        .toolbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .toolbar-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .toolbar-title {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #047857;
            border-color: #047857;
            color: #ffffff;
        }

        .config-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 10px;
        }

        .config-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            font-size: 12px;
        }

        .config-item label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 500;
        }

        .config-item input,
        .size-select {
            height: 30px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 0 8px;
            font-size: 12px;
            background: #ffffff;
        }

        .config-item input {
            width: 68px;
            text-align: right;
        }

        .sheet {
            max-width: 1120px;
            margin: 24px auto;
            padding: 0 16px 32px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-start;
        }

        .label-card {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .label-small {
            width: 38mm;
            min-height: 25mm;
            padding: 4px 6px;
        }

        .label-medium {
            width: 50mm;
            min-height: 30mm;
        }

        .label-large {
            width: 70mm;
            min-height: 40mm;
        }

        .label-name {
            width: 100%;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.2;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .label-meta {
            width: 100%;
            display: flex;
            justify-content: space-between;
            gap: 6px;
            font-size: 10px;
            color: #475569;
            margin: 2px 0 4px;
        }

        .label-svg {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .label-svg svg {
            max-width: 100%;
            height: auto;
        }

        .label-code {
            font-family: 'Fira Code', ui-monospace, monospace;
            font-size: 10px;
            margin-top: 2px;
            letter-spacing: 0.04em;
        }

        .label-missing {
            font-size: 10px;
            color: #b91c1c;
            padding: 8px 0;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                margin: 0;
                padding: 0;
                max-width: none;
                gap: 4mm;
            }

            .label-card {
                border: 1px solid #e2e8f0;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <form method="GET" action="{{ route('products.labels') }}" class="toolbar-inner">
            @foreach ($ids as $id)
                <input type="hidden" name="ids[]" value="{{ $id }}" />
            @endforeach

            <div class="toolbar-header">
                <div>
                    <h1 class="toolbar-title">Barcode Label Sheet</h1>
                </div>
                <div class="toolbar-actions">
                    <label for="label_size" style="font-size: 12px; font-weight: 500;">Label size:</label>
                    <select id="label_size" name="label_size" class="size-select">
                        <option value="small" @selected($labelSize === 'small')>Small (38 × 25 mm)</option>
                        <option value="medium" @selected($labelSize === 'medium')>Medium (50 × 30 mm)</option>
                        <option value="large" @selected($labelSize === 'large')>Large (70 × 40 mm)</option>
                    </select>
                    <button type="submit" class="btn">Update Sheet</button>
                    <button type="button" onclick="window.print()" class="btn btn-primary">Print Labels</button>
                    <a href="{{ route('products.index') }}" class="btn">Back</a>
                </div>
            </div>

            <div class="config-grid">
                @foreach ($labels as $item)
                    @php $product = $item['product']; @endphp
                    <div class="config-item">
                        <label for="qty_{{ $product->id }}" title="{{ $product->name }}">
                            {{ $product->name }} ({{ $product->sku }})
                        </label>
                        <input
                            id="qty_{{ $product->id }}"
                            type="number"
                            name="quantities[{{ $product->id }}]"
                            min="1"
                            max="100"
                            value="{{ $item['quantity'] }}"
                        />
                    </div>
                @endforeach
            </div>
        </form>
    </div>

    <main class="sheet">
        @foreach ($labels as $item)
            @php $product = $item['product']; @endphp
            @for ($copy = 0; $copy < $item['quantity']; $copy++)
                <div class="label-card label-{{ $labelSize }}">
                    <div class="label-name">{{ $product->name }}</div>
                    <div class="label-meta">
                        <span>{{ $product->sku }}</span>
                        <span>₹{{ number_format((float) $product->selling_price, 2) }}</span>
                    </div>
                    @if ($item['svg'])
                        <div class="label-svg">{!! $item['svg'] !!}</div>
                        <div class="label-code">{{ $product->barcode }}</div>
                    @else
                        <div class="label-missing">No barcode assigned</div>
                    @endif
                </div>
            @endfor
        @endforeach
    </main>
</body>
</html>
