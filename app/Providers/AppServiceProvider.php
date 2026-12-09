<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\LeaveApplication;
use App\Support\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            $view->with('companyName', Settings::companyName());
            $view->with('companyLogo', Settings::get('company.logo'));
        });

        View::composer(['layouts.app', 'partials.topbar', 'partials.sidebar'], function ($view) {
            $user = Auth::user();

            if (! $user) {
                return;
            }

            $pendingLeaves = 0;
            if ($user->hasPermission('leave.approve') || $user->hasPermission('leave.manage')) {
                $pendingLeaves = LeaveApplication::pending()->count();
            }

            $view->with([
                'navUser' => $user,
                'unreadNotificationCount' => $user->unreadNotificationsCount(),
                'headerNotifications' => $user->appNotifications()->limit(6)->get(),
                'pendingLeaveCount' => $pendingLeaves,
                'latestAnnouncement' => Announcement::published()->latest('published_at')->first(),
            ]);
        });
    }
}
