<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PerformanceGoal;
use App\Models\PerformanceReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerformanceGoalController extends Controller
{
    public function index(Request $request): View
    {
        $query = PerformanceGoal::with(['employee.department', 'review']);

        if (auth()->user()->isManager()) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', auth()->user()->employee?->department_id));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('employee')) {
            $query->where('employee_id', $request->integer('employee'));
        }

        return view('performance.goals.index', [
            'goals' => $query->latest()->paginate(15)->withQueryString(),
            'employees' => Employee::active()->orderBy('first_name')->get(),
            'reviews' => PerformanceReview::latest()->limit(60)->get(),
            'stats' => [
                'total' => PerformanceGoal::count(),
                'in_progress' => PerformanceGoal::where('status', 'in_progress')->count(),
                'completed' => PerformanceGoal::where('status', 'completed')->count(),
                'average_progress' => round((float) PerformanceGoal::avg('progress'), 1),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['status'] = $data['status'] ?? 'not_started';
        $data['progress'] = $data['progress'] ?? 0;

        PerformanceGoal::create($data);

        return back()->with('success', 'Goal created.');
    }

    public function update(Request $request, PerformanceGoal $goal): RedirectResponse
    {
        $data = $this->validated($request);
        $goal->update($data);

        return back()->with('success', 'Goal updated.');
    }

    public function destroy(PerformanceGoal $goal): RedirectResponse
    {
        $goal->delete();

        return back()->with('success', 'Goal deleted.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'performance_review_id' => ['nullable', 'exists:performance_reviews,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'kpi' => ['nullable', 'string', 'max:255'],
            'target' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'integer', 'min:0', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['nullable', Rule::in(['not_started', 'in_progress', 'completed', 'overdue', 'cancelled'])],
        ]);
    }
}
