<?php

namespace App\Providers;

use App\Models\AgeExceptionCode;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventPaymentWindow;
use App\Models\Exemption;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationPhoto;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Models\Sponsor;
use App\Models\User;
use App\Policies\AdminUserPolicy;
use App\Policies\OrganizationDataPolicy;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, fn () => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        foreach ([
            Event::class,
            EventPaymentWindow::class,
            Registration::class,
            RegistrationPhoto::class,
            Payment::class,
            Exemption::class,
            ShirtSize::class,
            ShirtOrder::class,
            Sponsor::class,
            AuditLog::class,
            AgeExceptionCode::class,
        ] as $model) {
            Gate::policy($model, OrganizationDataPolicy::class);
        }

        Gate::policy(User::class, AdminUserPolicy::class);
    }
}
