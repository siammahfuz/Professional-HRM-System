<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\SalaryStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryStructureController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::with(['salaryStructure', 'department', 'designation'])
            ->when($request->filled('department'), fn ($q) => $q->where('department_id', $request->integer('department')))
            ->when($request->filled('q'), fn ($q) => $q->search($request->string('q')));

        $employees = $query->orderBy('first_name')->paginate(20)->withQueryString();

        $structures = SalaryStructure::all();
        $stats = [
            'configured' => $structures->count(),
            'gross' => (float) $structures->sum(fn ($s) => $s->gross_salary),
            'net' => (float) $structures->sum(fn ($s) => $s->net_salary),
            'average' => $structures->count() ? round($structures->avg(fn ($s) => $s->gross_salary), 2) : 0,
        ];

        return view('salaries.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->get(),
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'house_rent' => ['nullable', 'numeric', 'min:0'],
            'medical_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'tax_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['currency'] = \App\Support\Settings::currency();
        $data['created_by'] = auth()->id();
        foreach (['house_rent', 'medical_allowance', 'transport_allowance', 'other_allowance', 'tax_deduction', 'other_deduction', 'overtime_rate'] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        $structure = SalaryStructure::updateOrCreate(['employee_id' => $data['employee_id']], $data);
        $employee = Employee::find($data['employee_id']);

        AuditLog::record('salary_structure_saved', 'payroll', 'Salary structure saved for '.$employee?->full_name, $structure);

        return back()->with('success', 'Salary structure saved for '.$employee?->full_name.'.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $structure = $employee->salaryStructure;

        if (! $structure) {
            return back()->with('error', 'This employee has no salary structure yet.');
        }

        $data = $request->validate([
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'house_rent' => ['nullable', 'numeric', 'min:0'],
            'medical_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'tax_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (['house_rent', 'medical_allowance', 'transport_allowance', 'other_allowance', 'tax_deduction', 'other_deduction', 'overtime_rate'] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        $structure->update($data);

        AuditLog::record('salary_structure_updated', 'payroll', 'Salary structure updated for '.$employee->full_name, $structure);

        return back()->with('success', 'Salary structure updated.');
    }
}
