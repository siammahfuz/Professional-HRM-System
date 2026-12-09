<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['company.name', 'Atlas HR', 'company', 'text', 'Company name', 'Displayed across the application and on payslips.'],
            ['company.email', 'hello@atlashr.test', 'company', 'text', 'Company email', 'Primary contact email.'],
            ['company.phone', '+1 (555) 010-2400', 'company', 'text', 'Company phone', 'Primary contact phone number.'],
            ['company.website', 'https://www.atlashr.test', 'company', 'text', 'Website', 'Company website URL.'],
            ['company.address', '400 Meridian Avenue, Suite 820, San Francisco, CA 94107', 'company', 'textarea', 'Company address', 'Used on payslips and official documents.'],
            ['company.tax_id', 'US-84-3920117', 'company', 'text', 'Company tax ID', 'Tax registration number shown on payslips.'],
            ['company.logo', null, 'company', 'file', 'Company logo', 'Upload a square PNG or SVG logo.'],

            ['general.timezone', 'UTC', 'general', 'select', 'Timezone', 'Timezone used for dates and attendance.'],
            ['general.date_format', 'd M Y', 'general', 'select', 'Date format', 'Preferred display format for dates.'],
            ['general.locale', 'en', 'general', 'select', 'Language', 'Interface language.'],
            ['general.employee_code_prefix', 'EMP', 'general', 'text', 'Employee ID prefix', 'Prefix for automatically generated employee IDs.'],

            ['attendance.office_start', '09:00', 'attendance', 'time', 'Office start time', 'Used to calculate late arrivals.'],
            ['attendance.office_end', '18:00', 'attendance', 'time', 'Office end time', 'Used to calculate early departures and overtime.'],
            ['attendance.working_days', '1,2,3,4,5', 'attendance', 'text', 'Working days', 'Comma-separated ISO weekdays (1 = Monday, 7 = Sunday).'],
            ['attendance.late_grace_minutes', '10', 'attendance', 'number', 'Late grace period (minutes)', 'Arrivals within this window are not counted late.'],
            ['attendance.half_day_minutes', '240', 'attendance', 'number', 'Half-day threshold (minutes)', 'Worked minutes below this value are treated as a half day.'],
            ['attendance.overtime_enabled', '1', 'attendance', 'boolean', 'Enable overtime', 'Count approved hours beyond office hours as overtime.'],

            ['leave.allow_half_day', '1', 'leave', 'boolean', 'Allow half-day leave', 'Allow employees to request a half day.'],
            ['leave.max_consecutive_days', '30', 'leave', 'number', 'Maximum consecutive leave days', 'Upper limit for a single leave request.'],
            ['leave.carry_forward_enabled', '1', 'leave', 'boolean', 'Enable carry-forward', 'Allow unused leave to roll into the next year where the leave type permits.'],

            ['payroll.currency', 'USD', 'payroll', 'select', 'Currency', 'Currency used for salaries and payslips.'],
            ['payroll.tax_percent', '10', 'payroll', 'number', 'Default tax rate (%)', 'Fallback tax rate when no fixed tax is set on a salary structure.'],
            ['payroll.pay_day', '28', 'payroll', 'number', 'Pay day', 'Day of the month payroll is normally disbursed.'],
            ['payroll.attendance_deduction_enabled', '1', 'payroll', 'boolean', 'Attendance-based deductions', 'Deduct one day of pay per recorded absence.'],
            ['payroll.overtime_enabled', '1', 'payroll', 'boolean', 'Pay overtime', 'Include overtime amounts in payroll.'],

            ['mail.host', null, 'mail', 'text', 'SMTP host', 'e.g. smtp.gmail.com. Leave blank to use the .env configuration.'],
            ['mail.port', '587', 'mail', 'number', 'SMTP port', 'Usually 587 (TLS) or 465 (SSL).'],
            ['mail.username', null, 'mail', 'text', 'SMTP username', 'SMTP authentication username.'],
            ['mail.password', null, 'mail', 'password', 'SMTP password', 'Stored encrypted in the database.'],
            ['mail.encryption', 'tls', 'mail', 'select', 'Encryption', 'tls, ssl or none.'],
            ['mail.from_address', 'no-reply@atlashr.test', 'mail', 'text', 'From address', 'Sender address for system emails.'],
            ['mail.from_name', 'Atlas HR', 'mail', 'text', 'From name', 'Sender name for system emails.'],

            ['notifications.email_enabled', '0', 'notifications', 'boolean', 'Email notifications', 'Send email notifications in addition to in-app alerts.'],
            ['notifications.leave_alerts', '1', 'notifications', 'boolean', 'Leave alerts', 'Notify managers and HR about leave requests.'],
            ['notifications.payroll_alerts', '1', 'notifications', 'boolean', 'Payroll alerts', 'Notify employees when payslips are ready.'],
            ['notifications.recruitment_alerts', '1', 'notifications', 'boolean', 'Recruitment alerts', 'Notify HR about new candidate applications.'],
        ];

        foreach ($settings as [$key, $value, $group, $type, $label, $description]) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                compact('value', 'group', 'type', 'label', 'description')
            );
        }
    }
}
