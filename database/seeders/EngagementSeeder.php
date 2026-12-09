<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\HrRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class EngagementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@atlashr.test')->first();
        $hrManager = User::where('email', 'hr.manager@atlashr.test')->first();
        $employeeUser = User::where('email', 'employee@atlashr.test')->first();
        $managerUser = User::where('email', 'manager@atlashr.test')->first();
        $accountant = User::where('email', 'accountant@atlashr.test')->first();

        $announcements = [
            [
                'title' => 'Annual performance review cycle is now open',
                'content' => 'The 2026 annual performance review cycle is officially open. Managers should complete reviews and submit them by December 20. Employees will then have one week to acknowledge their reviews. Please refer to the performance module for the full timeline and guidance.',
                'category' => 'policy', 'audience' => 'all', 'pinned' => true, 'published' => now()->subDays(2),
            ],
            [
                'title' => 'Holiday schedule for the upcoming season',
                'content' => 'Please note the office will be closed from December 25 through January 1 for the holiday season. For teams supporting critical customers, on-call schedules have been shared separately by department managers.',
                'category' => 'holiday', 'audience' => 'all', 'pinned' => true, 'published' => now()->subDays(5),
            ],
            [
                'title' => 'New payroll portal and digital payslips',
                'content' => 'Starting this month, all payslips are available digitally through the employee self-service portal. You can download your payslip as a PDF from the Payslips section of your workspace. Bank transfers will continue on the usual pay date.',
                'category' => 'general', 'audience' => 'all', 'pinned' => false, 'published' => now()->subDays(9),
            ],
            [
                'title' => 'Engineering all-hands moved to Thursday',
                'content' => 'This week’s engineering all-hands has moved to Thursday at 3:00 PM in the Main Auditorium. We will cover the platform roadmap and the Q1 hiring plan. Remote team members can join via the usual video link.',
                'category' => 'event', 'audience' => 'department', 'department_code' => 'ENG', 'pinned' => false, 'published' => now()->subDays(3),
            ],
            [
                'title' => 'Updated remote work policy',
                'content' => 'Our remote work policy has been refreshed. Employees may work remotely up to two days per week with manager approval, and fully remote arrangements remain available for approved roles. The full policy is available from HR on request.',
                'category' => 'policy', 'audience' => 'all', 'pinned' => false, 'published' => now()->subDays(14),
            ],
        ];

        foreach ($announcements as $data) {
            $deptCode = $data['department_code'] ?? null;
            unset($data['department_code']);
            $data['department_id'] = $deptCode ? \App\Models\Department::where('code', $deptCode)->value('id') : null;
            $data['is_pinned'] = $data['pinned'];
            unset($data['pinned']);
            $data['published_at'] = $data['published'];
            unset($data['published']);
            $data['created_by'] = $admin?->id ?? $hrManager?->id;

            Announcement::updateOrCreate(['title' => $data['title']], $data);
        }

        $employees = Employee::pluck('id', 'employee_code');
        $requests = [
            ['EMP-0005', 'Employment letter', 'Employment verification letter needed', 'I need an employment verification letter for a mortgage application. Could it include my job title, start date and annual salary?', 'normal', 'open'],
            ['EMP-0006', 'Equipment', 'Replacement laptop request', 'My laptop battery no longer holds a charge for more than an hour. Requesting a replacement device.', 'high', 'in_progress'],
            ['EMP-0007', 'Payroll', 'Payslip discrepancy for November', 'The overtime hours shown on my November payslip do not match my attendance record. Could you please review?', 'high', 'resolved'],
            ['EMP-0016', 'Training', 'Request for UX certification budget', 'I would like to enrol in an advanced UX certification programme. Requesting approval for the course fee.', 'low', 'open'],
            ['EMP-0023', 'Benefits', 'Health insurance dependent enrolment', 'I would like to add my spouse to the company health insurance plan. What documents are required?', 'normal', 'in_progress'],
        ];

        foreach ($requests as $i => [$code, $category, $subject, $description, $priority, $status]) {
            HrRequest::updateOrCreate(
                ['request_no' => 'REQ-2026-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'employee_id' => $employees[$code] ?? null,
                    'category' => $category,
                    'subject' => $subject,
                    'description' => $description,
                    'priority' => $priority,
                    'status' => $status,
                    'assigned_to' => $status === 'open' ? null : $hrManager?->id,
                    'response' => $status === 'resolved' ? 'We reviewed your attendance and corrected the overtime calculation. The adjustment will appear in the next payroll cycle.' : null,
                    'resolved_at' => $status === 'resolved' ? now()->subDays(2) : null,
                ]
            );
        }

        $notifications = [
            [$employeeUser, 'Payslip ready', 'Your November 2026 payslip is now available to download.', 'success', route('me.payslips'), 'file-invoice-dollar'],
            [$employeeUser, 'Leave request submitted', 'Your annual leave request LV-2026-0001 is awaiting manager approval.', 'info', route('me.leaves'), 'calendar-plus'],
            [$managerUser, 'Leave approval required', 'James Anderson has requested 4 day(s) of Annual Leave.', 'warning', route('leaves.index', ['status' => 'pending']), 'calendar-check'],
            [$hrManager, 'Payroll awaiting approval', 'The December 2026 payroll run is ready for approval.', 'warning', route('payroll.index'), 'money-check-dollar'],
            [$hrManager, 'New candidate applications', 'New applications have been received for the Senior Laravel Developer role.', 'info', route('recruitment.applications.index'), 'user-plus'],
            [$accountant, 'November payroll completed', 'The November 2026 payroll was paid successfully for all active employees.', 'success', route('payroll.index'), 'circle-check'],
            [$admin, 'System ready', 'Atlas HR is configured and ready. Review system settings to finish company setup.', 'info', route('settings.index'), 'gear'],
            [$employeeUser, 'Announcement: Holiday schedule', 'The office will be closed from December 25 through January 1.', 'info', route('announcements.index'), 'bullhorn'],
        ];

        foreach ($notifications as [$user, $title, $message, $type, $url, $icon]) {
            if (! $user) {
                continue;
            }
            AppNotification::create([
                'user_id' => $user->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'action_url' => $url,
                'icon' => $icon,
                'is_read' => false,
            ]);
        }

        if ($admin) {
            AuditLog::record('seed', 'system', 'Demo data seeded successfully');
            AuditLog::record('payroll_paid', 'payroll', 'November 2026 payroll marked as paid');
            AuditLog::record('settings_updated', 'settings', 'Company profile configured');
        }
    }
}
