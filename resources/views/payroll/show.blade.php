@extends('layouts.app')

@section('title', 'Payroll Details')
@section('page_title', 'Payroll Details')
@section('breadcrumb', 'Finance / Payroll / Details')

@section('content')
    @php
        $u = auth()->user();
        $earnings = $payroll->items->where('component_type', 'earning');
        $deductions = $payroll->items->where('component_type', 'deduction');
    @endphp

    <div class="page-head">
        <div>
            <h2>{{ $payroll->payroll_no }}</h2>
            <p>{{ $payroll->periodLabel() }} &middot; {{ $payroll->employee?->full_name }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('payroll.index', ['month' => $payroll->month, 'year' => $payroll->year]) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            <a href="{{ route('payroll.payslip', $payroll) }}" class="btn btn-primary"><i class="fa-solid fa-file-pdf"></i> Download payslip</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <img src="{{ $payroll->employee?->photoUrl() }}" class="avatar avatar-lg" alt="">
                        <div class="flex-grow-1">
                            <h5 class="mb-0">{{ $payroll->employee?->full_name }}</h5>
                            <div class="cell-sub">{{ $payroll->employee?->designation?->title }} &middot; {{ $payroll->employee?->department?->name }} &middot; {{ $payroll->employee?->employee_code }}</div>
                        </div>
                        <span class="badge badge-soft-{{ $payroll->statusColor() }}" style="font-size:.78rem;padding:.5em .9em">{{ ucfirst($payroll->status) }}</span>
                    </div>
                    <hr>
                    <div class="row g-3 text-center">
                        <div class="col-6 col-md-3">
                            <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Gross Salary</div>
                            <div class="fw-bold mt-1" style="font-size:1.05rem">{{ \App\Support\Settings::money($payroll->gross_salary) }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Allowances</div>
                            <div class="fw-bold mt-1" style="font-size:1.05rem">{{ \App\Support\Settings::money($payroll->total_allowances) }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Deductions</div>
                            <div class="fw-bold mt-1 text-danger" style="font-size:1.05rem">-{{ \App\Support\Settings::money($payroll->total_deductions) }}</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:var(--hr-muted)">Net Pay</div>
                            <div class="fw-bold mt-1 text-success" style="font-size:1.05rem">{{ \App\Support\Settings::money($payroll->net_salary) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Actions</h5></div>
                <div class="card-body d-grid gap-2">
                    @if ($u->hasPermission('payroll.approve') && $payroll->status === 'pending')
                        <form action="{{ route('payroll.approve', $payroll) }}" method="POST">
                            @csrf
                            <button class="btn btn-success w-100"><i class="fa-solid fa-check"></i> Approve payroll</button>
                        </form>
                    @endif
                    @if ($u->hasPermission('payroll.approve') && $payroll->status === 'approved')
                        <form action="{{ route('payroll.pay', $payroll) }}" method="POST">
                            @csrf
                            <input type="hidden" name="payment_method" value="bank_transfer">
                            <button class="btn btn-primary w-100"><i class="fa-solid fa-money-bill-transfer"></i> Mark as paid</button>
                        </form>
                    @endif
                    @if ($payroll->status === 'paid')
                        <div class="alert alert-success mb-0" style="font-size:.8rem">
                            <i class="fa-solid fa-circle-check me-1"></i> Paid on {{ $payroll->paid_at?->format('d M Y, h:i A') }}
                            @if ($payroll->payment_method) via {{ ucwords(str_replace('_', ' ', $payroll->payment_method)) }} @endif
                        </div>
                    @endif
                    @if ($u->hasPermission('payroll.manage') && $payroll->status !== 'paid')
                        <form action="{{ route('payroll.destroy', $payroll) }}" method="POST" data-confirm="Delete this payroll record?">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger w-100"><i class="fa-solid fa-trash"></i> Delete record</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="text-success"><i class="fa-solid fa-plus-circle me-2"></i>Earnings</h5></div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <tbody>
                            @forelse ($earnings as $item)
                                <tr><td>{{ $item->component_name }}</td><td class="text-end">{{ \App\Support\Settings::money($item->amount) }}</td></tr>
                            @empty
                                <tr><td class="table-empty">No earnings recorded.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="background:var(--hr-surface-2)">
                                <th>Total Earnings</th>
                                <th class="text-end">{{ \App\Support\Settings::money($payroll->gross_salary + $payroll->overtime_amount + $payroll->bonus) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="text-danger"><i class="fa-solid fa-minus-circle me-2"></i>Deductions</h5></div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <tbody>
                            @forelse ($deductions as $item)
                                <tr><td>{{ $item->component_name }}</td><td class="text-end">-{{ \App\Support\Settings::money($item->amount) }}</td></tr>
                            @empty
                                <tr><td class="table-empty">No deductions recorded.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="background:var(--hr-surface-2)">
                                <th>Total Deductions</th>
                                <th class="text-end">-{{ \App\Support\Settings::money($payroll->total_deductions) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5>Attendance Summary</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Working days</span><strong>{{ $payroll->working_days }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Present days</span><strong>{{ $payroll->present_days }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Absent days</span><strong>{{ $payroll->absent_days }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Leave days</span><strong>{{ $payroll->leave_days }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Overtime</span><strong>{{ $payroll->overtime_hours }} h</strong></div>
                    @if ($payroll->attendance_deduction > 0)
                        <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Attendance deduction</span><strong class="text-danger">-{{ \App\Support\Settings::money($payroll->attendance_deduction) }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5>Processing Info</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Processed by</span><strong>{{ $payroll->processor?->name ?? 'System' }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Approved by</span><strong>{{ $payroll->approver?->name ?? 'Not approved' }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Approved at</span><strong>{{ $payroll->approved_at?->format('d M Y, h:i A') ?? '—' }}</strong></div>
                    <div class="d-flex justify-content-between py-1" style="font-size:.82rem"><span>Payslip number</span><strong>{{ $payroll->payslip?->payslip_no ?? 'Generated on download' }}</strong></div>
                </div>
            </div>
        </div>
    </div>
@endsection
