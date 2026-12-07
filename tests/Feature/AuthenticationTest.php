<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_always_creates_a_citizen(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin_kabupaten',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame(UserRole::Masyarakat, User::firstWhere('email', 'budi@example.com')->role);
    }

    public function test_each_role_lands_on_its_own_home_after_login(): void
    {
        $citizen = User::factory()->create();
        $districtOfficer = User::factory()->adminKecamatan(District::factory()->create())->create();
        $regencyOfficer = User::factory()->adminKabupaten()->create();

        foreach ([[$citizen, 'dashboard'], [$districtOfficer, 'kecamatan.dashboard'], [$regencyOfficer, 'kabupaten.dashboard']] as [$user, $home]) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route($home));

            $this->post(route('logout'));
        }
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_account_deactivated_mid_session_is_logged_out(): void
    {
        $officer = User::factory()->petugas()->create();
        $this->actingAs($officer)->get(route('petugas.beranda'))->assertOk();

        $officer->update(['is_active' => false]);

        $this->get(route('petugas.beranda'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_failed_logins_lock_only_that_account(): void
    {
        $victim = User::factory()->create();
        $colleague = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['email' => $victim->email, 'password' => 'salah'])
                ->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        }

        $this->post(route('login.store'), ['email' => $victim->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('email'));

        $this->post(route('login.store'), ['email' => $colleague->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($colleague);
    }

    public function test_switching_between_demo_accounts_is_not_throttled(): void
    {
        $accounts = [
            User::factory()->create(),
            User::factory()->petugas()->create(),
            User::factory()->adminKecamatan()->create(),
            User::factory()->adminKabupaten()->create(),
        ];

        foreach ([...$accounts, ...$accounts] as $user) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route($user->role->homeRoute()));
            $this->post(route('logout'));
        }
    }

    public function test_password_fields_have_a_show_password_button(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('aria-controls="password"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);
    }

    public function test_citizen_cannot_open_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('kecamatan.dashboard'))
            ->assertForbidden();
    }
}
