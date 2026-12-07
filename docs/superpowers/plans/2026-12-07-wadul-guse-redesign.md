# Redesign WADUL GUS E Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ganti tampilan seluruh aplikasi: situs publik + warga bergaya kolase "WADUL GUS E", panel admin + petugas bergaya Figma Civic Modern, dengan grafik Chart.js dan animasi.

**Architecture:** Lapisan bawah dulu: token Tailwind `@theme`, kelas dasar, ikon, dan tiga layout diganti sehingga semua halaman berubah sekaligus; lalu halaman publik, lalu panel. Logika baru kecil dan teruji: peta Jember SVG dari `districts.boundary`, langkah progres lacak, angka tren dashboard. Tanpa migrasi.

**Tech Stack:** Laravel 13, PHP 8.5, Blade, Tailwind 4, Vite, Leaflet (OSM), Chart.js (baru), GSAP (sudah ada), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-07-wadul-guse-redesign-design.md`

## Global Constraints

- Nama tampil: **WADUL GUS E**, subjudul **Kabupaten Jember**. Label hero: "Layanan Pengaduan Resmi · Pemerintah Kabupaten Jember".
- Identitas teknis tidak diganti: email `@wadulin.test`, `config/wadulin.php`, `WADULIN_SLA_WORKING_DAYS`, nama tabel/kelas/route.
- Logo: `public/images/lambang-jember.png` (salin dari `Lambang-kabupaten-jember.png` di root), tampil apa adanya, hanya di atas permukaan terang, `alt="Lambang Kabupaten Jember"`.
- Warna (hex persis): primary 50 `#FFF1F6`, 100 `#FFE2EC`, 200 `#FFC2D7`, 500 `#E23A78`, 600 `#C2185B`, 700 `#9C1249`, 800 `#740D37`; maroon-900 `#6B0F2E`; coral `#FF4F8B`; ink 900 `#2A0F1C`, 700 `#5C3A4A`, 500 `#8C7380`, 300 `#C9B8C1`; surface page `#F7F4F6`, card `#FFFFFF`, muted `#FBF8FA`; border `#EFE4EA`, border-strong `#DCCAD3`; accent-500 `#FFCC00` (fokus saja). Status sama dengan `ComplaintStatus::hexColor()`; latar status: pending `#FEF3C7`, diproses `#DBEAFE`, menunggu `#EDE9FE`, selesai `#DCFCE7`, ditolak `#FEE2E2`.
- Radius: sm 6px, md 10px, lg 14px. Bayangan: card `0 1px 2px rgb(42 15 28/.04), 0 4px 14px -4px rgb(42 15 28/.06)`; primary-action `0 6px 16px -6px rgb(116 13 55/.40)`; popover `0 16px 40px -12px rgb(42 15 28/.18)`.
- Font: situs publik h1/h2 **Playfair Display** 700 + italic (Google Fonts, sama seperti Public Sans sekarang); panel judul Bricolage Grotesque; isi Public Sans; kode tiket IBM Plex Mono.
- Panel: sidebar 264px, topbar 64px, padding konten 32px (16px di HP), jarak kartu 20px. Acuan visual: Figma file `FVU0VRvDJLyVAuKXu6a2eX`, desktop node `6:2`, HP node `8:233`, komponen di halaman "Components".
- Peta: OpenStreetMap biasa, ubin diredam lewat CSS filter. Tanpa satelit.
- Semua animasi berhenti saat `prefers-reduced-motion: reduce`. Kontras teks WCAG AA. Tidak ada scroll horizontal di lebar 360px.
- Satu dependensi baru saja: `chart.js`. Dimuat hanya di halaman dashboard (dynamic import).
- **Jangan commit.** Pemilik yang commit (aturan memori proyek). Langkah "Commit" diganti verifikasi.
- Setelah ubah PHP: `vendor/bin/pint --dirty --format agent`. Tes: `php artisan test --compact <file>`.

## Review Focus

