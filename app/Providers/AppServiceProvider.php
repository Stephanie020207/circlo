<?php

namespace App\Providers;

use App\Models\Report;
use App\Support\Roles;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer('components.layouts.app', function (ViewInstance $view): void {
            if (Roles::isAdmin(auth()->user())) {
                $view->with(
                    'pendingReports',
                    Report::query()->where('status', 'Pending')->count(),
                );
            }
        });
    }
}
