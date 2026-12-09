<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('role')->withCount('roles');

        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }
        if ($request->filled('role')) {
            $query->where('role_id', $request->integer('role'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        return view('users.index', [
            'users' => $query->latest()->paginate(15)->withQueryString(),
            'roles' => \App\Models\Role::orderBy('name')->get(),
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'never_logged_in' => User::whereNull('last_login_at')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role_id' => ['required', 'exists:roles,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create($data + ['is_active' => true]);
        $user->roles()->sync([$user->role_id]);

        AuditLog::record('user_created', 'users', 'Created user account '.$user->email, $user);

        return back()->with('success', 'User account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active')) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $data['is_active'] = $request->boolean('is_active');
        $user->update($data);

        if ($user->employee) {
            $user->employee->update(['email' => $data['email'], 'phone' => $data['phone']]);
        }

        if ($user->role_id) {
            $user->roles()->sync([$user->role_id]);
        }

        AuditLog::record('user_updated', 'users', 'Updated user account '.$user->email, $user);

        return back()->with('success', 'User account updated.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot change the status of your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        AuditLog::record('user_status_changed', 'users', ($user->is_active ? 'Activated' : 'Deactivated').' user '.$user->email, $user);

        return back()->with('success', $user->name.' has been '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);

        AuditLog::record('password_reset_by_admin', 'users', 'Password reset for '.$user->email, $user);

        return back()->with('success', 'Password reset for '.$user->name.'.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->employee) {
            return back()->with('error', 'This user is linked to an employee record. Archive the employee instead.');
        }

        $user->delete();

        return back()->with('success', 'User account deleted.');
    }
}