- Lacak aduan **Ditolak/Dibatalkan**: langkah progres harus berakhir merah/abu, tidak macet di "sedang berjalan". (Tugas 6)
- **Database kosong / kecamatan tanpa aduan**: dashboard, sparkline, persen perubahan tampil 0 atau "—", tanpa pembagian nol. (Tugas 10, Tugas 7)
- **`?periode=` aneh** (`abc`, `365`, `-7`): kembali ke 30 hari, tidak error. (Tugas 10)
- **Admin kecamatan** tidak boleh melihat angka kecamatan lain di tren, donut, sparkline, maupun angka menu. (Tugas 9, Tugas 10)
- **Kecamatan dengan `boundary` null**: peta hero melewatinya, tidak crash. (Tugas 4)

---

### Task 1: Token desain, kelas dasar, ikon, logo

**Files:**
- Modify: `resources/css/app.css` (blok `@theme`, `@layer components`, import font)
- Create: `resources/views/components/icon.blade.php`
- Create: `public/images/lambang-jember.png` (salin dari root)
- Test: `tests/Feature/DesignSystemTest.php`

**Interfaces:**
- Produces: kelas Tailwind dari token Global Constraints (mis. `bg-primary-600`, `text-ink-500`, `bg-surface-page`, `border-border`, `shadow-card`, `shadow-primary-action`, `shadow-popover`, `rounded-lg`, `font-serif` = Playfair, `font-display` = Bricolage). Kelas dasar yang dipertahankan namanya dan diganti isinya: `.container-page .panel .btn .btn-primary .btn-secondary .btn-danger .link .field-label .field-hint .field-input .field-input-invalid .field-error .alert-success .alert-error .alert-info .ticket`. Kelas baru: `.btn-ghost`, `.btn-maroon` (tombol utama situs publik, pil), `.card` (putih, border, shadow-card, rounded-lg), `.card-header`, `.glass` (putih 70% + `backdrop-blur-md` + border putih 60%).
- Produces: `<x-icon name="dashboard" class="size-5" />` → `<svg ... aria-hidden="true">`; nama ikon = 24 ikon di Figma halaman Components: dashboard, inbox, map, qr, alert, tag, users, megaphone, help, search, bell, trending-up, trending-down, clock, check-circle, chevron-right, chevron-down, plus, download, menu, calendar, star, logout, globe; tambah `x` dan `arrow-right` (Lucide). Nama tidak dikenal → exception `InvalidArgumentException`.

- [ ] **Step 1: Tulis tes gagal** `test_icon_component_renders_decorative_svg` (render `<x-icon name="bell" class="size-5" />` via `$this->blade()`; assert berisi `<svg`, `aria-hidden="true"`, `class="size-5"`) dan `test_unknown_icon_name_fails_loudly` (expectException `InvalidArgumentException` untuk `name="nope"`).
- [ ] **Step 2: Jalankan** `php artisan test --compact tests/Feature/DesignSystemTest.php` → FAIL (komponen belum ada).
- [ ] **Step 3: Buat** `components/icon.blade.php` (array nama → isi `<path>` Lucide, stroke `currentColor`, viewBox 24), ganti token + kelas dasar di `app.css`, tambah import Playfair Display (`ital,wght@0,700;1,700`), salin logo.
- [ ] **Step 4: Jalankan** tes file itu → PASS; `npm run build` → sukses; `php artisan test --compact` → semua lulus (kelas lama tetap ada, jadi halaman tidak rusak).

### Task 2: Ganti nama tampil + dokumen merek

