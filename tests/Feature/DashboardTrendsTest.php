<?php

namespace Tests\Feature;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use App\Support\DashboardTrends;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTrendsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'Asia/Jakarta'));
    }

    /**
     * @return array<string, array{0: ?string, 1: int}>
     */
    public static function periodInputs(): array
    {
        return [
            'teks' => ['abc', 30],
            'tidak didukung' => ['365', 30],
            'negatif' => ['-7', 30],
            'kosong' => [null, 30],
            'tujuh' => ['7', 7],
            'sembilan puluh' => ['90', 90],
        ];
    }

    #[DataProvider('periodInputs')]
    public function test_period_falls_back_to_thirty_for_bad_input(?string $input, int $expected): void
    {
        $this->assertSame($expected, DashboardTrends::periodFrom($input));
    }

    public function test_dashboard_survives_malformed_period(): void
    {
        $this->actingAs(User::factory()->adminKabupaten()->create())
            ->get(route('kabupaten.dashboard', ['periode' => ['7']]))
            ->assertOk();
    }

    public function test_dashboard_embeds_chart_data_for_selected_period(): void
    {
        $html = $this->actingAs(User::factory()->adminKabupaten()->create())
            ->get(route('kabupaten.dashboard', ['periode' => '7']))
            ->assertOk()
            ->assertSee('data-chart="trend"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*>7 hari</a>#', $html);

        preg_match('#<script type="application/json" id="dashboard-data">(.*?)</script>#s', $html, $match);
        $data = json_decode($match[1] ?? '', true);

        $this->assertCount(7, $data['daily']['labels']);
        $this->assertCount(14, $data['sparklines']['total']);
        $this->assertArrayHasKey('pending', $data['status']['values']);
    }

    public function test_kecamatan_dashboard_has_no_district_ranking(): void
    {
        $district = District::factory()->create();

        $this->actingAs(User::factory()->adminKecamatan($district)->create())
            ->get(route('kecamatan.dashboard'))
            ->assertOk()
            ->assertSee('data-chart="status"', false)
            ->assertDontSee('Peringkat kecamatan');
    }

    public function test_district_ranking_shows_dominant_status(): void
    {
        $district = District::factory()->create(['name' => 'Patrang']);
        Complaint::factory()->count(2)->withStatus(ComplaintStatus::Selesai)->create(['district_id' => $district->id]);
        Complaint::factory()->create(['district_id' => $district->id]);

        $this->actingAs(User::factory()->adminKabupaten()->create())
            ->get(route('kabupaten.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Peringkat kecamatan', 'Patrang', 'data-dominant="selesai"'], false);
    }

    public function test_daily_series_counts_created_and_resolved_per_day(): void
    {
        Complaint::factory()->count(2)->create(['created_at' => Carbon::parse('2026-12-06 09:00', 'Asia/Jakarta')]);
        Complaint::factory()->withStatus(ComplaintStatus::Selesai)->create([
            'created_at' => Carbon::parse('2026-12-01 09:00', 'Asia/Jakarta'),
            'resolved_at' => Carbon::parse('2026-12-07 08:00', 'Asia/Jakarta'),
        ]);
        // 00.30 WIB tanggal 7 = 17.30 UTC tanggal 6: harus masuk hari 7 Desember.
        Complaint::factory()->create(['created_at' => Carbon::parse('2026-12-07 00:30', 'Asia/Jakarta')]);

        $daily = (new DashboardTrends(User::factory()->adminKabupaten()->create(), 7))->daily();

        $this->assertCount(7, $daily['labels']);
        $this->assertSame('07 Des', end($daily['labels']));
        $this->assertSame(2, $daily['masuk'][5]);
        $this->assertSame(1, $daily['masuk'][6]);
        $this->assertSame(1, $daily['selesai'][6]);
    }

    public function test_kecamatan_trends_ignore_other_districts(): void
    {
        [$own, $other] = District::factory()->count(2)->create();
        Complaint::factory()->create(['district_id' => $own->id, 'created_at' => now()]);
        Complaint::factory()->count(3)->create(['district_id' => $other->id, 'created_at' => now()]);

        $trends = new DashboardTrends(User::factory()->adminKecamatan($own)->create(), 7);

        $this->assertSame(1, array_sum($trends->daily()['masuk']));
        $this->assertSame(1, array_sum($trends->sparklines()['total']));
        $this->assertSame(['pending' => 1], array_filter($trends->statusBreakdown()));
    }

    public function test_changes_compare_with_previous_period(): void
    {
        Complaint::factory()->count(3)->create(['created_at' => now()->subDays(2)]);
        Complaint::factory()->create(['created_at' => now()->subDays(10)]);

        $changes = (new DashboardTrends(User::factory()->adminKabupaten()->create(), 7))->changes();

        $this->assertSame(200, $changes['total']);
        $this->assertNull($changes['selesai']);
    }

    public function test_escalation_sparkline_counts_new_escalations_per_day(): void
    {
        Complaint::factory()->escalated()->create(['escalated_at' => now()->subDay()]);
        Complaint::factory()->escalated()->create(['escalated_at' => now()]);
        Complaint::factory()->escalated()->create(['escalated_at' => now()]);

        $sparkline = (new DashboardTrends(User::factory()->adminKabupaten()->create(), 30))->sparklines()['eskalasi'];

        $this->assertCount(14, $sparkline);
        $this->assertSame([1, 2], array_slice($sparkline, -2));
    }

    public function test_empty_database_gives_zero_series(): void
    {
        $trends = new DashboardTrends(User::factory()->adminKabupaten()->create(), 90);

        $this->assertSame(array_fill(0, 90, 0), $trends->daily()['masuk']);
        $this->assertSame(array_fill(0, 14, 0), $trends->sparklines()['overdue']);
        $this->assertSame(['total' => null, 'selesai' => null, 'eskalasi' => null, 'overdue' => null], $trends->changes());
        $this->assertSame(0, array_sum($trends->statusBreakdown()));
        $this->assertArrayNotHasKey('dibatalkan', $trends->statusBreakdown());
    }
}
