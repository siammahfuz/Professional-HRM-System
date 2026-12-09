@extends('layouts.app')

@section('title', 'Salary Structures')
@section('page_title', 'Salary Structures')
@section('breadcrumb', 'Finance / Salary Structures')

@section('content')
    <div class="page-head">
        <div>
            <h2>Compensation Framework</h2>
            <p>Configure basic pay, allowances, fixed deductions and overtime rates for each employee.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('payroll.index') }}" class="btn btn-light"><i class="fa-solid fa-money-check-dollar"></i> Payroll</a>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <x-stat-card label="Configured" :value="number_format($stats['configured'])" icon="fa-solid fa-layer-group" color="#2563eb" />
        <x-stat-card label="Monthly Gross" :value="\App\Support\Settings::money($stats['gross'])" icon="fa-solid fa-arrow-trend-up" color="#16a34a" />
        <x-stat-card label="Monthly Net" :value="\App\Support\Settings::money($stats['net'])" icon="fa-solid fa-sack-dollar" color="#0891b2" />
        <x-stat-card label="Average Gross" :value="\App\Support\Settings::money($stats['average'])" icon="fa-solid fa-chart-simple" color="#d97706" />
    </div>

    <div class="card">
        <div class="card-header">
            <form action="{{ route('salaries.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="form-label">Search employee</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, ID, email…">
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
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="{{ route('salaries.index') }}" class="btn btn-light btn-sm">Reset</a>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-app">
                <thead>
                    <tr><th>Employee</th><th>Department</th><th>Basic</th><th>Allowances</th><th>Gross</th><th>Deductions</th><th>Net</th><th class="text-end">Structure</th></tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        @php $structure = $employee->salaryStructure; @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                    <span>
                                        <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                        <span class="cell-sub">{{ $employee->employee_code }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $employee->department?->name ?? '—' }}</td>
                            <td>{{ $structure ? \App\Support\Settings::money($structure->basic_salary) : '—' }}</td>
                            <td>{{ $structure ? \App\Support\Settings::money($structure->total_allowances) : '—' }}</td>
                            <td class="fw-semibold">{{ $structure ? \App\Support\Settings::money($structure->gross_salary) : '—' }}</td>
                            <td class="text-danger">{{ $structure ? '- '.\App\Support\Settings::money($structure->monthly_deductions) : '—' }}</td>
                            <td class="fw-semibold text-success">{{ $structure ? \App\Support\Settings::money($structure->net_salary) : '—' }}</td>
                            <td class="text-end">
                                <button class="btn btn-sm {{ $structure ? 'btn-light' : 'btn-primary' }}" data-bs-toggle="modal" data-bs-target="#salary{{ $employee->id }}">
                                    <i class="fa-solid fa-{{ $structure ? 'pen' : 'plus' }}"></i> {{ $structure ? 'Edit' : 'Configure' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty"><i class="fa-solid fa-users"></i>No employees match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="px-3 py-2 border-top" style="border-color:var(--hr-border)!important">{{ $employees->links() }}</div>
        @endif
    </div>
@endsection

@push('modals')
    @foreach ($employees as $employee)
        @php $structure = $employee->salaryStructure; @endphp
        <div class="modal fade" id="salary{{ $employee->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('salaries.store') }}" method="POST" class="modal-content">
                    @csrf
                    <input type="hidden" name="employee_id" value="{{ $employee->id }}">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Salary Structure</h5>
                            <div class="card-subtitle">{{ $employee->full_name }} &middot; {{ $employee->employee_code }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label required">Basic salary</label>
                                <input type="number" name="basic_salary" value="{{ $structure?->basic_salary ?? 0 }}" min="0" step="0.01" class="form-control salary-input" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">House rent</label>
                                <input type="number" name="house_rent" value="{{ $structure?->house_rent ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Medical allowance</label>
                                <input type="number" name="medical_allowance" value="{{ $structure?->medical_allowance ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Transport allowance</label>
                                <input type="number" name="transport_allowance" value="{{ $structure?->transport_allowance ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Other allowance</label>
                                <input type="number" name="other_allowance" value="{{ $structure?->other_allowance ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Overtime rate / hour</label>
                                <input type="number" name="overtime_rate" value="{{ $structure?->overtime_rate ?? 0 }}" min="0" step="0.01" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Fixed income tax</label>
                                <input type="number" name="tax_deduction" value="{{ $structure?->tax_deduction ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                                <div class="form-text">Leave 0 to use the default % tax rate.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Other deduction</label>
                                <input type="number" name="other_deduction" value="{{ $structure?->other_deduction ?? 0 }}" min="0" step="0.01" class="form-control salary-input">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">Effective from</label>
                                <input type="date" name="effective_from" value="{{ $structure?->effective_from?->format('Y-m-d') ?? now()->toDateString() }}" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <input type="text" name="notes" value="{{ $structure?->notes }}" class="form-control" maxlength="500">
                            </div>
                        </div>
                        <div class="alert alert-light mt-3 mb-0 d-flex justify-content-between" style="font-size:.82rem">
                            <span>Estimated gross: <strong id="grossPreview">0.00</strong></span>
                            <span>Estimated net: <strong id="netPreview">0.00</strong></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save structure</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endpush

@push('scripts')
    <script>
        const symbol = @json(\App\Support\Settings::currencySymbol());
        document.querySelectorAll('.modal').forEach(function (modal) {
            const inputs = modal.querySelectorAll('.salary-input');
            if (!inputs.length) return;
            const gross = modal.querySelector('#grossPreview');
            const net = modal.querySelector('#netPreview');
            const recalc = function () {
                const val = (name) => parseFloat(modal.querySelector(`[name="${name}"]`)?.value || 0) || 0;
                const grossValue = val('basic_salary') + val('house_rent') + val('medical_allowance') + val('transport_allowance') + val('other_allowance');
                const netValue = grossValue - val('tax_deduction') - val('other_deduction');
                gross.textContent = symbol + grossValue.toFixed(2);
                net.textContent = symbol + netValue.toFixed(2);
            };
            inputs.forEach((i) => i.addEventListener('input', recalc));
            recalc();
        });
    </script>
@endpush