**Files:**
- Modify: `.env` (`APP_NAME="WADUL GUS E"`), `.env.example`, semua view yang memuat teks "WADULIN" (daftar: `grep -rl WADULIN resources/views`), `app/Http/Controllers/Auth/RegisteredUserController.php:36`, `database/seeders/DatabaseSeeder.php:89-92`, `README.md`, `PRODUCT.md`, `DESIGN.md`
- Test: `tests/Feature/ExampleTest.php:34`, `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Produces: judul halaman `"<judul> · WADUL GUS E"`; pengumuman seed berjudul `"WADUL GUS E resmi diluncurkan"`.

- [ ] **Step 1: Ubah tes dulu**: `ExampleTest` assert `'WADUL GUS E resmi diluncurkan'`; tambah ke `PublicPagesTest` `test_public_pages_use_the_official_name` (GET `/`, `/lacak`, `/peta`, `/faq`, `/login` → `assertSee('WADUL GUS E')` dan `assertDontSee('WADULIN')`).
- [ ] **Step 2: Jalankan** dua file tes → FAIL.
- [ ] **Step 3: Ganti teks** tampil saja (lihat Global Constraints). `PRODUCT.md`: status "ada izin Pemkab Jember untuk nama, logo, dan label resmi". `DESIGN.md`: ganti isi dengan sistem desain dari spec (token, tipografi, dua gaya per sisi, aturan animasi).
- [ ] **Step 4: Jalankan** dua file tes → PASS, lalu seluruh suite → lulus.

### Task 3: Layout publik (`layouts/app`)

**Files:**
- Modify: `resources/views/layouts/app.blade.php`, `resources/views/components/account-menu.blade.php`
- Create: `resources/views/components/site-wave.blade.php` (SVG gelombang dekoratif `aria-hidden`)
- Create: `resources/js/site-nav.js` (dropdown + menu HP; tutup dengan Esc/klik luar; `aria-expanded`), daftar di `resources/js/app.js`
- Test: `tests/Feature/RoleNavigationTest.php` (tambah), crawler yang ada harus tetap lulus

**Interfaces:**
- Consumes: Tugas 1 (`x-icon`, `.btn-maroon`, `.glass`, logo).
- Produces: kepala situs: logo + "WADUL GUS E / Kabupaten Jember"; menu Beranda (`beranda`), Pengaduan (dropdown), Lacak Tiket (`lacak`), Statistik (`peta`), Informasi (dropdown: `pengumuman.index`, `faq`); tombol pil "Masuk / Daftar" (`login`) untuk tamu, `x-account-menu` untuk yang masuk. Dropdown Pengaduan: tamu & warga → "Buat pengaduan" (`pengaduan.create`, dibungkus `@can('create-complaint')`); warga masuk → tambah "Pengaduan saya" (`pengaduan.index`); tamu → tambah "Lacak tiket". Pita staf "Kamu masuk sebagai…" tetap.

- [ ] **Step 1: Tulis tes gagal** `test_guest_menu_offers_report_and_track_but_not_my_complaints` (tamu GET `/`: assertSee `route('pengaduan.create')` dan `route('lacak')`, assertDontSee teks "Pengaduan saya") dan `test_citizen_menu_shows_my_complaints` (warga: assertSee "Pengaduan saya" + `route('pengaduan.index')`).
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Bangun ulang** layout sesuai kolase (latar gradasi pink lembut + `x-site-wave`, header putih/kaca sticky, tautan aktif bergaris bawah pink, footer maroon). Menu HP: hamburger → panel geser 200ms.
- [ ] **Step 4: Jalankan** `RoleNavigationTest` + `PublicPagesTest` → PASS.

### Task 4: Peta Jember SVG

**Files:**
- Create: `app/Support/JemberMap.php`
- Create: `resources/views/components/jember-map.blade.php`
- Modify: `app/Http/Controllers/HomeController.php` (tambah `district_counts` di cache `beranda:stats`)
- Test: `tests/Unit/JemberMapTest.php`, `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Produces: `JemberMap::paths(): array<int, array{id: int, name: string, d: string}>` — satu entri per distrik yang `boundary`-nya ada, koordinat diproyeksikan ke viewBox `0 0 600 500` (equirectangular dengan koreksi `cos(lat)`), disederhanakan (Douglas–Peucker, toleransi dipilih agar total `d` < 60 KB), urut nama. Hasil di-cache `Cache::rememberForever('jember-map:paths', ...)`; kunci di-`forget` oleh `DistrictSeeder` setelah mengisi batas.
- Produces: `$stats['district_counts']`: `array<int,int>` district_id → jumlah aduan berstatus `ComplaintStatus::publicMap()`.
- Produces: `<x-jember-map :counts="$stats['district_counts']" />` → `<svg role="img" aria-label="Peta 31 kecamatan Kabupaten Jember">`, tiap `<path data-district="{id}" data-count="{n}">` dengan `<title>Kec. {name} · {n} aduan</title>`; isi warna 5 tingkat primary-100…primary-700 menurut kuantil jumlah; 0 → primary-50.

