<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\District;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_use_the_official_name(): void
    {
        foreach (['/', '/lacak', '/peta', '/faq', '/login'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('WADUL GUS E')
                ->assertDontSee('WADULIN');
        }
    }

    public function test_home_map_counts_only_public_complaints(): void
    {
        $district = District::factory()->create(['boundary' => [
            'type' => 'Polygon',
            'coordinates' => [[[113.6, -8.2], [113.7, -8.2], [113.7, -8.1], [113.6, -8.1], [113.6, -8.2]]],
        ]]);
        Complaint::factory()->create(['district_id' => $district->id]);
        Complaint::factory()->withStatus(ComplaintStatus::Dibatalkan)->create(['district_id' => $district->id]);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('data-district="'.$district->id.'" data-count="1"', false)
            ->assertSee('<title>Kec. '.$district->name.' · 1 aduan</title>', false);
    }

    public function test_home_hero_tracks_tickets_and_shows_precision(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Layanan Pengaduan Resmi')
            ->assertSee('dimulai dari suaramu')
            ->assertSee('action="'.route('lacak').'"', false)
            ->assertSee('name="kode"', false)
            ->assertSee('Tingkat Ketepatan')
            ->assertSee('data-stat="ketepatan">—', false);
    }

    public function test_home_page_shows_real_statistics_and_latest_announcement(): void
    {
        Complaint::factory()->count(3)->create();
        Announcement::factory()->create(['title' => 'Jadwal perbaikan jalan pekan ini']);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Jadwal perbaikan jalan pekan ini')
            ->assertDontSee('12.480');
    }

    public function test_home_horizon_places_public_complaints_by_stage_and_hides_cancelled(): void
    {
        $done = Complaint::factory()->withStatus(ComplaintStatus::Selesai)->create();
        $late = Complaint::factory()->escalated()->create();
        $cancelled = Complaint::factory()->withStatus(ComplaintStatus::Dibatalkan)->create();

        $html = $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Buat pengaduan')
            ->getContent();

        $this->assertMatchesRegularExpression('/data-horizon-point data-stage="selesai"\s+data-ticket="'.$done->ticket_code.'"/', $html);
        $this->assertMatchesRegularExpression('/data-horizon-point data-stage="pending"\s+data-overdue\s+data-ticket="'.$late->ticket_code.'"/', $html);
        $this->assertStringNotContainsString('data-ticket="'.$cancelled->ticket_code.'"', $html);
    }

    public function test_public_map_page_loads_the_live_feed(): void
    {
        $this->get(route('peta'))
            ->assertOk()
            ->assertSee(route('peta.data'), false);
    }

    public function test_home_page_shows_the_live_map_section(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('setiap aduan')
            ->assertSee(route('peta.data'), false);
    }

    public function test_public_map_shows_recent_total_and_change(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        Complaint::factory()->count(2)->create(['created_at' => now()->subDays(10)]);
        Complaint::factory()->create(['created_at' => now()->subDays(40)]);
        Complaint::factory()->withStatus(ComplaintStatus::Dibatalkan)->create(['created_at' => now()->subDays(5)]);

        $this->get(route('peta'))
            ->assertOk()
            ->assertSee('data-total-recent="2"', false)
            ->assertSee('+100%');
    }

    public function test_public_map_change_is_blank_without_previous_period(): void
    {
        Complaint::factory()->create(['created_at' => now()->subDays(3)]);

        $this->get(route('peta'))
            ->assertOk()
            ->assertSee('data-total-change>—', false);
    }

    public function test_announcement_without_cover_uses_pattern(): void
    {
        Announcement::factory()->create(['cover_path' => null]);

        $this->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('data-cover="pattern"', false);
    }

    public function test_only_published_announcements_are_public(): void
    {
        $published = Announcement::factory()->create();
        $draft = Announcement::factory()->draft()->create();

        $this->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title);

        $this->get(route('pengumuman.show', $published))->assertOk()->assertSee($published->title);
        $this->get(route('pengumuman.show', $draft))->assertNotFound();
    }

    public function test_faq_page_hides_unpublished_entries(): void
    {
        $shown = Faq::factory()->create();
        $hidden = Faq::factory()->hidden()->create();

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee($shown->question)
            ->assertDontSee($hidden->question);
    }
}
