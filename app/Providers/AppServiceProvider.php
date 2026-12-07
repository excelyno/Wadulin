<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        // Tamu (diarahkan ke login) dan warga boleh melapor; staf tidak, sama dengan middleware role:masyarakat.
        Gate::define('create-complaint', fn (?User $user): bool => $user === null || $user->role === UserRole::Masyarakat);
    }
}