- [ ] **Step 1: Tulis tes gagal** di `JemberMapTest`: `test_paths_cover_every_district_with_a_boundary` (seed `DistrictSeeder`; `count(paths()) === 31`; tiap `d` diawali `M`; `strlen(implode('', array_column(..., 'd'))) < 60000`), `test_district_without_boundary_is_skipped` (factory distrik `boundary => null` + 1 dengan boundary persegi kecil → 1 entri), `test_all_points_fit_the_viewbox` (semua angka di `d` di antara 0 dan 600/500).
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Implementasi** `JemberMap`, komponen, dan `district_counts`. Animasi: kecamatan memudar masuk berurutan sekali (CSS `animation-delay` per index), mati saat reduced-motion; hover path → warna primary-600.
- [ ] **Step 4: Tambah tes** `PublicPagesTest::test_home_map_counts_only_public_complaints` (1 aduan Pending + 1 Dibatalkan di distrik sama → `data-count="1"`). Jalankan semua → PASS.

### Task 5: Beranda

**Files:**
- Modify: `resources/views/beranda.blade.php`, `resources/css/app.css` (hapus kelas animasi lama yang tidak dipakai lagi), `resources/js/scroll-scene.js` bila hero lama dihapus
- Test: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Consumes: Tugas 3 layout, Tugas 4 `x-jember-map`, `$stats`.
- Produces: hero sesuai spec (lencana resmi, judul "Jember yang lebih baik, *dimulai dari suaramu.*", tombol "Buat Pengaduan" `.btn-maroon` + "Lacak Tiket"), kartu `.glass` "Lacak Pengaduan Anda" berisi form GET ke `route('lacak')` dengan input `name="kode"` placeholder `Contoh: WDL-2026-000123`; bar statistik 4 angka (`total`, `selesai`, `diproses`, `within_sla_percentage` + "%", "—" bila null) dengan `data-count-to`. Bagian lain beranda dipertahankan isinya, ditata ulang (kartu, judul serif, `data-reveal`).

- [ ] **Step 1: Tulis tes gagal** `test_home_hero_tracks_tickets_and_shows_precision` (assertSee `name="kode"`, action `route('lacak')`, teks "Tingkat Ketepatan").
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Bangun** beranda.
- [ ] **Step 4: Jalankan** `PublicPagesTest` → PASS (tes statistik & pengumuman lama tetap lulus).

### Task 6: Lacak tiket dengan langkah progres

**Files:**
- Modify: `app/Models/Complaint.php` (method baru), `resources/views/tracking.blade.php`
- Create: `resources/views/components/tracking-steps.blade.php`
- Test: `tests/Feature/TrackingTest.php`

**Interfaces:**
- Produces: `Complaint::trackingSteps(): array<int, array{key: string, label: string, state: string, at: ?\Illuminate\Support\Carbon}>`. `state` ∈ `done|current|upcoming|rejected|cancelled`. Urutan dan aturan persis tabel di spec (Masuk `created_at`; Verifikasi `assigned_at`; Ditangani `field_result_submitted_at`, current saat Diproses; Selesai `resolved_at`, current saat Menunggu verifikasi). Ditolak → langkah setelah langkah `done` terakhir diganti `{key:'ditolak', label:'Ditolak', state:'rejected', at: waktu riwayat ke Ditolak}`, sisanya dibuang; Dibatalkan sama dengan `state:'cancelled'`, label "Dibatalkan".

