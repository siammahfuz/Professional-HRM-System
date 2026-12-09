<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->year;

        $query = LeaveBalance::with(['employee.department', 'leaveType'])
            ->where('year', $year)
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $request->integer('department'))))
            ->when($request->filled('type'), fn ($q) => $q->where('leave_type_id', $request->integer('type')));

        $balances = $query->orderBy('employee_id')->orderBy('leave_type_id')->get();

        return view('leaves.balances', [
            'balances' => $balances,
            'types' => LeaveType::orderBy('name')->get(),
            'employees' => Employee::active()->orderBy('first_name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'year' => $year,
            'years' => range((int) now()->year + 1, (int) now()->year - 3),
        ]);
    }

    public function update(Request $request, LeaveBalance $balance): RedirectResponse
    {
        $data = $request->validate([
            'allocated' => ['required', 'numeric', 'min:0', 'max:365'],
            'used' => ['nullable', 'numeric', 'min:0', 'max:365'],
        ]);

        $balance->update([
            'allocated' => $data['allocated'],
            'used' => $data['used'] ?? $balance->used,
        ]);

        return back()->with('success', 'Leave balance updated for '.$balance->employee->full_name.'.');
    }
}
