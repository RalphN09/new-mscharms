<?php

namespace App\Providers;

use App\Models\User;
use App\Session\SessionManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('session', fn ($app): SessionManager => new SessionManager($app));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        /*
         * The single check behind every /admin route, admin form request and admin action.
         * The nullable user lets guests reach the callback, so they get 403 rather than a login redirect.
         */
        Gate::define('admin', fn (?User $user): bool => $user?->isAdmin() ?? false);

        /*
         * Making, editing and removing admins (/admin/team): the main admin only.
         */
        Gate::define('manage-admins', fn (?User $user): bool => $user?->isOwner() ?? false);
    }
}
