<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DesignationController extends Controller
{
    public function index(): View
    {
        $designations = Designation::with('department')
            ->withCount('employees')
            ->when(request('department'), fn ($q) => $q->where('department_id', request('department')))
            ->orderBy('title')
            ->get();

        return view('designations.index', [
            'designations' => $designations,
            'departments' => Department::orderBy('name')->get(),
            'stats' => [
                'total' => Designation::count(),
                'active' => Designation::where('is_active', true)->count(),
                'unassigned' => Employee::whereNull('designation_id')->where('status', 'active')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
            'level' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $designation = Designation::create($data);

        AuditLog::record('designation_created', 'designations', 'Created designation '.$designation->title, $designation);

        return back()->with('success', 'Designation created.');
    }

    public function update(Request $request, Designation $designation): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'exists:departments,id'],
            'level' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $designation->update($data);

        AuditLog::record('designation_updated', 'designations', 'Updated designation '.$designation->title, $designation);

        return back()->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation): RedirectResponse
    {
        if ($designation->employees()->exists()) {
            return back()->with('error', 'This designation is assigned to employees and cannot be deleted.');
        }

        $title = $designation->title;
        $designation->delete();

        AuditLog::record('designation_deleted', 'designations', 'Deleted designation '.$title);

        return back()->with('success', 'Designation deleted.');
    }
}