- [ ] **Step 1: Tulis tes gagal** satu per status, nama `test_tracking_steps_for_{pending|diproses|menunggu_verifikasi|selesai|ditolak|dibatalkan}`; contoh assertion Diproses: `array_column($steps,'state') === ['done','done','current','upcoming']`; Ditolak dari Pending: `['done','rejected']`; Selesai: semua `done`, `at` Selesai = `resolved_at`. Plus `test_tracking_page_shows_steps_above_history` (GET `/lacak?kode=...` → urutan teks "Ditangani" muncul sebelum teks riwayat pertama, `assertSeeInOrder`).
- [ ] **Step 2: Jalankan** `TrackingTest` → FAIL.
- [ ] **Step 3: Implementasi** method + komponen (lingkaran ikon check/clock/x, garis penghubung, tanggal `d M Y, H.i`); halaman bergaya kolase (judul serif "Pantau tiket pengaduan Anda", kartu input lebar).
- [ ] **Step 4: Jalankan** → PASS; tes lama TrackingTest (identitas pelapor tidak bocor) tetap lulus.

### Task 7: Peta publik + pengumuman

**Files:**
- Modify: `app/Http/Controllers/PublicMapController.php`, `resources/views/map.blade.php`, `resources/views/components/public-live-map.blade.php`, `resources/js/live-map.js` (filter status), `resources/css/app.css` (`.live-map-tiles` filter redam), `resources/views/announcements/_card.blade.php`, `announcements/index.blade.php`, `announcements/show.blade.php`
- Create: `resources/views/components/announcement-cover.blade.php`
- Test: `tests/Feature/PublicPagesTest.php`, `tests/Feature/LiveMapTest.php`

**Interfaces:**
- Produces: view `map` menerima `$totals = ['recent' => int, 'change_percentage' => ?int]`: `recent` = aduan status `publicMap()` dibuat 30 hari terakhir; `change_percentage` = `round((recent − previous)/previous × 100)` dengan `previous` = 30 hari sebelumnya; `null` bila `previous` 0.
- Produces: `<x-announcement-cover :announcement="$a" />` → `<img>` dari `Storage::url(cover_path)` bila ada, selain itu blok pola pink + `x-icon name="megaphone"`; label tanggal `d M Y` di pojok.

- [ ] **Step 1: Tulis tes gagal** `test_public_map_shows_recent_total_and_change` (travelTo 2026-12-07; 2 aduan publik 10 hari lalu, 1 aduan 40 hari lalu, 1 Dibatalkan 5 hari lalu → teks "2" dan "+100%"), `test_public_map_change_is_blank_without_previous_period` (hanya aduan baru → "—"), `test_announcement_without_cover_uses_pattern` (assertSee `data-cover="pattern"`).
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Implementasi** (tata letak kolase: judul serif kiri, kartu filter status + kartu total, peta besar kanan; tombol filter memanggil penyaring pin di `live-map.js` tanpa memuat ulang feed).
- [ ] **Step 4: Jalankan** `PublicPagesTest` + `LiveMapTest` → PASS.

### Task 8: Halaman warga, auth, FAQ, 403

**Files:**
- Modify: `resources/views/dashboard.blade.php`, `complaints/{create,index,show,_card}.blade.php`, `auth/{login,register}.blade.php`, `faq.blade.php`, `errors/403.blade.php`, `components/{status-badge,sla-chip,notification-list,password-input}.blade.php`
- Test: suite yang ada (`ComplaintSubmissionTest`, `AuthenticationTest`, `RoleNavigationTest`, `ExampleTest`)

**Interfaces:**
- Consumes: Tugas 1 kelas dasar, Tugas 6 `x-tracking-steps` (dipakai juga di `complaints/show`).
- Produces: props komponen tidak berubah (lihat daftar di spec). `status-badge` jadi pil dengan titik warna + latar status; `sla-chip` dengan ikon clock dan tiga nada (lewat / < 24 jam / aman).

