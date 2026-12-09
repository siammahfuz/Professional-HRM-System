<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $groups = SystemSetting::orderBy('group')->orderBy('id')->get()->groupBy('group');

        return view('settings.index', [
            'groups' => $groups,
            'groupLabels' => [
                'company' => 'Company Profile',
                'general' => 'General',
                'attendance' => 'Attendance',
                'leave' => 'Leave',
                'payroll' => 'Payroll',
                'mail' => 'Email / SMTP',
                'notifications' => 'Notifications',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = SystemSetting::all();
        $changes = 0;

        foreach ($settings as $setting) {
            if ($setting->type === 'file') {
                if ($request->hasFile($setting->key)) {
                    $request->validate([$setting->key => ['image', 'max:2048']]);
                    if ($setting->value) {
                        Storage::disk('public')->delete($setting->value);
                    }
                    $path = $request->file($setting->key)->store('branding', 'public');
                    $setting->update(['value' => $path]);
                    $changes++;
                }
                continue;
            }

            if (! $request->has($setting->key)) {
                continue;
            }

            $value = $request->input($setting->key);

            if ($setting->type === 'boolean') {
                $value = $request->boolean($setting->key) ? '1' : '0';
            }

            if ($setting->key === 'mail.password' && filled($value)) {
                $value = encrypt($value);
            } elseif ($setting->key === 'mail.password' && blank($value)) {
                continue;
            }

            if ((string) $setting->value !== (string) $value) {
                $setting->update(['value' => $value]);
                $changes++;
            }
        }

        Settings::flush();
        AuditLog::record('settings_updated', 'settings', "Updated {$changes} system setting(s)");

        return back()->with('success', 'System settings saved.');
    }
}
