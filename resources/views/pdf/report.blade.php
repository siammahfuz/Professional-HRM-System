<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9px;
            color: #1f2937;
            margin: 0;
            padding: 22px 26px;
        }
        .report-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .report-head h1 {
            font-size: 17px;
            margin: 0 0 3px;
            letter-spacing: -0.01em;
        }
        .report-head p {
            margin: 0;
            font-size: 9px;
            color: #6b7280;
        }
        .brand {
            text-align: right;
            font-size: 8px;
            color: #6b7280;
        }
        .brand strong {
            display: block;
            font-size: 12px;
            color: #2563eb;
            letter-spacing: -0.01em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead th {
            background: #eff4ff;
            color: #1e3a8a;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: left;
            padding: 7px 6px;
            border-bottom: 1px solid #c7d6f5;
        }
        tbody td {
            padding: 5.5px 6px;
            border-bottom: 1px solid #eef1f6;
            vertical-align: top;
        }
        tbody tr:nth-child(even) td { background: #fafbfe; }
        .meta {
            margin-top: 14px;
            font-size: 8px;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
            font-size: 7.5px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="report-head">
        <div>
            <h1>{{ $title }}</h1>
            <p>Generated {{ now()->format('d M Y, h:i A') }} · {{ count($rows) }} records</p>
        </div>
        <div class="brand">
            <strong>{{ $companyName }}</strong>
            <span>Human Resources</span>
        </div>
    </div>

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
                        <td>{{ is_numeric($cell) ? number_format((float) $cell, is_float($cell + 0) && floor($cell) != $cell ? 2 : 0) : ($cell ?? '—') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">No records found for the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        {{ $companyName }} · Confidential — generated from Atlas HR for internal use only.
    </div>
</body>
</html>
