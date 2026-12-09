<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Human Resources', 'code' => 'HR', 'description' => 'People operations, talent acquisition, culture and employee experience.'],
            ['name' => 'Engineering', 'code' => 'ENG', 'description' => 'Product engineering, platform reliability and quality assurance.'],
            ['name' => 'Finance', 'code' => 'FIN', 'description' => 'Accounting, payroll operations, budgeting and financial control.'],
            ['name' => 'Sales & Marketing', 'code' => 'SAL', 'description' => 'Revenue growth, brand, demand generation and customer acquisition.'],
            ['name' => 'Operations', 'code' => 'OPS', 'description' => 'Facilities, workplace operations and business continuity.'],
            ['name' => 'Customer Success', 'code' => 'CS', 'description' => 'Customer onboarding, support and long-term account success.'],
        ];

        $deptModels = [];
        foreach ($departments as $dept) {
            $deptModels[$dept['code']] = Department::updateOrCreate(['code' => $dept['code']], $dept + ['is_active' => true]);
        }

        $titles = [
            'HR' => ['HR Director' => 'Executive', 'HR Manager' => 'Management', 'HR Executive' => 'Mid', 'Recruiter' => 'Mid'],
            'ENG' => ['Engineering Manager' => 'Management', 'Senior Software Engineer' => 'Senior', 'Software Engineer' => 'Mid', 'QA Engineer' => 'Mid', 'DevOps Engineer' => 'Senior', 'Junior Software Engineer' => 'Junior'],
            'FIN' => ['Finance Manager' => 'Management', 'Accountant' => 'Mid', 'Payroll Officer' => 'Mid', 'Accounts Assistant' => 'Junior'],
            'SAL' => ['Sales Manager' => 'Management', 'Marketing Specialist' => 'Mid', 'Sales Executive' => 'Junior'],
            'OPS' => ['Operations Manager' => 'Management', 'Operations Coordinator' => 'Mid', 'Facilities Officer' => 'Junior'],
            'CS' => ['Customer Success Manager' => 'Management', 'Support Specialist' => 'Junior'],
        ];

        $designationModels = [];
        foreach ($titles as $code => $items) {
            foreach ($items as $title => $level) {
                $designationModels[$code.'|'.$title] = Designation::updateOrCreate(
                    ['title' => $title, 'department_id' => $deptModels[$code]->id],
                    ['level' => $level, 'description' => $title.' in the '.$deptModels[$code]->name.' team.', 'is_active' => true]
                );
            }
        }

        $people = [
            ['Sarah', 'Mitchell', 'HR', 'HR Director', 'female', '2019-03-04', 8500, 'active', 'admin@atlashr.test', 'super_admin', true],
            ['David', 'Chen', 'HR', 'HR Manager', 'male', '2020-06-15', 7200, 'active', 'hr.manager@atlashr.test', 'hr_manager', false],
            ['Priya', 'Sharma', 'HR', 'HR Executive', 'female', '2021-09-01', 4200, 'active', 'hr.executive@atlashr.test', 'hr_executive', false],
            ['Michael', 'Rodriguez', 'ENG', 'Engineering Manager', 'male', '2018-11-12', 9800, 'active', 'manager@atlashr.test', 'department_manager', true],
            ['James', 'Anderson', 'ENG', 'Senior Software Engineer', 'male', '2021-02-08', 6500, 'active', 'employee@atlashr.test', 'employee', false],
            ['Emily', 'Carter', 'ENG', 'Software Engineer', 'female', '2022-07-18', 4800, 'active', null, 'employee', false],
            ['Daniel', 'Okafor', 'ENG', 'Software Engineer', 'male', '2023-01-23', 4600, 'active', null, 'employee', false],
            ['Sofia', 'Rossi', 'ENG', 'QA Engineer', 'female', '2022-03-14', 4300, 'active', null, 'employee', false],
            ['Arjun', 'Mehta', 'ENG', 'DevOps Engineer', 'male', '2021-10-05', 5600, 'active', null, 'employee', false],
            ['Henry', 'Adams', 'ENG', 'Junior Software Engineer', 'male', '2024-07-01', 3200, 'active', null, 'employee', false],
            ['Olivia', 'Bennett', 'FIN', 'Finance Manager', 'female', '2019-05-20', 7800, 'active', null, 'employee', true],
            ['Emma', 'Wilson', 'FIN', 'Accountant', 'female', '2021-08-16', 5200, 'active', 'accountant@atlashr.test', 'accountant', false],
            ['Noah', 'Kim', 'FIN', 'Payroll Officer', 'male', '2022-12-01', 4400, 'active', null, 'employee', false],
            ['Grace', 'Evans', 'FIN', 'Accounts Assistant', 'female', '2023-09-25', 3300, 'resigned', null, 'employee', false],
            ['Liam', "O'Connor", 'SAL', 'Sales Manager', 'male', '2020-02-17', 6900, 'active', null, 'employee', true],
            ['Ava', 'Thompson', 'SAL', 'Marketing Specialist', 'female', '2022-05-09', 4300, 'active', null, 'employee', false],
            ['Lucas', 'Silva', 'SAL', 'Sales Executive', 'male', '2023-04-03', 3800, 'active', null, 'employee', false],
            ['Mia', 'Nguyen', 'SAL', 'Sales Executive', 'female', '2024-01-15', 3700, 'active', null, 'employee', false],
            ['Ethan', 'Brooks', 'OPS', 'Operations Manager', 'male', '2019-09-30', 7000, 'active', null, 'employee', true],
            ['Isabella', 'Garcia', 'OPS', 'Operations Coordinator', 'female', '2022-08-22', 4000, 'active', null, 'employee', false],
            ['Mason', 'Reed', 'OPS', 'Facilities Officer', 'male', '2023-06-12', 3400, 'active', null, 'employee', false],
            ['Charlotte', 'Dubois', 'CS', 'Customer Success Manager', 'female', '2021-04-26', 6200, 'active', null, 'employee', true],
            ['Benjamin', 'Park', 'CS', 'Support Specialist', 'male', '2023-02-13', 3600, 'active', null, 'employee', false],
            ['Amelia', 'Clark', 'CS', 'Support Specialist', 'female', '2024-03-11', 3500, 'active', null, 'employee', false],
            ['Tom', 'Baker', 'SAL', 'Sales Executive', 'male', '2023-07-10', 3700, 'terminated', null, 'employee', false],
        ];

        $roles = Role::pluck('id', 'slug');

        $created = [];
        foreach ($people as $index => $person) {
            [$first, $last, $deptCode, $title, $gender, $joined, $basic, $status, $demoEmail, $roleSlug, $isHead] = $person;

            $email = $demoEmail ?: strtolower($first.'.'.$last).'@atlashr.test';
            $email = str_replace("'", '', $email);
            $employeeCode = 'EMP-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $first.' '.$last,
                    'password' => Hash::make('Password@123'),
                    'role_id' => $roles[$roleSlug] ?? $roles['employee'],
                    'phone' => '+1 (555) '.str_pad((string) (100 + $index), 3, '0', STR_PAD_LEFT).'-'.str_pad((string) (1000 + $index * 7), 4, '0', STR_PAD_LEFT),
                    'is_active' => $status === 'active',
                    'email_verified_at' => now(),
                ]
            );
            $user->roles()->sync([$user->role_id]);

            $employee = Employee::updateOrCreate(
                ['employee_code' => $employeeCode],
                [
                    'user_id' => $user->id,
                    'first_name' => $first,
                    'last_name' => $last,
                    'email' => $email,
                    'personal_email' => strtolower($first.'.'.$last).'@example.test',
                    'phone' => $user->phone,
                    'alternate_phone' => null,
                    'gender' => $gender,
                    'date_of_birth' => now()->setDate(1986 + ($index % 12), (($index * 5) % 12) + 1, (($index * 7) % 27) + 1)->toDateString(),
                    'marital_status' => $index % 3 === 0 ? 'married' : 'single',
                    'blood_group' => ['O+', 'A+', 'B+', 'AB+', 'O-'][$index % 5],
                    'nationality' => 'American',
                    'address' => (100 + $index * 7).' Market Street, Apt '.(2 + $index % 12),
                    'city' => ['San Francisco', 'Oakland', 'San Jose', 'Berkeley'][$index % 4],
                    'state' => 'California',
                    'country' => 'United States',
                    'postal_code' => '941'.str_pad((string) (10 + $index), 2, '0', STR_PAD_LEFT),
                    'emergency_contact_name' => ['Jordan', 'Taylor', 'Morgan', 'Casey'][$index % 4].' '.$last,
                    'emergency_contact_phone' => '+1 (555) '.str_pad((string) (600 + $index), 3, '0', STR_PAD_LEFT).'-'.str_pad((string) (2200 + $index * 3), 4, '0', STR_PAD_LEFT),
                    'emergency_contact_relation' => ['Spouse', 'Parent', 'Sibling', 'Friend'][$index % 4],
                    'department_id' => $deptModels[$deptCode]->id,
                    'designation_id' => $designationModels[$deptCode.'|'.$title]->id,
                    'joining_date' => $joined,
                    'employment_type' => 'full_time',
                    'status' => $status,
                    'probation_end_date' => \Carbon\Carbon::parse($joined)->addMonths(3)->toDateString(),
                    'confirmation_date' => \Carbon\Carbon::parse($joined)->addMonths(3)->toDateString(),
                    'exit_date' => $status === 'active' ? null : ($status === 'resigned' ? '2026-06-30' : '2026-08-31'),
                    'work_location' => $index % 5 === 0 ? 'Remote' : 'San Francisco HQ',
                    'bank_name' => ['Chase Bank', 'Bank of America', 'Wells Fargo', 'Citibank'][$index % 4],
                    'bank_account_number' => '****'.str_pad((string) (1000 + $index * 13), 4, '0', STR_PAD_LEFT),
                    'bank_branch' => 'Main Branch',
                    'tax_id' => 'SSN-'.str_pad((string) (300 + $index), 3, '0', STR_PAD_LEFT).'-'.str_pad((string) (40 + $index), 2, '0', STR_PAD_LEFT).'-'.str_pad((string) (6000 + $index * 11), 4, '0', STR_PAD_LEFT),
                    'social_security_no' => null,
                    'notes' => null,
                ]
            );

            // Add a little education and experience history for richer profiles.
            if ($employee->wasRecentlyCreated) {
                $employee->education()->create([
                    'degree' => ['B.Sc. Computer Science', 'B.A. Business Administration', 'B.Sc. Finance', 'B.A. Communications'][$index % 4],
                    'institution' => ['Stanford University', 'UC Berkeley', 'San Jose State University', 'University of Southern California'][$index % 4],
                    'field_of_study' => ['Computer Science', 'Business', 'Finance', 'Marketing'][$index % 4],
                    'start_year' => 2007 + ($index % 5),
                    'end_year' => 2011 + ($index % 5),
                    'grade' => ['3.8 GPA', '3.6 GPA', 'First Class', '3.9 GPA'][$index % 4],
                ]);

                $employee->experiences()->create([
                    'company' => ['Brightline Labs', 'Northwind Corp', 'Vertex Digital', 'Summit Group'][$index % 4],
                    'designation' => ['Associate', 'Specialist', 'Analyst', 'Coordinator'][$index % 4],
                    'start_date' => \Carbon\Carbon::parse($joined)->subYears(3)->toDateString(),
                    'end_date' => \Carbon\Carbon::parse($joined)->subDays(10)->toDateString(),
                    'description' => 'Previous role before joining Atlas HR.',
                ]);
            }

            $created[$index] = ['employee' => $employee, 'head' => $isHead];
        }

        // Set department heads.
        foreach ($created as $entry) {
            if ($entry['head']) {
                $entry['employee']->department->update(['head_id' => $entry['employee']->id]);
            }
        }

        // Reporting lines: everyone reports to their department head.
        foreach ($created as $index => $entry) {
            if ($entry['head']) {
                continue;
            }
            $deptId = $entry['employee']->department_id;
            $head = collect($created)->first(fn ($e) => $e['head'] && $e['employee']->department_id === $deptId);
            if ($head) {
                $entry['employee']->update(['manager_id' => $head['employee']->id]);
            }
        }
    }
}
