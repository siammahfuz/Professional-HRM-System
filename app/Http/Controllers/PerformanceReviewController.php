<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PerformanceReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerformanceReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = PerformanceReview::with(['employee.department', 'reviewer']);

        $this->scope($query);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('review_type', $request->string('type'));
        }
        if ($request->filled('employee')) {
            $query->where('employee_id', $request->integer('employee'));
        }

        $reviews = $query->latest()->paginate(12)->withQueryString();

        $base = PerformanceReview::query();
        $this->scope($base);

        return view('performance.reviews.index', [
            'reviews' => $reviews,
            'employees' => $this->employeeOptions(),
            'stats' => [
                'total' => (clone $base)->count(),
                'completed' => (clone $base)->whereIn('status', ['completed', 'acknowledged'])->count(),
                'pending' => (clone $base)->whereIn('status', ['draft', 'in_progress'])->count(),
                'average' => round((float) (clone $base)->avg('overall_rating'), 2),
            ],
        ]);
    }

    public function show(PerformanceReview $review): View
    {
        $this->authorizeView($review);

        $review->load(['employee.department', 'employee.designation', 'reviewer', 'goals']);

        return view('performance.reviews.show', ['review' => $review]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['review_no'] = PerformanceReview::generateReviewNo();
        $data['reviewer_id'] = $data['reviewer_id'] ?? $request->user()->employee?->id;
        $data['status'] = 'draft';

        $review = PerformanceReview::create($data);

        AuditLog::record('review_created', 'performance', 'Created performance review '.$review->review_no, $review);

        return redirect()->route('performance.reviews.show', $review)->with('success', 'Performance review created.');
    }

    public function update(Request $request, PerformanceReview $review): RedirectResponse
    {
        $data = $this->validated($request);
        $review->update($data);

        return back()->with('success', 'Performance review updated.');
    }

    public function submit(PerformanceReview $review): RedirectResponse
    {
        $review->update(['status' => 'submitted', 'submitted_at' => now()]);
        AuditLog::record('review_submitted', 'performance', 'Submitted performance review '.$review->review_no, $review);

        return back()->with('success', 'Review submitted. The employee can now acknowledge it.');
    }

    public function acknowledge(Request $request, PerformanceReview $review): RedirectResponse
    {
        $user = $request->user();
        abort_unless($review->employee?->user_id === $user->id || $user->hasPermission('performance.manage'), 403);

        $request->validate(['employee_feedback' => ['nullable', 'string', 'max:2000']]);

        $review->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'employee_feedback' => $request->input('employee_feedback', $review->employee_feedback),
        ]);

        return back()->with('success', 'Review acknowledged. Thank you for your feedback.');
    }

    public function destroy(PerformanceReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Performance review deleted.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'reviewer_id' => ['nullable', 'exists:employees,id'],
            'period' => ['required', 'string', 'max:80'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after:period_start'],
            'review_type' => ['required', Rule::in(['annual', 'mid_year', 'quarterly', 'probation', 'probation_end'])],
            'overall_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'strengths' => ['nullable', 'string', 'max:3000'],
            'improvements' => ['nullable', 'string', 'max:3000'],
            'manager_feedback' => ['nullable', 'string', 'max:3000'],
            'goals_completed' => ['nullable', 'integer', 'min:0', 'max:100'],
            'goals_total' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'in_progress', 'submitted', 'completed', 'acknowledged'])],
        ]);
    }

    protected function scope($query): void
    {
        $user = auth()->user();
        if ($user->isManager()) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $user->employee?->department_id));
        }
    }

    protected function authorizeView(PerformanceReview $review): void
    {
        $user = auth()->user();
        if ($user->isHr() || $review->employee?->user_id === $user->id) {
            return;
        }
        if ($user->isManager() && $review->employee?->department_id === $user->employee?->department_id) {
            return;
        }
        abort(403);
    }

    protected function employeeOptions()
    {
        $query = Employee::active()->orderBy('first_name');
        if (auth()->user()->isManager()) {
            $query->where('department_id', auth()->user()->employee?->department_id);
        }

        return $query->get();
    }
}
