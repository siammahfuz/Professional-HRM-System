<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::withCount(['employees', 'designations'])
            ->with('head')
            ->orderBy('name')
            ->get();

        $stats = [
            'departments' => $departments->count(),
            'employees' => Employee::where('status', 'active')->count(),
            'designations' => \App\Models\Designation::count(),
            'unassigned' => Employee::whereNull('department_id')->where('status', 'active')->count(),
        ];

        return view('departments.index', [
            'departments' => $departments,
            'employees' => Employee::active()->orderBy('first_name')->get(),
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')],
            'code' => ['required', 'string', 'max:10', Rule::unique('departments', 'code')],
            'head_id' => ['nullable', 'exists:employees,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $department = Department::create($data);

        AuditLog::record('department_created', 'departments', 'Created department '.$department->name, $department);

        return back()->with('success', 'Department created.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'code' => ['required', 'string', 'max:10', Rule::unique('departments', 'code')->ignore($department->id)],
            'head_id' => ['nullable', 'exists:employees,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $department->update($data);

        AuditLog::record('department_updated', 'departments', 'Updated department '.$department->name, $department);

        return back()->with('success', 'Department updated.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->employees()->exists()) {
            return back()->with('error', 'This department still has employees. Reassign them before deleting.');
        }

        $name = $department->name;
        $department->delete();

        AuditLog::record('department_deleted', 'departments', 'Deleted department '.$name);

        return back()->with('success', 'Department deleted.');
    }
}