- [ ] **Step 1: Restyle** halaman ke gaya kolase versi tenang (kartu hover naik 2px + shadow-card, transisi 150ms) (latar pink lembut, kartu putih, judul serif, form besar). Login tetap punya dropdown akun demo dan tombol mata.
- [ ] **Step 2: Jalankan** seluruh suite → lulus; sesuaikan hanya assertion markup yang memang berubah (jangan ubah assertion perilaku).
- [ ] **Step 3: Cek manual** di browser lebar 360px dan 1440px: `/login`, `/register`, `/dashboard` (warga), `/pengaduan/buat` → tanpa scroll horizontal.

### Task 9: Layout panel admin + petugas

**Files:**
- Modify: `resources/views/layouts/admin.blade.php`, `resources/views/layouts/petugas.blade.php`, `app/Providers/AppServiceProvider.php` (view composer)
- Create: `resources/views/components/panel/{sidebar,topbar,nav-item}.blade.php`, `resources/js/panel-nav.js` (drawer HP, pintasan `/` fokus ke cari), daftar di `app.js`
- Test: `tests/Feature/RoleNavigationTest.php`

**Interfaces:**
- Produces: view composer untuk `layouts.admin` mengisi `$navCounts = ['pengaduan' => int, 'eskalasi' => int]`: `pengaduan` = aduan `visibleTo($user)` berstatus `ComplaintStatus::open()`; `eskalasi` = yang juga `escalated_at` tidak null (hanya ditampilkan untuk kabupaten). Petugas: `$navCounts = ['tugas' => dikerjakan]` dari `Complaint::taskCountsFor`.
- Produces: `<x-panel.nav-item :href :icon :active :count>` sesuai komponen Figma "Nav item".

- [ ] **Step 1: Tulis tes gagal** `test_sidebar_counts_only_own_district` (2 kecamatan, masing-masing 1 aduan Pending; admin kecamatan A lihat dashboard → `assertSee('data-nav-count="1"', false)`, bukan 2) dan `test_kabupaten_sidebar_counts_escalations`.
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Bangun** sidebar/topbar sesuai Figma node `6:2`, HP sesuai `8:233` (app bar + drawer; petugas juga menu bawah).
- [ ] **Step 4: Jalankan** `RoleNavigationTest` (termasuk crawler) → PASS.

### Task 10: Data tren dashboard

**Files:**
- Create: `app/Support/DashboardTrends.php`
- Modify: `app/Http/Controllers/Admin/DashboardController.php`
- Test: `tests/Feature/DashboardTrendsTest.php` (`php artisan make:test --phpunit DashboardTrendsTest`)

**Interfaces:**
- Produces: `DashboardTrends::periodFrom(?string $input): int` → 7, 30, atau 90; lainnya 30.
- Produces: `new DashboardTrends(User $user, int $days)` dengan:
  - `daily(): array{labels: list<string>, masuk: list<int>, selesai: list<int>}` — `$days` titik, hari terakhir = hari ini (zona `Asia/Jakarta`), label `d M`; masuk per `created_at`, selesai per `resolved_at`; semua lewat `Complaint::visibleTo($user)`.
  - `sparklines(): array<string, list<int>>` kunci `total`, `selesai`, `eskalasi`, `overdue`, 14 titik harian: aduan baru, aduan selesai, aduan dengan `escalated_at` di hari itu, aduan terbuka yang `due_at` jatuh di hari itu dan sudah lewat.
  - `changes(): array<string, ?int>` kunci sama, persen periode sekarang vs `$days` hari sebelumnya; `null` bila periode sebelumnya 0.
  - `statusBreakdown(): array<string, int>` status value → jumlah (kecuali Dibatalkan).
- Controller mengirim `trends` (instance), `period` (int) ke view.

