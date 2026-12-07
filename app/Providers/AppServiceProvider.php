<?php

namespace App\Providers;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Carbon::setLocale(config('app.locale', 'id'));

        // Tamu (diarahkan ke login) dan warga boleh melapor; staf tidak, sama dengan middleware role:masyarakat.
        Gate::define('create-complaint', fn (?User $user): bool => $user === null || $user->role === UserRole::Masyarakat);

        // Angka di menu panel: aduan terbuka yang boleh dilihat pengguna, dan eskalasinya.
        View::composer('layouts.admin', function (ViewInstance $view): void {
            $openComplaints = Complaint::query()->visibleTo(auth()->user())->whereIn('status', ComplaintStatus::open());
            $view->with('navCounts', [
                'pengaduan' => (clone $openComplaints)->count(),
                'eskalasi' => $openComplaints->whereNotNull('escalated_at')->count(),
            ]);
        });

        View::composer('layouts.petugas', function (ViewInstance $view): void {
            $view->with('navCounts', ['tugas' => Complaint::taskCountsFor(auth()->user())['dikerjakan']]);
        });
    }
}
