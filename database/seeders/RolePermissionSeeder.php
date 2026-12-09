<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['dashboard.view', 'View dashboard', 'dashboard'],
            ['employees.view', 'View employees', 'employees'],
            ['employees.create', 'Create employees', 'employees'],
            ['employees.update', 'Update employees', 'employees'],
            ['employees.delete', 'Archive employees', 'employees'],
            ['employees.documents', 'Manage employee documents', 'employees'],
            ['departments.view', 'View departments', 'departments'],
            ['departments.create', 'Create departments', 'departments'],
            ['departments.update', 'Update departments', 'departments'],
            ['departments.delete', 'Delete departments', 'departments'],
            ['designations.view', 'View designations', 'designations'],
            ['designations.create', 'Create designations', 'designations'],
            ['designations.update', 'Update designations', 'designations'],
            ['designations.delete', 'Delete designations', 'designations'],
            ['attendance.view', 'View attendance', 'attendance'],
            ['attendance.manage', 'Manage attendance', 'attendance'],
            ['attendance.correct', 'Approve attendance corrections', 'attendance'],
            ['leave.view', 'View leave applications', 'leave'],
            ['leave.apply', 'Apply for leave', 'leave'],
            ['leave.approve', 'Approve leave requests', 'leave'],
            ['leave.manage', 'Manage leave policies and balances', 'leave'],
            ['payroll.view', 'View payroll', 'payroll'],
            ['payroll.manage', 'Process payroll', 'payroll'],
            ['payroll.approve', 'Approve and pay payroll', 'payroll'],
            ['recruitment.view', 'View recruitment', 'recruitment'],
            ['recruitment.manage', 'Manage recruitment', 'recruitment'],
            ['performance.view', 'View performance', 'performance'],
            ['performance.manage', 'Manage performance reviews', 'performance'],
            ['announcements.view', 'View announcements', 'announcements'],
            ['announcements.manage', 'Manage announcements', 'announcements'],
            ['requests.view', 'View HR requests', 'requests'],
            ['requests.manage', 'Manage HR requests', 'requests'],
            ['reports.view', 'View reports and analytics', 'reports'],
            ['users.view', 'View users', 'users'],
            ['users.manage', 'Manage users', 'users'],
            ['roles.manage', 'Manage roles and permissions', 'roles'],
            ['settings.manage', 'Manage system settings', 'settings'],
            ['audit.view', 'View audit logs', 'audit'],
        ];

        $permissions = [];
        foreach ($definitions as [$slug, $name, $module]) {
            $permissions[$slug] = Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module, 'description' => $name]
            );
        }

        $all = array_keys($permissions);

        $matrix = [
            'super_admin' => ['name' => 'Super Admin', 'description' => 'Full, unrestricted access to every module and system configuration.', 'permissions' => $all],
            'hr_manager' => [
                'name' => 'HR Manager',
                'description' => 'Owns HR operations: people, attendance, leave, payroll oversight, recruitment and reports.',
                'permissions' => array_values(array_diff($all, ['roles.manage'])),
            ],
            'hr_executive' => [
                'name' => 'HR Executive',
                'description' => 'Day-to-day HR operations across people, attendance, leave and recruitment.',
                'permissions' => [
                    'dashboard.view', 'employees.view', 'employees.create', 'employees.update', 'employees.documents',
                    'departments.view', 'designations.view', 'attendance.view', 'attendance.manage', 'attendance.correct',
                    'leave.view', 'leave.apply', 'leave.approve', 'leave.manage', 'recruitment.view', 'recruitment.manage',
                    'performance.view', 'performance.manage', 'announcements.view', 'announcements.manage',
                    'requests.view', 'requests.manage', 'reports.view', 'users.view',
                ],
            ],
            'department_manager' => [
                'name' => 'Department Manager',
                'description' => 'Leads a department: team attendance, leave approvals, performance and department reports.',
                'permissions' => [
                    'dashboard.view', 'employees.view', 'attendance.view', 'attendance.manage', 'leave.view',
                    'leave.apply', 'leave.approve', 'performance.view', 'performance.manage', 'announcements.view',
                    'requests.view', 'reports.view',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Processes payroll, salary structures, advances, loans and financial reports.',
                'permissions' => [
                    'dashboard.view', 'employees.view', 'attendance.view', 'payroll.view', 'payroll.manage',
                    'payroll.approve', 'reports.view', 'announcements.view', 'requests.view',
                ],
            ],
            'employee' => [
                'name' => 'Employee',
                'description' => 'Employee self-service: profile, attendance, leave, payslips and requests.',
                'permissions' => [
                    'dashboard.view', 'leave.view', 'leave.apply', 'announcements.view', 'requests.view',
                ],
            ],
        ];

        foreach ($matrix as $slug => $data) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'description' => $data['description'], 'is_system' => true]
            );

            $role->permissions()->sync(
                collect($data['permissions'])->map(fn ($p) => $permissions[$p]->id)->all()
            );
        }

        // Ensure every user's primary role is also present in the pivot table.
        User::with('role')->whereNotNull('role_id')->get()->each(function (User $user) {
            $user->roles()->syncWithoutDetaching([$user->role_id]);
        });
    }
}
