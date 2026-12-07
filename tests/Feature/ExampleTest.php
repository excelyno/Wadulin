<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_demo_seeder_builds_a_usable_dataset(): void
    {
        $this->seed();

        $this->assertDatabaseCount('districts', 31);
        $this->assertDatabaseCount('categories', 11);
        $this->assertDatabaseHas('users', ['email' => 'kabupaten@wadulin.test']);
        $this->assertDatabaseCount('qr_locations', 1);
        $this->assertDatabaseCount('announcements', 1);
        $this->get('/')->assertOk()->assertSee('WADUL GUS E resmi diluncurkan');
    }

    public function test_demo_seeder_gives_every_district_its_own_accounts_and_complaints(): void
    {
        $this->seed();

        foreach (District::all() as $district) {
            $slug = Str::slug($district->name);
            $admin = User::firstWhere('email', "{$slug}@wadulin.test");
            $officer = User::firstWhere('email', "lapangan.{$slug}@wadulin.test");

            $this->assertSame([UserRole::AdminKecamatan, $district->id], [$admin->role, $admin->district_id]);
            $this->assertSame([UserRole::Petugas, $district->id], [$officer->role, $officer->district_id]);
            $this->assertSame(3, $district->complaints()->count());
        }
    }

    public function test_demo_complaints_are_placed_and_handled_like_the_app_would(): void
    {
        $this->seed();

        foreach (Complaint::with(['district', 'assignedOfficer', 'statusHistories'])->get() as $complaint) {
            $this->assertTrue($complaint->district->contains((float) $complaint->latitude, (float) $complaint->longitude), "{$complaint->ticket_code} di luar kecamatannya");
            $this->assertSame($complaint->status, $complaint->statusHistories->sortBy('id')->last()->to_status);

            if (in_array($complaint->status, [ComplaintStatus::Diproses, ComplaintStatus::MenungguVerifikasi, ComplaintStatus::Selesai], true)) {
                $this->assertSame($complaint->district_id, $complaint->assignedOfficer->district_id);
            }
            if ($complaint->status === ComplaintStatus::Selesai) {
                $this->assertNotNull($complaint->verified_by);
                $this->assertTrue($complaint->statusHistories->contains('to_status', ComplaintStatus::MenungguVerifikasi));
            }
        }
    }

    public function test_login_page_lists_demo_accounts_per_role_in_local_mode(): void
    {
        $this->seed();
        $this->app['env'] = 'local';

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<optgroup label="Admin Kecamatan (31)">', false)
            ->assertSee('<optgroup label="Petugas Lapangan (31)">', false)
            ->assertSee('Sumbersari · sumbersari@wadulin.test')
            ->assertSee('Sumbersari · lapangan.sumbersari@wadulin.test');

        $this->app['env'] = 'production';
        $this->get(route('login'))->assertDontSee('demo-account');
    }
}
