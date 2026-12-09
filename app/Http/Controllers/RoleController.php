<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount('users')->with('permissions')->orderBy('name')->get();

        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('roles.index', [
            'roles' => $roles,
            'permissions' => $permissions,
            'roleUsers' => \App\Models\User::with('role')->get()->groupBy('role_id'),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        if ($role->slug === 'super_admin') {
            return back()->with('error', 'The Super Admin role always has full access and cannot be modified.');
        }

        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        AuditLog::record('role_updated', 'roles', 'Updated role '.$role->name.' with '.count($data['permissions'] ?? []).' permissions', $role);

        return back()->with('success', 'Role and permissions updated.');
    }
}