- [ ] **Step 1: Tulis tes gagal**: `test_period_falls_back_to_thirty_for_bad_input` (data `['abc', '365', '-7', null]` → 30; `'7'` → 7), `test_daily_series_counts_created_and_resolved_per_day` (travelTo 2026-12-07 10:00 WIB; 2 aduan dibuat 2026-12-06, 1 selesai 2026-12-07 → `masuk[-2]==2`, `selesai[-1]==1`, `count(labels)==7` untuk periode 7), `test_kecamatan_trends_ignore_other_districts`, `test_changes_are_null_without_previous_data`, `test_escalation_sparkline_counts_new_escalations_per_day`, `test_empty_database_gives_zero_series` (semua titik 0, `changes` null, tanpa error).
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Implementasi** dengan query `selectRaw('date(created_at) as day, count(*)')->groupBy('day')` per seri (bukan satu query per hari); isi hari kosong dengan 0.
- [ ] **Step 4: Jalankan** → PASS; `AdminComplaintAccessTest` tetap lulus.

### Task 11: Tampilan dashboard admin + Chart.js

**Files:**
- Modify: `resources/views/admin/dashboard.blade.php`, `resources/views/components/kpi-card.blade.php`, `package.json` (`npm install chart.js`)
- Create: `resources/js/dashboard-charts.js` (dynamic import dari `app.js` bila ada `[data-chart]`)
- Test: `tests/Feature/DashboardTrendsTest.php` (tambah)

**Interfaces:**
- Consumes: Tugas 10 (`$trends`, `$period`), Tugas 9 layout.
- Produces: data grafik di `<script type="application/json" id="dashboard-data">` dari `Js::from([...])`; kanvas `data-chart="trend|status|category|spark-{key}"`. `kpi-card` props baru opsional: `trend` (list<int>), `change` (?int), `caption` (string); props lama tetap.
- Chart.js: garis+area tren (masuk primary-600, selesai status-selesai), donut status (warna status, cutout 72%), bar horizontal kategori 6 teratas, sparkline tanpa sumbu. `animation: false` bila reduced-motion. Tabel peringkat kecamatan hanya untuk kabupaten (sudah ada). Segmented control periode = tautan `?periode=7|30|90`.

- [ ] **Step 1: Tulis tes gagal** `test_dashboard_embeds_chart_data_for_selected_period` (kabupaten GET `?periode=7` → JSON `#dashboard-data` punya `daily.labels` panjang 7) dan `test_kecamatan_dashboard_has_no_district_ranking`.
- [ ] **Step 2: Jalankan** → FAIL.
- [ ] **Step 3: Bangun** view sesuai Figma node `6:2` / `8:233` dan modul chart.
- [ ] **Step 4: Jalankan** → PASS; `npm run build` sukses; cek di browser bahwa empat grafik tampil dan halaman non-dashboard tidak memuat chunk Chart.js (Network tab).

### Task 12: Halaman panel lain + petugas

**Files:**
- Modify: `resources/views/admin/**/*.blade.php` (complaints index/show, map, escalations, categories, officers, announcements, faqs, qr-locations), `resources/views/petugas/**/*.blade.php`
- Test: seluruh suite

- [ ] **Step 1: Restyle** ke kartu/tabel/lencana/tombol baru; tabel di HP jadi kartu bertumpuk atau `overflow-x-auto` dalam kartu (tanpa scroll halaman).
- [ ] **Step 2: Jalankan** seluruh suite → lulus.
- [ ] **Step 3: Cek manual** 360px dan 1440px untuk satu halaman tiap jenis (daftar, detail, form, peta) di panel kecamatan, kabupaten, dan petugas.

### Task 13: Penutup

- [ ] **Step 1:** `vendor/bin/pint --dirty --format agent` → passed.
- [ ] **Step 2:** `php artisan test --compact` → semua lulus.
- [ ] **Step 3:** `npm run build` → sukses.
- [ ] **Step 4:** Cek browser dengan `prefers-reduced-motion` aktif: tidak ada animasi count-up/grafik/reveal.
- [ ] **Step 5:** Lapor ke pemilik: daftar file berubah, hasil tes, hal yang belum dicek. Jangan commit.
