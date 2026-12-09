@extends('layouts.app')

@section('title', 'Payroll')
@section('page_title', 'Payroll')
@section('breadcrumb', 'Finance / Payroll')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Payroll Register</h2>
            <p>Generate, review, approve and disburse monthly payroll for your workforce.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('payroll.manage'))
                <a href="{{ route('payroll.create') }}" class="btn btn-primary"><i class="fa-solid fa-money-check-dollar"></i> Run payroll</a>
            @endif
            <a href="{{ route('reports.payroll', ['month' => $month, 'year' => $year]) }}" class="btn btn-light"><i class="fa-solid fa-chart-pie"></i> Payroll report</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Employees" :value="number_format($stats['employees'])" icon="fa-solid fa-users" color="#2563eb" :hint="\App\Support\Settings::money($stats['gross']).' gross'" />
        <x-stat-card label="Total Deductions" :value="\App\Support\Settings::money($stats['deductions'])" icon="fa-solid fa-minus" color="#dc2626" />
        <x-stat-card label="Net Payroll" :value="\App\Support\Settings::money($stats['net'])" icon="fa-solid fa-sack-dollar" color="#16a34a" />
        <x-stat-card label="Pending Approval" :value="number_format($stats['pending'])" icon="fa-solid fa-hourglass-half" color="#d97706" :hint="$stats['approved'].' approved · '.$stats['paid'].' paid'" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('payroll.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div>
                    <label class="form-label">Month</label>
                    <select name="month" class="form-select form-select-sm">
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select form-select-sm">
                        @foreach (range((int) now()->year + 1, (int) now()->year - 3) as $y)
                            <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        @foreach (['draft' => 'Draft', 'pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select form-select-sm">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Search</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name or code">
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('payroll.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Payroll No</th><th>Employee</th><th>Gross</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($payrolls as $payroll)
                        <tr>
                            <td><a href="{{ route('payroll.show', $payroll) }}" class="cell-title text-decoration-none">{{ $payroll->payroll_no }}</a></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $payroll->employee?->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $payroll->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $payroll->employee?->department?->name }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ \App\Support\Settings::money($payroll->gross_salary) }}</td>
                            <td class="text-danger">-{{ \App\Support\Settings::money($payroll->total_deductions) }}</td>
                            <td class="fw-semibold">{{ \App\Support\Settings::money($payroll->net_salary) }}</td>
                            <td><span class="badge badge-soft-{{ $payroll->statusColor() }}">{{ ucfirst($payroll->status) }}</span></td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    @if ($u->hasPermission('payroll.approve') && $payroll->status !== 'paid')
                                        <form action="{{ route('payroll.approve', $payroll) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    @endif
                                    @if ($u->hasPermission('payroll.approve') && $payroll->status === 'approved')
                                        <form action="{{ route('payroll.pay', $payroll) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-primary" title="Mark as paid"><i class="fa-solid fa-money-bill-transfer"></i></button>
                                        </form>
                                    @endif
                                    <a href="{{ route('payroll.payslip', $payroll) }}" class="btn btn-icon btn-sm" title="Download payslip"><i class="fa-solid fa-file-pdf"></i></a>
                                    <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-icon btn-sm" title="View"><i class="fa-regular fa-eye"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="table-empty">
                                <i class="fa-solid fa-money-check-dollar"></i>
                                No payroll records for {{ \Carbon\Carbon::create()->month($month)->format('F') }} {{ $year }}.
                                @if ($u->hasPermission('payroll.manage')) Run payroll to get started. @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payrolls->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $payrolls->links() }}</div>
        @endif
    </div>

    @if ($periods->count())
        <div class="card mt-3">
            <div class="card-header"><h5>Available Payroll Periods</h5></div>
            <div class="card-body d-flex flex-wrap gap-2">
                @foreach ($periods as $period)
                    <a href="{{ route('payroll.index', ['month' => $period->month, 'year' => $period->year]) }}" class="btn btn-light btn-sm">
                        {{ \Carbon\Carbon::create()->month($period->month)->format('M') }} {{ $period->year }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection
