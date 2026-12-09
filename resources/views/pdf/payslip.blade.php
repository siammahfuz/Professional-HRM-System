<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip {{ $payslip->payslip_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1e293b; font-size: 11px; margin: 0; padding: 28px; }
        .header { width: 100%; border-bottom: 3px solid #2563eb; padding-bottom: 14px; margin-bottom: 18px; }
        .header td { vertical-align: top; }
        .brand { font-size: 22px; font-weight: bold; color: #2563eb; letter-spacing: -.5px; }
        .muted { color: #64748b; }
        .title { text-align: right; font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #0f172a; }
        .meta { margin-top: 4px; text-align: right; color: #64748b; }
        .employee-box { width: 100%; background: #f1f5f9; border-radius: 6px; padding: 12px; margin-bottom: 18px; }
        .employee-box td { padding: 3px 6px; font-size: 10.5px; }
        .employee-box .label { color: #64748b; width: 26%; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th { background: #2563eb; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
        table.items td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
        table.items .amount { text-align: right; }
        table.items .total td { background: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1; }
        .net { margin-top: 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 12px 16px; }
        .net table { width: 100%; }
        .net .amount { text-align: right; font-size: 18px; font-weight: bold; color: #047857; }
        .footer { margin-top: 26px; padding-top: 12px; border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 9px; text-align: center; }
        .note { margin-top: 14px; font-size: 9.5px; color: #64748b; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width:55%">
                <div class="brand">{{ $companyName }}</div>
                <div class="muted" style="margin-top:4px;font-size:10px">{!! nl2br(e($companyAddress)) !!}</div>
                @if ($companyTaxId)<div class="muted" style="font-size:10px">Tax ID: {{ $companyTaxId }}</div>@endif
            </td>
            <td style="width:45%">
                <div class="title">Payslip</div>
                <div class="meta">{{ $payroll->periodLabel() }}</div>
                <div class="meta">Payslip No: {{ $payslip->payslip_no }}</div>
                <div class="meta">Generated: {{ $payslip->generated_at?->format('d M Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="employee-box">
        <tr>
            <td class="label">Employee</td>
            <td><strong>{{ $payroll->employee?->full_name }}</strong></td>
            <td class="label">Employee ID</td>
            <td>{{ $payroll->employee?->employee_code }}</td>
        </tr>
        <tr>
            <td class="label">Designation</td>
            <td>{{ $payroll->employee?->designation?->title ?? '—' }}</td>
            <td class="label">Department</td>
            <td>{{ $payroll->employee?->department?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Bank</td>
            <td>{{ $payroll->employee?->bank_name ?? '—' }}</td>
            <td class="label">Account No</td>
            <td>{{ $payroll->employee?->bank_account_number ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Tax ID</td>
            <td>{{ $payroll->employee?->tax_id ?? '—' }}</td>
            <td class="label">Joining Date</td>
            <td>{{ $payroll->employee?->joining_date?->format('d M Y') }}</td>
        </tr>
    </table>

    <table class="items">
        <tr>
            <th style="width:50%">Earnings</th>
            <th class="amount" style="width:50%">Amount</th>
        </tr>
        @foreach ($payroll->items->where('component_type', 'earning') as $item)
            <tr><td>{{ $item->component_name }}</td><td class="amount">{{ number_format($item->amount, 2) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total Earnings</td><td class="amount">{{ number_format($payroll->gross_salary + $payroll->overtime_amount + $payroll->bonus, 2) }}</td></tr>
    </table>

    <table class="items" style="margin-top:14px">
        <tr>
            <th style="width:50%">Deductions</th>
            <th class="amount" style="width:50%">Amount</th>
        </tr>
        @foreach ($payroll->items->where('component_type', 'deduction') as $item)
            <tr><td>{{ $item->component_name }}</td><td class="amount">{{ number_format($item->amount, 2) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total Deductions</td><td class="amount">{{ number_format($payroll->total_deductions, 2) }}</td></tr>
    </table>

    <div class="net">
        <table>
            <tr>
                <td style="font-size:11px;color:#047857;font-weight:bold;text-transform:uppercase;letter-spacing:.5px">Net Pay ({{ \App\Support\Settings::currency() }})</td>
                <td class="amount">{{ number_format($payroll->net_salary, 2) }}</td>
            </tr>
        </table>
    </div>

    <table style="width:100%;margin-top:14px;font-size:9.5px;color:#64748b">
        <tr>
            <td>Working days: <strong>{{ $payroll->working_days }}</strong></td>
            <td>Present: <strong>{{ $payroll->present_days }}</strong></td>
            <td>Absent: <strong>{{ $payroll->absent_days }}</strong></td>
            <td>Paid leave: <strong>{{ $payroll->leave_days }}</strong></td>
            <td>Overtime: <strong>{{ $payroll->overtime_hours }} h</strong></td>
        </tr>
    </table>

    <div class="note">
        This is a computer-generated payslip and does not require a signature. Please contact the HR department for any queries regarding your salary.
    </div>

    <div class="footer">
        {{ $companyName }} &middot; {{ $companyAddress }} &middot; Generated {{ $payslip->generated_at?->format('d M Y, h:i A') }}
    </div>
</body>
</html>
