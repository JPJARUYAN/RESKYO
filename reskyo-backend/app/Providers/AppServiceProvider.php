<?php

namespace App\Providers;

use App\Models\Dispatch;
use App\Models\EmergencyIncident;
use App\Models\Report;
use App\Policies\DispatchPolicy;
use App\Policies\IncidentPolicy;
use App\Policies\ReportPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        // Chapter II 2.9.2 - force HTTPS on all generated URLs in production.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // RBAC via policies (Laravel auto-discovery would require
        // "EmergencyIncidentPolicy", so register explicitly to keep names).
        Gate::policy(EmergencyIncident::class, IncidentPolicy::class);
        Gate::policy(Dispatch::class, DispatchPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
    }
}
