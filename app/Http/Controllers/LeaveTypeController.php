<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function index(): View
    {
        return view('leaves.types', [
            'types' => LeaveType::withCount('applications')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('leave_types', 'name')],
            'code' => ['required', 'string', 'max:10', Rule::unique('leave_types', 'code')],
            'color' => ['required', 'string', 'max:9'],
            'days_per_year' => ['required', 'numeric', 'min:0', 'max:365'],
            'is_paid' => ['nullable', 'boolean'],
            'requires_approval' => ['nullable', 'boolean'],
            'carry_forward' => ['nullable', 'boolean'],
            'max_carry_forward' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['is_paid'] = $request->boolean('is_paid');
        $data['requires_approval'] = $request->boolean('requires_approval', true);
        $data['carry_forward'] = $request->boolean('carry_forward');
        $data['is_active'] = true;

        $type = LeaveType::create($data);

        AuditLog::record('leave_type_created', 'leave', 'Created leave type '.$type->name, $type);

        return back()->with('success', 'Leave type created.');
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('leave_types', 'name')->ignore($leaveType->id)],
            'code' => ['required', 'string', 'max:10', Rule::unique('leave_types', 'code')->ignore($leaveType->id)],
            'color' => ['required', 'string', 'max:9'],
            'days_per_year' => ['required', 'numeric', 'min:0', 'max:365'],
            'max_carry_forward' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['is_paid'] = $request->boolean('is_paid');
        $data['requires_approval'] = $request->boolean('requires_approval');
        $data['carry_forward'] = $request->boolean('carry_forward');
        $data['is_active'] = $request->boolean('is_active');

        $leaveType->update($data);

        return back()->with('success', 'Leave type updated.');
    }

    public function destroy(LeaveType $leaveType): RedirectResponse
    {
        if ($leaveType->applications()->exists()) {
            return back()->with('error', 'This leave type has applications and cannot be deleted. Deactivate it instead.');
        }

        $leaveType->update(['is_active' => false]);

        return back()->with('success', 'Leave type deactivated.');
    }
}
