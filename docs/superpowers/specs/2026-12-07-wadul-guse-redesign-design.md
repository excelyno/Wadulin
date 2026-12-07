# Redesign WADUL GUS E: situs publik gaya kolase, panel gaya Civic Modern

Tanggal: 7 Desember 2026
Status: disetujui pemilik (7 Des 2026)

## Maksud dan alasan

Tampilan WADULIN sekarang dinilai pemilik proyek "jelek, terlihat buatan AI". Pemilik ingin tampilan profesional, menarik, dan "hidup" (ada animasi), responsif di HP, di semua sisi: situs publik, warga, petugas lapangan, admin kecamatan, admin kabupaten.

Pemilik memberi acuan visual untuk situs publik: `WADUL GUS E Civic Dashboard Collage.png` di root repo (beranda, lacak tiket, pengumuman, peta aduan). Untuk panel staf, acuannya rancangan Figma "WADULIN Redesign — Civic Modern" (https://www.figma.com/design/FVU0VRvDJLyVAuKXu6a2eX): halaman Components (token + komponen) dan halaman Admin panel (dashboard kabupaten desktop 1440 px dan HP 390 px).

Pemilik menyatakan **ada izin** dari Pemkab Jember untuk memakai nama "WADUL GUS E", logo resmi Pemkab, dan label "Layanan Pengaduan Resmi".

## Keputusan yang sudah diambil pemilik

1. **Gaya per sisi (opsi 1A).** Situs publik dan halaman warga mengikuti kolase (judul serif, latar pink lembut dengan gelombang, kartu semi-transparan, foto/ilustrasi besar). Panel admin dan petugas mengikuti Figma Civic Modern (sans, kartu putih, data padat, tanpa foto/gelombang/efek kaca). Keduanya berbagi warna pink-maroon, logo, dan nama yang sama.
2. **Pengganti foto (opsi 2A).** Hero beranda dan halaman lacak memakai **peta Jember** yang digambar dari batas 31 kecamatan (`districts.boundary`, sumber `database/data/jember-kecamatan.geojson`), diwarnai pink, tiap kecamatan bergradasi sesuai jumlah aduan. Pengumuman tanpa `cover_path` memakai sampul pola pink dengan ikon. Foto asli bisa menggantikan kapan saja tanpa ubah kode (slot gambar opsional).
3. **Branding.** Nama aplikasi menjadi **WADUL GUS E**, subjudul "Kabupaten Jember", logo resmi Pemkab di kepala situs dan sidebar panel. Label "Layanan Pengaduan Resmi Pemerintah Kabupaten Jember" boleh dipakai.
4. **Tetap Tailwind.** Tailwind 4 yang sudah terpasang, tanpa framework UI tambahan.

## Tujuan

- Semua 34 halaman GET (lihat `php artisan route:list --method=GET`) memakai tampilan baru, termasuk login/daftar, 403, dan halaman pindai QR.
- Responsif: tidak ada scroll horizontal di 360 px; panel punya menu HP (hamburger + drawer), situs publik punya menu HP.
- Animasi halus: muncul saat discroll, angka menghitung naik, grafik tumbuh saat terlihat, transisi hover/fokus. Semua berhenti total saat `prefers-reduced-motion`.
- Grafik di dashboard admin memakai **Chart.js** (dependensi baru, disetujui pemilik di permintaan awal: "ada chart js juga gappaa").
- Semua tes yang ada tetap lulus; tes yang mencocokkan teks lama diperbarui seperlunya.

## Bukan tujuan

- Tidak mengubah alur bisnis, status, SLA, hak akses, atau skema database (kecuali data tambahan untuk grafik dashboard, lihat bawah, yang cukup dari query, tanpa migrasi).
- Tidak membuat mode gelap.
- Tidak membuat aplikasi HP/PWA.
- Tidak merancang ulang di Figma untuk layar selain dashboard admin; layar lain langsung di kode dengan Figma sebagai acuan gaya.

## Anti-tujuan (gagal walau "jalan")

- Halaman jadi berat di HP murah: hero tidak boleh memuat gambar raster besar; peta Jember SVG harus ringan (geometri disederhanakan).
- Aksesibilitas turun: kontras teks di atas latar pink/kaca harus lolos WCAG AA; fokus keyboard tetap terlihat; animasi menghormati reduced-motion.
- Gambar buatan AI tentang tempat nyata di Jember. Tidak dipakai.
- Logo Pemkab dibuat ulang/digambar sendiri. Harus file asli dari pemilik.

## Batasan

- Laravel 13, Blade, Tailwind 4 (`@theme` di `resources/css/app.css`), Vite, Leaflet. GSAP + Lenis sudah ada (hanya beranda).
- Modul JS yang ada dan dipertahankan perilakunya: `live-map.js`, `location-picker.js`, `motion.js` (`data-reveal`, `data-count-to`), `photo-compress.js`, `password-toggle.js`, `scroll-scene.js`.
- Komponen Blade yang ada: `status-badge`, `sla-chip`, `kpi-card`, `notification-list`, `account-menu`, `password-input`, `public-live-map`. Diganti tampilannya, nama dan props dipertahankan bila bisa supaya pemanggil tidak berubah.
- Ekstensi GD tidak ada di mesin dev: jangan bergantung pada pemrosesan gambar di PHP.
- Aturan proyek: komit hanya bila pemilik minta; jalankan Pint setelah ubah PHP; tes PHPUnit.

## Pendekatan yang dipertimbangkan

**Gaya per sisi**
- **A. Publik = kolase, panel = Figma (dipilih).** Satu merek, dua kepadatan. Panel tetap cepat dibaca dan ringan.
- B. Semua halaman gaya kolase. Seragam, tapi tabel/form panel jadi ramai dan berat. Ditolak.

**Gambar**
- **A. Peta Jember SVG dari data kecamatan (dipilih).** Asli, tanpa masalah lisensi, terkait isi aplikasi.
- B. Foto AI via Figma. Cepat tapi menggambarkan tempat nyata secara palsu. Ditolak.
- C. Foto asli Pemkab/Wikimedia. Terbaik tapi menunggu aset. Tetap didukung lewat slot gambar opsional.

**Cara mengerjakan**
- **Lapisan bawah dulu (pilihan builder, direkomendasikan):** token `@theme` + kelas dasar (`.btn`, `.panel`, `.field-input`, dst.) dan 3 layout diganti lebih dulu, sehingga semua halaman berubah sekaligus; lalu halaman dirapikan satu per satu, publik dulu lalu panel.

## Sistem desain

### Token (Tailwind `@theme`)

Warna mengikuti variabel Figma (koleksi "Color"), ditambah maroon dari kolase:

| Token | Nilai | Pakai |
|---|---|---|
| primary-50/100/200 | #FFF1F6 / #FFE2EC / #FFC2D7 | latar lembut, track bar |
| primary-500/600/700/800 | #E23A78 / #C2185B / #9C1249 / #740D37 | aksi, tautan, hover |
| maroon-900 (baru) | #6B0F2E | tombol utama situs publik, judul serif (warna kolase) |
| coral | #FF4F8B | titik notifikasi, titik "langsung" |
| ink-900/700/500/300 | #2A0F1C / #5C3A4A / #8C7380 / #C9B8C1 | teks |
| surface-page / card / muted | #F7F4F6 / #FFFFFF / #FBF8FA | latar panel |
| border / border-strong | #EFE4EA / #DCCAD3 | garis |
| status-* | sama dengan `ComplaintStatus::hexColor()` + versi `-bg` lembut | lencana, grafik |
| accent-500 | #FFCC00 | cincin fokus saja |

Radius: sm 6 px, md 10 px, lg 14 px, full. Bayangan: `card`, `primary-action`, `popover` (nilai di Figma, effect styles).

### Tipografi

- **Situs publik:** judul h1/h2 serif **Playfair Display** 700 + italic (mirip kolase; "dimulai dari suaramu." italic). Dimuat dari Google Fonts seperti Public Sans sekarang. Isi Public Sans.
- **Panel:** judul Bricolage Grotesque (sudah di-host sendiri), isi Public Sans, kode tiket IBM Plex Mono (tetap).

### Komponen bersama (Blade)

Dari Figma: tombol (primary / secondary / ghost; di situs publik primary berwarna maroon-900 seperti kolase), lencana status, chip SLA, kartu KPI dengan sparkline, item menu sidebar dengan angka, baris antrian, avatar inisial, kartu (header + aksi "Lihat semua"), tabel, segmented control periode, kolom cari dengan ikon.

Ikon: SVG inline set Lucide yang sama dengan Figma (24 ikon di halaman Components), dibuat satu komponen `<x-icon name="..."/>`.

## Situs publik dan warga (gaya kolase)

**Kepala situs:** logo Pemkab + "WADUL GUS E / Kabupaten Jember"; menu Beranda, Pengaduan (dropdown: Buat pengaduan, dan Pengaduan saya hanya untuk warga yang masuk; tamu melihat Buat pengaduan + Lacak tiket; tidak ada daftar publik baru) *[keputusan builder]*, Lacak Tiket, Statistik, Informasi (dropdown: Pengumuman, FAQ); tombol "Masuk / Daftar" maroon berbentuk pil. Tautan aktif bergaris bawah pink. HP: hamburger + panel.

**Latar:** gradasi pink sangat lembut + bentuk gelombang SVG pink/maroon di tepi (seperti kolase), sebagai dekorasi `aria-hidden`.

**Beranda**
- Hero: lencana "Layanan Pengaduan Resmi · Pemerintah Kabupaten Jember", judul "Jember yang lebih baik, *dimulai dari suaramu.*", paragraf, tombol "Buat Pengaduan" (maroon) + "Lacak Tiket" (garis). Kanan: **peta Jember SVG** (gradasi pink per jumlah aduan kecamatan, dihitung dari status `publicMap()` sama seperti pin di `/peta`, jadi tidak ada data baru yang terbuka ke publik; ikut cache 60 detik `beranda:stats`) *[keputusan builder]* dengan kartu kaca "Lacak Pengaduan Anda" (input tiket + tombol Lacak) menumpang di bawahnya.
- Bar statistik kaca 4 angka: Total Pengaduan, Selesai, Sedang Diproses, Tingkat Ketepatan (`within_sla_percentage`). Angka count-up.
- Bagian lain beranda yang ada sekarang (arus aduan, peta langsung, cara melapor, aduan terbaru, pengumuman, ajakan) dipertahankan isinya, ditata ulang dengan gaya baru.
- Untuk staf yang membuka situs publik, pita "Kamu masuk sebagai…" tetap ada.

**Lacak Tiket (`/lacak`)**
- Judul serif "Pantau tiket pengaduan Anda", kartu input nomor tiket lebar.
- Hasil: kartu tiket (kode, tanggal lapor) + **stepper 4 langkah** Masuk → Verifikasi → Ditangani → Selesai, tiap langkah dengan tanggalnya. Pemetaan *[keputusan builder]*:

  | Langkah | Selesai saat | Tanggal | Aktif saat status |
  |---|---|---|---|
  | Masuk | selalu | `created_at` | Pending |
  | Verifikasi (aduan diperiksa & ditugaskan admin) | `assigned_at` terisi | `assigned_at` | — |
  | Ditangani (petugas lapangan bekerja) | `field_result_submitted_at` terisi | `field_result_submitted_at` | Diproses |
  | Selesai (hasil diverifikasi admin) | status Selesai | `resolved_at` | Menunggu verifikasi |

  Ditolak/Dibatalkan: langkah berikutnya diganti satu langkah merah (Ditolak) atau abu (Dibatalkan) dengan catatan. Stepper ditaruh **di atas** riwayat status lengkap yang sekarang (catatan tetap ada).

**Pengumuman** — kartu dengan sampul (foto `cover_path` atau sampul pola pink + ikon megafon), label tanggal di pojok sampul, judul, ringkasan, "Selengkapnya →".

**Peta Aduan (`/peta`)** — judul serif kiri, kartu Filter Status (Semua + status publik) dan kartu Total Aduan dengan persentase perubahan (aduan dibuat 30 hari terakhir dibanding 30 hari sebelumnya, status `ComplaintStatus::publicMap()`) *[keputusan builder]*; peta besar kanan. Peta memakai **OpenStreetMap biasa** (tanpa satelit, keputusan pemilik: tidak ada urusan lisensi citra), dengan ubin diredam warnanya lewat CSS filter agar serasi dengan pink; pin dan legenda tetap berwarna status. Pin warna status; tooltip "Kec. X · N aduan".

**Statistik** — menu "Statistik" mengarah ke `/peta` (peta + angka), tanpa halaman baru.

**Halaman warga** (`/dashboard`, `pengaduan/buat`, `pengaduan/{id}`, `pengaduan`), FAQ, login, daftar, 403: gaya kolase versi tenang (latar pink lembut, kartu putih, judul serif), form besar ramah HP.

## Panel admin dan petugas (gaya Figma)

**Layout panel** (`layouts/admin`, `layouts/petugas`): sidebar putih 264 px (logo + nama, kelompok menu Utama/Kelola, angka di Pengaduan dan Eskalasi, kartu pengguna di bawah dengan tombol keluar), topbar (cari tiket dengan pintasan `/`, tombol Situs publik, lonceng notifikasi bertitik, avatar). HP: app bar + drawer; petugas juga menu bawah.

**Dashboard admin kabupaten** — persis halaman Admin panel di Figma: 4 KPI (Total, Tingkat penyelesaian, Eskalasi aktif, Melewati SLA) dengan sparkline dan perbandingan periode sebelumnya; grafik garis+area "Tren pengaduan" masuk vs selesai per hari; donut "Status pengaduan"; bar "Per kategori" (6 teratas); daftar "Segera jatuh tempo"; tabel "Peringkat kecamatan" dengan bar persentase dan lencana status dominan. Pilihan periode 7/30/90 hari (query string `?periode=`, default 30).

Nilai rujukan visual (bila Figma tidak bisa dibuka): bayangan `card` = `0 1px 2px rgb(42 15 28 / .04), 0 4px 14px -4px rgb(42 15 28 / .06)`; `primary-action` = `0 6px 16px -6px rgb(116 13 55 / .40)`; `popover` = `0 16px 40px -12px rgb(42 15 28 / .18)`. Sidebar 264 px, topbar 64 px, konten padding 32 px, jarak antar kartu 20 px, kartu KPI padding 20 px radius 14 px. File Figma bisa dibaca lewat Figma MCP (`get_design_context`/`get_screenshot`, file key `FVU0VRvDJLyVAuKXu6a2eX`, layar desktop node `6:2`, HP node `8:233`).

**Dashboard admin kecamatan** — layout yang sama, KPI kecamatan yang sudah ada (Pending, Diproses, Menunggu verifikasi, Belum ditugaskan, Selesai bulan ini, Lewat SLA, Rata-rata waktu, Rating) dipadatkan ke baris KPI dengan **definisi tetap seperti sekarang**; `?periode=` hanya mengatur grafik tren dan donut; tanpa tabel peringkat *[keputusan builder]*.

**Data baru untuk grafik** (query di `Admin\DashboardController`, tanpa migrasi): jumlah masuk dan selesai per hari dalam periode; nilai KPI periode sebelumnya untuk persentase perubahan; sparkline 14 titik per KPI. Untuk KPI yang menghitung keadaan "saat ini" (Eskalasi aktif, Melewati SLA), sparkline dan perbandingan memakai **kejadian baru per hari** (aduan yang `escalated_at`-nya jatuh di hari itu; aduan terbuka yang `due_at`-nya terlewati di hari itu), bukan rekonstruksi keadaan masa lalu dari riwayat status *[keputusan builder]*.

**Halaman panel lain** (daftar/detail pengaduan, peta, eskalasi, kategori, petugas, pengumuman, FAQ, QR; tugas petugas): pakai kartu, tabel, lencana, tombol baru. Tidak ada perubahan alur.

## Animasi

- Muncul saat discroll (`data-reveal`, sudah ada), count-up angka (`data-count-to`, sudah ada).
- Chart.js: animasi tumbuh bawaan saat grafik pertama terlihat; dimatikan saat reduced-motion.
- Hover kartu: naik 2 px + bayangan; tombol: transisi warna 150 ms.
- Peta Jember hero: kecamatan memudar masuk berurutan sekali saat dimuat.
- Drawer/menu HP: geser masuk 200 ms.

## Teks dan konfigurasi yang ikut berubah

- `APP_NAME` dan semua teks "WADULIN" **yang dilihat pengguna** (view, judul halaman, email, notifikasi, README, teks pengumuman di seeder + tes yang mengeceknya) → "WADUL GUS E". Identitas teknis tetap: email demo `@wadulin.test`, `config/wadulin.php`, `WADULIN_SLA_WORKING_DAYS`, nama tabel/kelas, dan isi `docs/` lama *[keputusan builder]*.
- `PRODUCT.md`: catatan "prototipe akademik, bukan layanan resmi" diganti dengan status ada izin Pemkab.
- `DESIGN.md`: aturan "Fajar Papuma" (datar, tanpa kartu/bayangan, satu bentuk data) diganti dengan sistem baru ini.

## Aset yang dibutuhkan dari pemilik

- Logo resmi sudah diberikan: `Lambang-kabupaten-jember.png` di root repo (654×654 RGBA; sudut terlihat putih di pratinjau). Dipindah ke `public/images/lambang-jember.png` dan ditampilkan apa adanya; tidak digambar ulang. Karena latarnya putih, logo ditaruh di atas permukaan putih/terang saja.

## Diserahkan ke builder

- Urutan pengerjaan halaman, pembagian komponen Blade, dan nama kelas utilitas.
- Penyederhanaan geometri peta Jember untuk SVG (ukuran target < 60 KB) dan cara menyajikannya (di-generate sekali ke file statis atau dirender dari DB).
- Cara memuat Chart.js (impor per halaman dashboard agar halaman lain tidak terbebani).
- Penyesuaian tes yang mencocokkan teks atau markup lama.
