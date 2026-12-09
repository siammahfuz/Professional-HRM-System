@extends('layouts.app')

@section('title', 'Advances & Loans')
@section('page_title', 'Advances & Loans')
@section('breadcrumb', 'Finance / Advances & Loans')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Employee Advances & Loans</h2>
            <p>Manage salary advances and installment loans. Approved amounts are deducted automatically in payroll.</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#advanceModal"><i class="fa-solid fa-hand-holding-dollar"></i> New advance</button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loanModal"><i class="fa-solid fa-building-columns"></i> New loan</button>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Approved Advances" :value="\App\Support\Settings::money($stats['advance_total'])" icon="fa-solid fa-hand-holding-dollar" color="#2563eb" />
        <x-stat-card label="Pending Advances" :value="number_format($stats['advance_pending'])" icon="fa-solid fa-hourglass-half" color="#d97706" />
        <x-stat-card label="Outstanding Loans" :value="\App\Support\Settings::money($stats['loan_outstanding'])" icon="fa-solid fa-building-columns" color="#dc2626" />
        <x-stat-card label="Active Loans" :value="number_format($stats['loan_active'])" icon="fa-solid fa-file-invoice-dollar" color="#0891b2" />
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h5>Salary Advances</h5><div class="card-subtitle">One-off advances recovered on the repayment date</div></div>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Employee</th><th>Amount</th><th>Repayment</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($advances as $advance)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $advance->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $advance->request_date?->format('d M Y') }}</span>
                                    </td>
                                    <td class="fw-semibold">{{ \App\Support\Settings::money($advance->amount) }}</td>
                                    <td>{{ $advance->repayment_date?->format('d M Y') }}</td>
                                    <td><span class="badge badge-soft-{{ match($advance->status) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning' } }}">{{ ucfirst($advance->status) }}</span></td>
                                    <td class="text-end">
                                        @if ($advance->status === 'pending')
                                            <div class="d-flex gap-1 justify-content-end">
                                                <form action="{{ route('loans.advances.approve', $advance) }}" method="POST">@csrf<button class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button></form>
                                                <form action="{{ route('loans.advances.reject', $advance) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-danger" title="Reject"><i class="fa-solid fa-xmark"></i></button></form>
                                            </div>
                                        @else
                                            <span class="cell-sub">{{ $advance->reason ? str($advance->reason)->limit(30) : '—' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="table-empty"><i class="fa-solid fa-hand-holding-dollar"></i>No salary advances recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($advances->hasPages())
                    <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $advances->links() }}</div>
                @endif
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h5>Employee Loans</h5><div class="card-subtitle">Recovered through monthly installments</div></div>
                </div>
                <div class="table-wrap">
                    <table class="table table-app">
                        <thead><tr><th>Loan</th><th>Principal</th><th>Installment</th><th>Progress</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($loans as $loan)
                                <tr>
                                    <td>
                                        <span class="cell-title d-block">{{ $loan->employee?->full_name }}</span>
                                        <span class="cell-sub">{{ $loan->loan_no }}</span>
                                    </td>
                                    <td class="fw-semibold">{{ \App\Support\Settings::money($loan->principal_amount) }}</td>
                                    <td>{{ \App\Support\Settings::money($loan->installment_amount) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height:5px;min-width:60px">
                                                <div class="progress-bar" style="width:{{ $loan->total_installments > 0 ? min(100, ($loan->paid_installments / $loan->total_installments) * 100) : 0 }}%"></div>
                                            </div>
                                            <span style="font-size:.7rem">{{ $loan->paid_installments }}/{{ $loan->total_installments }}</span>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-soft-{{ match($loan->status) { 'active' => 'primary', 'completed' => 'success', 'rejected' => 'danger', default => 'warning' } }}">{{ ucfirst($loan->status) }}</span></td>
                                    <td class="text-end">
                                        @if ($loan->status === 'pending')
                                            <div class="d-flex gap-1 justify-content-end">
                                                <form action="{{ route('loans.loans.approve', $loan) }}" method="POST">@csrf<button class="btn btn-sm btn-success" title="Approve"><i class="fa-solid fa-check"></i></button></form>
                                                <form action="{{ route('loans.loans.reject', $loan) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-danger" title="Reject"><i class="fa-solid fa-xmark"></i></button></form>
                                            </div>
                                        @elseif ($loan->status === 'active')
                                            <span class="cell-sub">{{ \App\Support\Settings::money($loan->remainingAmount()) }} left</span>
                                        @else
                                            <span class="cell-sub">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-building-columns"></i>No employee loans recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($loans->hasPages())
                    <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $loans->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="modal fade" id="advanceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('loans.advances.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">New Salary Advance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ \App\Support\Settings::currencySymbol() }}</span>
                            <input type="number" name="amount" min="1" step="0.01" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6"><label class="form-label required">Request date</label><input type="date" name="request_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
                        <div class="col-6"><label class="form-label required">Repayment date</label><input type="date" name="repayment_date" value="{{ now()->addMonth()->toDateString() }}" class="form-control" required></div>
                    </div>
                    <div class="mb-0"><label class="form-label required">Reason</label><textarea name="reason" rows="3" class="form-control" required></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create advance</button></div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="loanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('loans.loans.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">New Employee Loan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select employee</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label required">Principal amount</label>
                            <input type="number" name="principal_amount" min="1" step="0.01" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Interest rate (%)</label>
                            <input type="number" name="interest_rate" min="0" max="100" step="0.01" value="0" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label required">Installment amount</label>
                            <input type="number" name="installment_amount" min="1" step="0.01" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label required">Total installments</label>
                            <input type="number" name="total_installments" min="1" max="120" value="12" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label required">Start date</label>
                            <input type="date" name="start_date" value="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-0"><label class="form-label">Reason</label><textarea name="reason" rows="2" class="form-control"></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create loan</button></div>
            </form>
        </div>
    </div>
@endsection
