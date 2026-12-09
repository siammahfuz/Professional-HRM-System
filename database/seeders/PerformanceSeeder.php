<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\PerformanceGoal;
use App\Models\PerformanceReview;
use Illuminate\Database\Seeder;

class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        $employees = Employee::all()->keyBy('employee_code');
        $numbers = 1;

        $reviews = [
            ['EMP-0005', 'EMP-0004', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.5, 'completed', 4, 4,
                'Exceptional technical leadership on the platform migration. Consistently raises the bar for code quality.',
                'Could increase cross-team knowledge sharing through internal tech talks.'],
            ['EMP-0006', 'EMP-0004', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.0, 'submitted', 3, 4,
                'Reliable delivery and strong collaboration with design and QA.',
                'Deepen ownership of complex features and improve estimation accuracy.'],
            ['EMP-0007', 'EMP-0004', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 3.8, 'completed', 3, 4,
                'Solid engineering fundamentals and dependable execution.',
                'Develop more confidence in architectural discussions.'],
            ['EMP-0008', 'EMP-0004', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.2, 'completed', 4, 4,
                'Improved automated test coverage significantly and prevented several regressions.',
                'Continue building performance testing expertise.'],
            ['EMP-0009', 'EMP-0004', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.6, 'completed', 4, 4,
                'Outstanding reliability work and incident response. Reduced deployment failures by 40%.',
                'Document runbooks for critical infrastructure.'],
            ['EMP-0003', 'EMP-0001', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.1, 'completed', 3, 4,
                'Strong ownership of the recruitment pipeline and a great candidate experience.',
                'Build deeper analytics capability for hiring metrics.'],
            ['EMP-0012', 'EMP-0011', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 4.3, 'completed', 4, 4,
                'Payroll cycles delivered accurately and on time throughout the year.',
                'Develop more automation for reconciliation tasks.'],
            ['EMP-0016', 'EMP-0015', '2026 Annual Review', '2026-01-01', '2026-11-30', 'annual', 3.9, 'submitted', 3, 4,
                'Creative campaign execution and improved brand engagement.',
                'Tie campaigns more directly to pipeline and revenue metrics.'],
            ['EMP-0023', 'EMP-0022', '2026 Mid-Year Review', '2026-01-01', '2026-06-30', 'mid_year', 4.0, 'acknowledged', 2, 3,
                'Consistently positive customer feedback and fast resolution times.',
                'Expand product knowledge to handle deeper technical tickets.'],
        ];

        foreach ($reviews as [$code, $reviewerCode, $period, $start, $end, $type, $rating, $status, $completed, $total, $strengths, $improvements]) {
            $employee = $employees->get($code);
            $reviewer = $employees->get($reviewerCode);
            if (! $employee) {
                continue;
            }

            $review = PerformanceReview::updateOrCreate(
                ['review_no' => 'PR-2026-'.str_pad((string) $numbers, 4, '0', STR_PAD_LEFT)],
                [
                    'employee_id' => $employee->id,
                    'reviewer_id' => $reviewer?->id,
                    'period' => $period,
                    'period_start' => $start,
                    'period_end' => $end,
                    'review_type' => $type,
                    'overall_rating' => $rating,
                    'strengths' => $strengths,
                    'improvements' => $improvements,
                    'manager_feedback' => $strengths.' '.$improvements,
                    'employee_feedback' => $status === 'acknowledged' ? 'Thank you for the constructive feedback — I agree with the development areas.' : null,
                    'goals_completed' => $completed,
                    'goals_total' => $total,
                    'status' => $status,
                    'submitted_at' => in_array($status, ['submitted', 'completed', 'acknowledged'], true) ? '2026-12-02 16:00:00' : null,
                    'acknowledged_at' => $status === 'acknowledged' ? '2026-07-10 09:00:00' : null,
                ]
            );

            if ($code === 'EMP-0005') {
                $this->goals($employee->id, $review->id);
            }

            $numbers++;
        }

        $this->goals($employees->get('EMP-0006')?->id);
        $this->goals($employees->get('EMP-0007')?->id);
    }

    private function goals(?int $employeeId, ?int $reviewId = null): void
    {
        if (! $employeeId) {
            return;
        }

        $goals = [
            ['Ship the new attendance engine', 'Deliver the rewritten attendance calculation engine with full test coverage.', 'Release on schedule with < 1% defect rate', 'Q4 2026', 100, 'completed', '2026-11-30'],
            ['Improve API performance', 'Reduce p95 latency of the core employee API endpoints.', 'p95 under 200ms', 'Q4 2026', 80, 'in_progress', '2026-12-31'],
            ['Mentor two junior engineers', 'Run fortnightly mentoring sessions and review their growth plans.', 'Both mentees meet 80% of development goals', 'Q4 2026', 60, 'in_progress', '2026-12-31'],
        ];

        foreach ($goals as [$title, $description, $kpi, $target, $progress, $status, $due]) {
            PerformanceGoal::updateOrCreate(
                ['employee_id' => $employeeId, 'title' => $title],
                [
                    'performance_review_id' => $reviewId,
                    'description' => $description,
                    'kpi' => $kpi,
                    'target' => $target,
                    'weight' => 25,
                    'due_date' => $due,
                    'progress' => $progress,
                    'status' => $status,
                ]
            );
        }
    }
}
