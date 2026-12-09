@extends('layouts.app')

@section('title', 'Run Payroll')
@section('page_title', 'Run Payroll')
@section('breadcrumb', 'Finance / Payroll / Generate')

@section('content')
    <div class="page-head">
        <div>
            <h2>Generate Monthly Payroll</h2>
            <p>The system computes gross pay, attendance deductions, overtime, advances, loans and tax automatically.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('payroll.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <form action="{{ route('payroll.store') }}" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <div><h5>Select Employees</h5><div class="card-subtitle">Only employees with a configured salary structure are listed</div></div>
                        <button type="button" class="btn btn-light btn-sm ms-auto" id="selectAll">Select all</button>
                    </div>
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th style="width:40px"></th><th>Employee</th><th>Department</th><th>Basic</th><th>Gross</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($employees as $employee)
                                    @php $already = $existing->contains($employee->id); @endphp
                                    <tr>
                                        <td>
                                            <input class="form-check-input employee-check" type="checkbox" name="employees[]" value="{{ $employee->id }}"
                                                   id="emp{{ $employee->id }}" @checked(! $already) @disabled($already)>
                                        </td>
                                        <td>
                                            <label for="emp{{ $employee->id }}" class="d-flex align-items-center gap-2 mb-0">
                                                <img src="{{ $employee->photoUrl() }}" class="avatar avatar-sm" alt="">
                                                <span>
                                                    <span class="cell-title d-block">{{ $employee->full_name }}</span>
                                                    <span class="cell-sub">{{ $employee->employee_code }}</span>
                                                </span>
                                            </label>
                                        </td>
                                        <td>{{ $employee->department?->name ?? '—' }}</td>
                                        <td>{{ \App\Support\Settings::money($employee->salaryStructure?->basic_salary) }}</td>
                                        <td>{{ \App\Support\Settings::money($employee->salaryStructure?->gross_salary) }}</td>
                                        <td>
                                            @if ($already)
                                                <span class="badge badge-soft-warning">Already generated</span>
                                            @else
                                                <span class="badge badge-soft-success">Ready</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="table-empty"><i class="fa-solid fa-layer-group"></i>No employees have salary structures configured yet. <a href="{{ route('salaries.index') }}">Configure salaries</a> first.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h5>Payroll Period</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required">Month</label>
                            <select name="month" class="form-select" required>
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}" @selected((int) old('month', $month) === $m)>{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Year</label>
                            <select name="year" class="form-select" required>
                                @foreach (range((int) now()->year + 1, (int) now()->year - 2) as $y)
                                    <option value="{{ $y }}" @selected((int) old('year', $year) === $y)>{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bonus (applied to all selected)</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ \App\Support\Settings::currencySymbol() }}</span>
                                <input type="number" name="bonus" value="{{ old('bonus', 0) }}" min="0" step="0.01" class="form-control">
                            </div>
                        </div>
                        <div class="alert alert-info mb-0" style="font-size:.78rem">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Generation creates <strong>pending</strong> records. Approve each payslip before marking it paid.
                        </div>
                    </div>
                    <div class="card-body border-top d-grid" style="border-color:var(--hr-border)!important">
                        <button class="btn btn-primary"><i class="fa-solid fa-play"></i> Generate payroll</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.getElementById('selectAll')?.addEventListener('click', function () {
            const boxes = [...document.querySelectorAll('.employee-check:not(:disabled)')];
            const allChecked = boxes.every((b) => b.checked);
            boxes.forEach((b) => { b.checked = !allChecked; });
            this.textContent = allChecked ? 'Select all' : 'Clear selection';
        });
    </script>
@endpush
