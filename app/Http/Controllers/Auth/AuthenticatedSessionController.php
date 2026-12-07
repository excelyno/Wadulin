<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Failed logins allowed per email and IP within a minute.
     */
    private const MAX_FAILED_ATTEMPTS = 5;

    /**
     * In local mode the page also lists the seeded demo accounts, grouped by role.
     */
    public function create(): View
    {
        $demoAccounts = ! app()->isLocal() ? collect() : User::query()
            ->with('district')
            ->where('email', 'like', '%@wadulin.test')
            ->where('is_active', true)
            ->get()
            ->sortBy(fn (User $user): string => array_search($user->role, UserRole::cases(), true).($user->district?->name ?? ''))
            ->groupBy(fn (User $user): string => $user->role->label());

        return view('auth.login', [
            'demoAccounts' => $demoAccounts,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        // Per email + IP dan hanya percobaan gagal, agar satu Wi-Fi bersama tidak saling mengunci.
        $throttleKey = Str::transliterate(Str::lower($request->string('email')->toString()).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_FAILED_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        $credentials = [...$request->only('email', 'password'), 'is_active' => true];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        // Halaman yang dituju sebelum login hanya dipakai bila peran ini memang bekerja di sana; selain itu ke panelnya.
        $intended = $request->session()->pull('url.intended');

        return redirect()->to($intended !== null && $user->role->worksIn((string) parse_url($intended, PHP_URL_PATH))
            ? $intended
            : route($user->role->homeRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('success', 'Anda telah keluar.');
    }
}
