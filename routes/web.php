<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HrRequestController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobCategoryController;
use App\Http\Controllers\JobPostingController;
use App\Http\Controllers\LeaveBalanceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PerformanceGoalController;
use App\Http\Controllers\PerformanceReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicCareerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalaryStructureController;
use App\Http\Controllers\SelfServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdvanceLoanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

// Public careers portal
Route::get('/careers', [PublicCareerController::class, 'index'])->name('careers.index');
Route::get('/careers/{jobPosting:slug}', [PublicCareerController::class, 'show'])->name('careers.show');
Route::post('/careers/{jobPosting:slug}/apply', [PublicCareerController::class, 'apply'])
    ->middleware('throttle:10,1')->name('careers.apply');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Account settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');

    // Employee self-service portal
    Route::get('/me', [SelfServiceController::class, 'dashboard'])->name('me.dashboard');
    Route::get('/me/profile', [SelfServiceController::class, 'profile'])->name('me.profile');
    Route::get('/me/attendance', [SelfServiceController::class, 'attendance'])->name('me.attendance');
    Route::get('/me/leaves', [SelfServiceController::class, 'leaves'])->name('me.leaves');
    Route::get('/me/payslips', [SelfServiceController::class, 'payslips'])->name('me.payslips');
    Route::get('/me/payslips/{payroll}/download', [SelfServiceController::class, 'downloadPayslip'])->name('me.payslips.download');
    Route::get('/me/requests', [SelfServiceController::class, 'requests'])->name('me.requests');
    Route::post('/me/requests', [SelfServiceController::class, 'storeRequest'])->name('me.requests.store');
    Route::post('/me/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/me/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
    Route::post('/me/attendance/correction', [AttendanceController::class, 'requestCorrection'])->name('attendance.correction.store');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Announcements
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::middleware('permission:announcements.manage')->group(function () {
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // People
    Route::middleware('permission:employees.view')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    });
    Route::middleware('permission:employees.create')->group(function () {
        Route::get('/employees/create/new', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    });
    Route::middleware('permission:employees.update')->group(function () {
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employees/{employee}/archive', [EmployeeController::class, 'archive'])->name('employees.archive');
        Route::post('/employees/{employee}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
        Route::post('/employees/{employee}/education', [EmployeeController::class, 'storeEducation'])->name('employees.education.store');
        Route::delete('/employees/{employee}/education/{education}', [EmployeeController::class, 'destroyEducation'])->name('employees.education.destroy');
        Route::post('/employees/{employee}/experiences', [EmployeeController::class, 'storeExperience'])->name('employees.experience.store');
        Route::delete('/employees/{employee}/experiences/{experience}', [EmployeeController::class, 'destroyExperience'])->name('employees.experience.destroy');
    });
    Route::middleware('permission:employees.documents')->group(function () {
        Route::post('/employees/{employee}/documents', [EmployeeController::class, 'storeDocument'])->name('employees.documents.store');
        Route::get('/employees/{employee}/documents/{document}/download', [EmployeeController::class, 'downloadDocument'])->name('employees.documents.download');
        Route::delete('/employees/{employee}/documents/{document}', [EmployeeController::class, 'destroyDocument'])->name('employees.documents.destroy');
    });

    Route::middleware('permission:departments.view')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    });
    Route::middleware('permission:departments.create')->group(function () {
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    });
    Route::middleware('permission:departments.update')->group(function () {
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    });
    Route::middleware('permission:departments.delete')->group(function () {
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });

    Route::middleware('permission:designations.view')->group(function () {
        Route::get('/designations', [DesignationController::class, 'index'])->name('designations.index');
    });
    Route::middleware('permission:designations.create')->group(function () {
        Route::post('/designations', [DesignationController::class, 'store'])->name('designations.store');
    });
    Route::middleware('permission:designations.update')->group(function () {
        Route::put('/designations/{designation}', [DesignationController::class, 'update'])->name('designations.update');
    });
    Route::middleware('permission:designations.delete')->group(function () {
        Route::delete('/designations/{designation}', [DesignationController::class, 'destroy'])->name('designations.destroy');
    });

    // Attendance
    Route::middleware('permission:attendance.view')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
    });
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/attendance/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
        Route::post('/attendance/mark', [AttendanceController::class, 'storeBulk'])->name('attendance.mark.store');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
    });
    Route::middleware('permission:attendance.correct')->group(function () {
        Route::post('/attendance/corrections/{correction}/approve', [AttendanceController::class, 'approveCorrection'])->name('attendance.corrections.approve');
        Route::post('/attendance/corrections/{correction}/reject', [AttendanceController::class, 'rejectCorrection'])->name('attendance.corrections.reject');
    });

    // Leave
    Route::middleware('permission:leave.view')->group(function () {
        Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::get('/leaves/calendar', [LeaveController::class, 'calendar'])->name('leaves.calendar');
        Route::get('/leaves/{leave}', [LeaveController::class, 'show'])->name('leaves.show');
    });
    Route::middleware('permission:leave.apply')->group(function () {
        Route::get('/leaves/apply/new', [LeaveController::class, 'create'])->name('leaves.create');
        Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
        Route::post('/leaves/{leave}/cancel', [LeaveController::class, 'cancel'])->name('leaves.cancel');
    });
    Route::middleware('permission:leave.approve')->group(function () {
        Route::post('/leaves/{leave}/manager-approve', [LeaveController::class, 'managerApprove'])->name('leaves.manager-approve');
        Route::post('/leaves/{leave}/hr-approve', [LeaveController::class, 'hrApprove'])->name('leaves.hr-approve');
        Route::post('/leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('leaves.reject');
    });
    Route::middleware('permission:leave.manage')->group(function () {
        Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leaves.types.index');
        Route::post('/leave-types', [LeaveTypeController::class, 'store'])->name('leaves.types.store');
        Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leaves.types.update');
        Route::delete('/leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('leaves.types.destroy');
        Route::get('/leave-balances', [LeaveBalanceController::class, 'index'])->name('leaves.balances');
        Route::put('/leave-balances/{balance}', [LeaveBalanceController::class, 'update'])->name('leaves.balances.update');
    });

    // Payroll
    Route::middleware('permission:payroll.view')->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::get('/payroll/{payroll}/payslip', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::get('/salaries', [SalaryStructureController::class, 'index'])->name('salaries.index');
    });
    Route::middleware('permission:payroll.manage')->group(function () {
        Route::get('/payroll/run/create', [PayrollController::class, 'create'])->name('payroll.create');
        Route::post('/payroll/run', [PayrollController::class, 'store'])->name('payroll.store');
        Route::post('/payroll/{payroll}/submit', [PayrollController::class, 'submit'])->name('payroll.submit');
        Route::delete('/payroll/{payroll}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
        Route::post('/salaries', [SalaryStructureController::class, 'store'])->name('salaries.store');
        Route::put('/salaries/{employee}', [SalaryStructureController::class, 'update'])->name('salaries.update');
        Route::get('/loans', [AdvanceLoanController::class, 'index'])->name('loans.index');
        Route::post('/loans/advances', [AdvanceLoanController::class, 'storeAdvance'])->name('loans.advances.store');
        Route::post('/loans/advances/{advance}/approve', [AdvanceLoanController::class, 'approveAdvance'])->name('loans.advances.approve');
        Route::post('/loans/advances/{advance}/reject', [AdvanceLoanController::class, 'rejectAdvance'])->name('loans.advances.reject');
        Route::post('/loans/loans', [AdvanceLoanController::class, 'storeLoan'])->name('loans.loans.store');
        Route::post('/loans/loans/{loan}/approve', [AdvanceLoanController::class, 'approveLoan'])->name('loans.loans.approve');
        Route::post('/loans/loans/{loan}/reject', [AdvanceLoanController::class, 'rejectLoan'])->name('loans.loans.reject');
    });
    Route::middleware('permission:payroll.approve')->group(function () {
        Route::post('/payroll/{payroll}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payroll}/pay', [PayrollController::class, 'pay'])->name('payroll.pay');
    });

    // Recruitment
    Route::middleware('permission:recruitment.view')->group(function () {
        Route::get('/recruitment/jobs', [JobPostingController::class, 'index'])->name('recruitment.jobs.index');
        Route::get('/recruitment/jobs/{jobPosting}', [JobPostingController::class, 'show'])->name('recruitment.jobs.show');
        Route::get('/recruitment/candidates', [CandidateController::class, 'index'])->name('recruitment.candidates.index');
        Route::get('/recruitment/candidates/{candidate}', [CandidateController::class, 'show'])->name('recruitment.candidates.show');
        Route::get('/recruitment/applications', [JobApplicationController::class, 'index'])->name('recruitment.applications.index');
        Route::get('/recruitment/applications/{application}', [JobApplicationController::class, 'show'])->name('recruitment.applications.show');
        Route::get('/recruitment/interviews', [InterviewController::class, 'index'])->name('recruitment.interviews.index');
    });
    Route::middleware('permission:recruitment.manage')->group(function () {
        Route::post('/recruitment/jobs', [JobPostingController::class, 'store'])->name('recruitment.jobs.store');
        Route::put('/recruitment/jobs/{jobPosting}', [JobPostingController::class, 'update'])->name('recruitment.jobs.update');
        Route::delete('/recruitment/jobs/{jobPosting}', [JobPostingController::class, 'destroy'])->name('recruitment.jobs.destroy');
        Route::post('/recruitment/categories', [JobCategoryController::class, 'store'])->name('recruitment.categories.store');
        Route::delete('/recruitment/categories/{jobCategory}', [JobCategoryController::class, 'destroy'])->name('recruitment.categories.destroy');
        Route::post('/recruitment/candidates', [CandidateController::class, 'store'])->name('recruitment.candidates.store');
        Route::put('/recruitment/candidates/{candidate}', [CandidateController::class, 'update'])->name('recruitment.candidates.update');
        Route::delete('/recruitment/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('recruitment.candidates.destroy');
        Route::patch('/recruitment/applications/{application}/status', [JobApplicationController::class, 'updateStatus'])->name('recruitment.applications.status');
        Route::post('/recruitment/interviews', [InterviewController::class, 'store'])->name('recruitment.interviews.store');
        Route::put('/recruitment/interviews/{interview}', [InterviewController::class, 'update'])->name('recruitment.interviews.update');
        Route::post('/recruitment/interviews/{interview}/feedback', [InterviewController::class, 'feedback'])->name('recruitment.interviews.feedback');
        Route::delete('/recruitment/interviews/{interview}', [InterviewController::class, 'destroy'])->name('recruitment.interviews.destroy');
    });

    // Performance
    Route::middleware('permission:performance.view')->group(function () {
        Route::get('/performance/reviews', [PerformanceReviewController::class, 'index'])->name('performance.reviews.index');
        Route::get('/performance/reviews/{review}', [PerformanceReviewController::class, 'show'])->name('performance.reviews.show');
        Route::get('/performance/goals', [PerformanceGoalController::class, 'index'])->name('performance.goals.index');
    });
    Route::middleware('permission:performance.manage')->group(function () {
        Route::post('/performance/reviews', [PerformanceReviewController::class, 'store'])->name('performance.reviews.store');
        Route::put('/performance/reviews/{review}', [PerformanceReviewController::class, 'update'])->name('performance.reviews.update');
        Route::post('/performance/reviews/{review}/submit', [PerformanceReviewController::class, 'submit'])->name('performance.reviews.submit');
        Route::delete('/performance/reviews/{review}', [PerformanceReviewController::class, 'destroy'])->name('performance.reviews.destroy');
        Route::post('/performance/goals', [PerformanceGoalController::class, 'store'])->name('performance.goals.store');
        Route::put('/performance/goals/{goal}', [PerformanceGoalController::class, 'update'])->name('performance.goals.update');
        Route::delete('/performance/goals/{goal}', [PerformanceGoalController::class, 'destroy'])->name('performance.goals.destroy');
    });
    Route::post('/performance/reviews/{review}/acknowledge', [PerformanceReviewController::class, 'acknowledge'])->name('performance.reviews.acknowledge');

    // HR requests
    Route::middleware('permission:requests.manage')->group(function () {
        Route::get('/hr-requests', [HrRequestController::class, 'index'])->name('hr-requests.index');
        Route::get('/hr-requests/{hrRequest}', [HrRequestController::class, 'show'])->name('hr-requests.show');
        Route::put('/hr-requests/{hrRequest}', [HrRequestController::class, 'update'])->name('hr-requests.update');
    });

    // Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/employees', [ReportController::class, 'employees'])->name('reports.employees');
        Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('/reports/leave', [ReportController::class, 'leave'])->name('reports.leave');
        Route::get('/reports/payroll', [ReportController::class, 'payroll'])->name('reports.payroll');
        Route::get('/reports/recruitment', [ReportController::class, 'recruitment'])->name('reports.recruitment');
        Route::get('/reports/performance', [ReportController::class, 'performance'])->name('reports.performance');
        Route::get('/reports/{type}/export/{format}', [ReportController::class, 'export'])
            ->whereIn('type', ['employees', 'attendance', 'leave', 'payroll'])
            ->whereIn('format', ['pdf', 'xlsx'])->name('reports.export');
    });

    // Administration
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/admin/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/admin/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('/admin/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/admin/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::put('/admin/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/admin/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/admin/settings', [SettingController::class, 'update'])->name('settings.update');
    });
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
