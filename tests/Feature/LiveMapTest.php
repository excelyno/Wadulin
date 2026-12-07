<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feed_lists_visible_complaints_without_reporter_identity(): void
    {
        $visible = Complaint::factory()
            ->for(User::factory()->state(['name' => 'Nama Pelapor Rahasia']))
            ->create(['latitude' => -8.1724567, 'longitude' => 113.7008123, 'address' => 'Jl. Rahasia No. 7']);
        $cancelled = Complaint::factory()->withStatus(ComplaintStatus::Dibatalkan)->create();
        $rejected = Complaint::factory()->withStatus(ComplaintStatus::Ditolak)->create();

        $response = $this->getJson(route('peta.data'))
            ->assertOk()
            ->assertJsonCount(1, 'markers')
            ->assertJsonPath('markers.0.ticket', $visible->ticket_code)
            ->assertJsonPath('markers.0.lat', -8.172)
            ->assertJsonPath('markers.0.lng', 113.701)
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('counts.today', 0)
            ->assertDontSee('Nama Pelapor Rahasia')
            ->assertDontSee('Jl. Rahasia No. 7')
            ->assertDontSee($cancelled->ticket_code)
            ->assertDontSee($rejected->ticket_code);

        $this->assertArrayNotHasKey('address', $response->json('markers.0'));
    }

    public function test_public_feed_shows_public_status_changes_without_notes(): void
    {
        $district = District::factory()->create();
        $officer = User::factory()->adminKecamatan($district)->create();
        $fieldOfficer = User::factory()->petugas($district)->create();
        $public = Complaint::factory()->for($district)->menungguVerifikasi($fieldOfficer)->create();
        $private = Complaint::factory()->for($district)->menungguVerifikasi($fieldOfficer)->create();

        $public->verifyBy($officer, 'Catatan internal petugas');
        $private->verifyBy($officer, 'Catatan tertutup', isPublicNote: false);

        $this->getJson(route('peta.data'))
            ->assertOk()
            ->assertJsonCount(1, 'activity')
            ->assertJsonPath('activity.0.ticket', $public->ticket_code)
            ->assertJsonPath('activity.0.status', 'selesai')
            ->assertJsonPath('activity.0.is_new', false)
            ->assertDontSee('Catatan internal petugas')
            ->assertDontSee($officer->name);
    }

    public function test_admin_feed_requires_an_officer(): void
    {
        $this->getJson(route('kabupaten.peta.data'))->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->getJson(route('kecamatan.peta.data'))
            ->assertForbidden();
    }

    public function test_district_officer_only_sees_own_district_on_the_map(): void
    {
        $district = District::factory()->create();
        $officer = User::factory()->adminKecamatan($district)->create();
        $own = Complaint::factory()->for($district)->create();
        $other = Complaint::factory()->create();

        $this->actingAs($officer)
            ->getJson(route('kecamatan.peta.data'))
            ->assertOk()
            ->assertJsonCount(1, 'markers')
            ->assertJsonPath('markers.0.ticket', $own->ticket_code)
            ->assertJsonPath('markers.0.url', route('kecamatan.pengaduan.show', $own))
            ->assertJsonPath('counts.active', 1)
            ->assertDontSee($other->ticket_code);
    }

    public function test_regency_map_keeps_open_complaints_and_limits_closed_ones_by_range(): void
    {
        $open = Complaint::factory()->create(['created_at' => now()->subDays(40)]);
        $closedYesterday = Complaint::factory()->withStatus(ComplaintStatus::Selesai)->create(['resolved_at' => now()->subHours(30)]);
        $closedLongAgo = Complaint::factory()->withStatus(ComplaintStatus::Selesai)->create(['resolved_at' => now()->subDays(20)]);
        $cancelled = Complaint::factory()->withStatus(ComplaintStatus::Dibatalkan)->create();
        $admin = User::factory()->adminKabupaten()->create();

        $tickets = fn (string $range): array => collect($this->actingAs($admin)
            ->getJson(route('kabupaten.peta.data', ['rentang' => $range]))
            ->assertOk()
            ->json('markers'))->pluck('ticket')->sort()->values()->all();

        $this->assertSame(collect([$open->ticket_code])->sort()->values()->all(), $tickets('24jam'));
        $this->assertSame(collect([$open->ticket_code, $closedYesterday->ticket_code])->sort()->values()->all(), $tickets('7hari'));
        $this->assertSame(collect([$open->ticket_code, $closedYesterday->ticket_code, $closedLongAgo->ticket_code])->sort()->values()->all(), $tickets('30hari'));
        $this->assertNotContains($cancelled->ticket_code, $tickets('30hari'));

        $this->actingAs($admin)->getJson(route('kabupaten.peta.data', ['rentang' => 'setahun']))->assertUnprocessable();
    }

    public function test_admin_feed_flags_overdue_and_escalated_complaints(): void
    {
        $escalated = Complaint::factory()->escalated()->create();

        $this->actingAs(User::factory()->adminKabupaten()->create())
            ->getJson(route('kabupaten.peta.data'))
            ->assertOk()
            ->assertJsonPath('markers.0.ticket', $escalated->ticket_code)
            ->assertJsonPath('markers.0.is_overdue', true)
            ->assertJsonPath('markers.0.is_escalated', true)
            ->assertJsonPath('counts.overdue', 1)
            ->assertJsonPath('counts.escalated', 1);
    }

    public function test_live_map_page_renders_for_both_panels(): void
    {
        $this->actingAs(User::factory()->adminKabupaten()->create())
            ->get(route('kabupaten.peta'))
            ->assertOk()
            ->assertSee(route('kabupaten.peta.data'), false);

        $this->actingAs(User::factory()->adminKecamatan()->create())
            ->get(route('kecamatan.peta'))
            ->assertOk()
            ->assertSee(route('kecamatan.peta.data'), false);
    }
}
