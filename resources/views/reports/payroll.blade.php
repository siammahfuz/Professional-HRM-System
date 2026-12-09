@extends('layouts.app')

@section('title', 'Payroll Report')
@section('page_title', 'Payroll Report')
@section('breadcrumb', 'Insights / Reports / Payroll')

@section('content')
    @php
        $monthName = \Carbon\Carbon::create()->month($month)->format('F');
        $maxDeptNet = max($byDepartment->max('net'), 1);
    @endphp

    <div class="page-head">
        <div>
            <h2>Payroll Report — {{ $monthName }} {{ $year }}</h2>
            <p>Salary cost breakdown, department distribution and payment status.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('reports.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Analytics</a>
            <a href="{{ route('reports.export', ['payroll', 'pdf']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-light"><i class="fa-solid fa-file-pdf text-danger"></i> PDF</a>
            <a href="{{ route('reports.export', ['payroll', 'xlsx']) }}?{{ http_build_query(request()->query()) }}" class="btn btn-primary"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Gross Payroll" :value="number_format($summary['gross'], 2)" icon="fa-solid fa-money-bill-wave" color="#2563eb" />
        <x-stat-card label="Deductions" :value="number_format($summary['deductions'], 2)" icon="fa-solid fa-minus" color="#dc2626" />
        <x-stat-card label="Net Payroll" :value="number_format($summary['net'], 2)" icon="fa-solid fa-money-check-dollar" color="#16a34a" />
        <x-stat-card label="Already Paid" :value="number_format($summary['paid'], 2)" icon="fa-solid fa-circle-check" color="#0891b2" />
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form action="{{ route('reports.payroll') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center w-100">
                        <h5 class="mb-0 me-auto">Employee Payroll</h5>
                        <select name="month" class="form-select form-select-sm" style="width:auto">
                            @foreach (range(1, 12) as $m)
                                <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                            @endforeach
                        </select>
                        <select name="year" class="form-select form-select-sm" style="width:auto">
                            @foreach (range((int) now()->year, (int) now()->year - 3) as $y)
                                <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                        <select name="department" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                            <option value="">All departments</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                    </form>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Employee</th><th>Department</th><th class="text-end">Gross</th><th class="text-end">Deductions</th><th class="text-end">Net</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($payrolls as $payroll)
                                <tr>
                                    <td>
                                        <a href="{{ route('payroll.show', $payroll) }}" class="cell-title text-decoration-none d-block">{{ $payroll->employee?->full_name }}</a>
                                        <span class="cell-sub">{{ $payroll->payroll_no }}</span>
                                    </td>
                                    <td>{{ $payroll->employee?->department?->name ?? '—' }}</td>
                                    <td class="text-end">{{ number_format($payroll->gross_salary, 2) }}</td>
                                    <td class="text-end text-danger">{{ number_format($payroll->total_deductions, 2) }}</td>
                                    <td class="text-end"><strong>{{ number_format($payroll->net_salary, 2) }}</strong></td>
                                    <td>
                                        @php $color = match ($payroll->status) { 'paid' => 'success', 'approved' => 'primary', 'pending' => 'warning', default => 'secondary' }; @endphp
                                        <span class="badge badge-soft-{{ $color }}">{{ ucfirst($payroll->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-money-check-dollar"></i>No payroll records for this period.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">Total</th>
                                <th class="text-end">{{ number_format($summary['gross'], 2) }}</th>
                                <th class="text-end">{{ number_format($summary['deductions'], 2) }}</th>
                                <th class="text-end">{{ number_format($summary['net'], 2) }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @if ($payrolls->hasPages())
                    <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $payrolls->links() }}</div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5>Net Pay by Department</h5></div>
                <div class="card-body">
                    @forelse ($byDepartment as $row)
                        <div class="{{ ! $loop->last ? 'mb-3' : '' }}">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span style="font-size:.82rem">{{ $row['name'] }} <span class="cell-sub">({{ $row['count'] }})</span></span>
                                <strong style="font-size:.8rem">{{ number_format($row['net'], 2) }}</strong>
                            </div>
                            <div class="progress" style="height:6px"><div class="progress-bar" style="width:{{ round(($row['net'] / $maxDeptNet) * 100) }}%"></div></div>
                        </div>
                    @empty
                        <div class="table-empty py-3">No payroll data.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
