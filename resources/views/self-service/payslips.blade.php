@extends('layouts.app')

@section('title', 'My Payslips')
@section('page_title', 'My Payslips')
@section('breadcrumb', 'Workspace / My Payslips')

@section('content')
    <div class="page-head">
        <div>
            <h2>Payslips &amp; Compensation</h2>
            <p>Download approved and paid payslips for {{ now()->year }} and previous periods.</p>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Year to Date (Net)" :value="number_format($yearToDate, 2)" icon="fa-solid fa-money-check-dollar" color="#16a34a" hint="paid this year" />
        <x-stat-card label="Payslips Available" :value="number_format($payslips->total())" icon="fa-solid fa-file-invoice-dollar" color="#2563eb" />
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Payslip History</h5></div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead><tr><th>Period</th><th>Gross</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th>Paid On</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($payslips as $payroll)
                        <tr>
                            <td>
                                <span class="cell-title d-block">{{ $payroll->periodLabel() }}</span>
                                <span class="cell-sub">{{ $payroll->payroll_no }}</span>
                            </td>
                            <td>{{ number_format($payroll->gross_salary, 2) }}</td>
                            <td class="text-danger">{{ number_format($payroll->total_deductions, 2) }}</td>
                            <td><strong>{{ number_format($payroll->net_salary, 2) }}</strong></td>
                            <td><span class="badge badge-soft-{{ $payroll->statusColor() }}">{{ ucfirst($payroll->status) }}</span></td>
                            <td>{{ $payroll->paid_at?->format('d M Y') ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('me.payslips.download', $payroll) }}" class="btn btn-sm btn-light"><i class="fa-solid fa-download"></i> PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="table-empty"><i class="fa-solid fa-file-invoice-dollar"></i>No payslips available yet. They appear once payroll is approved.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payslips->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $payslips->links() }}</div>
        @endif
    </div>
@endsection
