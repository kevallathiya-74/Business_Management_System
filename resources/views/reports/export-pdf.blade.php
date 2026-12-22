<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] ?? 'Report' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10px; margin: 12px; }
        .header { border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 10px; }
        .title { font-size: 15px; font-weight: bold; }
        .meta { color: #475569; font-size: 9px; margin-top: 3px; line-height: 1.4; }
        .note { background: #f8fafc; border: 1px solid #cbd5e1; padding: 6px 8px; margin-bottom: 10px; font-size: 9px; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background-color: #f1f5f9; font-size: 9px; font-weight: bold; }
        .totals td { background-color: #f8fafc; font-weight: bold; border-top: 2px solid #0f172a; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $meta['title'] ?? 'Report' }}</div>
        <div class="meta">
            Date Range: {{ $meta['date_range'] ?? 'All Dates' }} |
            Branch: {{ $meta['branch_summary'] ?? 'All Accessible Branches' }} |
            Warehouse: {{ $meta['warehouse_summary'] ?? 'All Warehouses' }} |
            Generated: {{ $meta['generated_at'] ?? now()->format('d M Y, H:i:s') }}
        </div>
    </div>

    @if (! empty($meta['note']))
        <div class="note">{{ $meta['note'] }}</div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headings)) }}" style="text-align: center; color: #64748b;">
                        No records found for the selected filters.
                    </td>
                </tr>
            @endforelse
            @if (! empty($totalsRow))
                <tr class="totals">
                    @foreach ($totalsRow as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
