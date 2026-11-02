<?php

namespace App\Providers;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ViewFacade::composer('components.site.header', function (View $view): void {
            $user = Auth::user();
            $enabled = $user && $user->hasVerifiedEmail()
                && $user->role instanceof UserRole
                && ($user->role !== UserRole::Lecturer || $user->approved_at !== null);

            $view->with('notificationEnabled', (bool) $enabled);
            $view->with('unreadNotificationCount', $enabled ? $user->unreadNotifications()->count() : 0);
            $view->with('recentNotifications', $enabled
                ? $user->notifications()->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get()
                : collect());
        });
    }
}
