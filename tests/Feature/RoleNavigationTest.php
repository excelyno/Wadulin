<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\District;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleNavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pages crawled per account; enough to cover every menu and one page of each kind.
     */
    private const MAX_PAGES = 60;

    /**
     * Every link a role can see must open for that role: no 403/404/500 behind a button.
     */
    public function test_every_link_visible_to_a_role_opens_for_that_role(): void
    {
        $this->seed(DatabaseSeeder::class);
        $failures = [];

        foreach ([null, 'warga@wadulin.test', 'lapangan.patrang@wadulin.test', 'patrang@wadulin.test', 'kabupaten@wadulin.test'] as $email) {
            $user = $email === null ? null : User::firstWhere('email', $email);
            $who = $email ?? 'tamu';
            $queue = ['/', $user ? $this->pathOf(route($user->role->homeRoute())) : '/login'];
            $visited = [];
            $seenPatterns = [];

            while ($queue !== [] && count($visited) < self::MAX_PAGES) {
                $path = array_shift($queue);
                if (isset($visited[$path])) {
                    continue;
                }

                $response = $user ? $this->actingAs($user)->get($path) : $this->get($path);
                $visited[$path] = true;

                // Tamu yang membuka halaman warga memang diarahkan ke login.
                $isLoginRedirect = $user === null && $response->isRedirect(route('login'));
                if (! $response->isOk() && ! $isLoginRedirect) {
                    $failures[] = "{$who}: {$path} -> {$response->getStatusCode()}";
                }
                if (! $response->isOk() || ! str_contains((string) $response->headers->get('Content-Type'), 'html')) {
                    continue;
                }

                preg_match_all('/href="([^"#]+)"/', $response->getContent(), $matches);
                foreach ($matches[1] as $href) {
                    $link = $this->pathOf(html_entity_decode($href));
                    // Satu halaman per jenis (mis. satu detail pengaduan) sudah cukup.
                    $pattern = preg_replace('/WDL-\d+-\d+|\d+/', '#', (string) $link);
                    if ($link === null || isset($seenPatterns[$pattern])) {
                        continue;
                    }
                    $seenPatterns[$pattern] = true;
                    $queue[] = $link;
                }
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_staff_on_the_public_site_see_the_way_back_instead_of_the_report_button(): void
    {
        $officer = User::factory()->petugas()->create();

        $this->actingAs($officer)
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Kamu masuk sebagai <strong>Petugas Lapangan</strong>', false)
            ->assertSee(route('petugas.beranda'), false)
            ->assertDontSee(route('pengaduan.create'), false);

        $this->actingAs(User::factory()->create())
            ->get(route('beranda'))
            ->assertSee(route('pengaduan.create'), false)
            ->assertDontSee('Kamu masuk sebagai');
    }

    public function test_guest_header_shows_official_logo_and_report_menu_without_my_complaints(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('alt="Lambang Kabupaten Jember"', false)
            ->assertSee('Masuk / Daftar')
            ->assertSeeInOrder(['data-menu="pengaduan"', route('pengaduan.create'), route('lacak')], false)
            ->assertSee('href="'.route('peta').'"', false)
            ->assertSee('Statistik')
            ->assertDontSee('Pengaduan saya');
    }

    public function test_citizen_report_menu_lists_my_complaints(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('faq'))
            ->assertSeeInOrder(['data-menu="pengaduan"', route('pengaduan.create'), 'Pengaduan saya'], false)
            ->assertDontSee('Masuk / Daftar');
    }

    public function test_sidebar_counts_only_own_district(): void
    {
        [$districtA, $districtB] = District::factory()->count(2)->create();
        Complaint::factory()->create(['district_id' => $districtA->id]);
        Complaint::factory()->create(['district_id' => $districtB->id]);

        $this->actingAs(User::factory()->adminKecamatan($districtA)->create())
            ->get(route('kecamatan.dashboard'))
            ->assertOk()
            ->assertSee('data-nav-count="1"', false)
            ->assertDontSee('data-nav-count="2"', false);
    }

    public function test_kabupaten_sidebar_counts_escalations(): void
    {
        Complaint::factory()->create();
        Complaint::factory()->escalated()->create();

        $this->actingAs(User::factory()->adminKabupaten()->create())
            ->get(route('kabupaten.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Semua pengaduan', 'data-nav-count="2"', 'Eskalasi', 'data-nav-count="1"'], false);
    }

    public function test_officer_menu_counts_tasks_in_progress(): void
    {
        $officer = User::factory()->petugas()->create();
        Complaint::factory()->assignedTo($officer)->create();

        $this->actingAs($officer)
            ->get(route('petugas.beranda'))
            ->assertOk()
            ->assertSeeInOrder(['Tugas saya', 'data-nav-count="1"'], false);
    }

    public function test_login_ignores_a_page_the_role_cannot_open(): void
    {
        $officer = User::factory()->petugas()->create();
        $this->get(route('pengaduan.create'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $officer->email, 'password' => 'password'])
            ->assertRedirect(route('petugas.beranda'));
    }

    public function test_login_returns_to_a_page_inside_the_role_panel(): void
    {
        $officer = User::factory()->petugas()->create();
        $this->get(route('petugas.tugas.index'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $officer->email, 'password' => 'password'])
            ->assertRedirect(route('petugas.tugas.index'));
    }

    public function test_forbidden_page_explains_and_leads_back_to_the_own_panel(): void
    {
        $this->actingAs(User::factory()->petugas()->create())
            ->get(route('kecamatan.dashboard'))
            ->assertForbidden()
            ->assertSee('Halaman ini bukan untuk akunmu')
            ->assertSee(route('petugas.beranda'), false);
    }

    /**
     * Internal path of a link, or null for external, asset and storage links.
     */
    private function pathOf(string $url): ?string
    {
        $base = rtrim(config('app.url'), '/');
        if (str_starts_with($url, $base)) {
            $url = substr($url, strlen($base)) ?: '/';
        }

        if (! str_starts_with($url, '/') || str_starts_with($url, '//') || str_starts_with($url, '/storage/') || str_starts_with($url, '/build/') || str_starts_with($url, '/images/')) {
            return null;
        }

        return parse_url($url, PHP_URL_PATH) ?: '/';
    }
}
