---
name: WADULIN
description: Wadah Aduan Digital, pengaduan layanan publik Kabupaten Jember yang bisa diawasi warga.
colors:
  primary-600: "#c2185b"
  primary-700: "#9c1249"
  primary-800: "#740d37"
  primary-50: "#fff1f6"
  coral: "#ff4f8b"
  accent-500: "#ffcc00"
  ink-900: "#2a0f1c"
  ink-700: "#5c3a4a"
  paper: "#fdf7f9"
  line: "#eedbe3"
  sky: "#fff6f9"
  dawn: "#ffe6ef"
  sea: "#ffc9dc"
  map-water: "#dce7e2"
  status-pending: "#b45309"
  status-diproses: "#1d4ed8"
  status-menunggu-verifikasi: "#7c3aed"
  status-selesai: "#15803d"
  status-ditolak: "#b91c1c"
typography:
  display:
    fontFamily: "Bricolage Grotesque, Public Sans, ui-sans-serif, sans-serif"
    fontSize: "clamp(2.75rem, 6.5vw, 5.5rem)"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Bricolage Grotesque, Public Sans, ui-sans-serif, sans-serif"
    fontSize: "3rem"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.03em"
  title:
    fontFamily: "Bricolage Grotesque, Public Sans, ui-sans-serif, sans-serif"
    fontSize: "1.875rem"
    fontWeight: 800
    letterSpacing: "-0.03em"
  body:
    fontFamily: "Public Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Public Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
  mono:
    fontFamily: "IBM Plex Mono, ui-monospace, monospace"
    fontSize: "0.875rem"
    fontWeight: 500
    letterSpacing: "-0.025em"
rounded:
  md: "6px"
  full: "9999px"
spacing:
  gutter-mobile: "16px"
  gutter-desktop: "24px"
  container: "72rem"
  section: "96px"
  section-mobile: "64px"
components:
  button-primary:
    backgroundColor: "{colors.primary-600}"
    textColor: "#ffffff"
    rounded: "{rounded.md}"
    padding: "10px 16px"
  button-primary-hover:
    backgroundColor: "{colors.primary-700}"
  button-primary-hero:
    backgroundColor: "{colors.primary-600}"
    textColor: "#ffffff"
    rounded: "{rounded.md}"
    padding: "16px 28px"
  button-secondary:
    backgroundColor: "#ffffff"
    textColor: "{colors.ink-900}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
  button-ink:
    backgroundColor: "{colors.ink-900}"
    textColor: "#ffffff"
    padding: "0 16px"
  button-ink-hover:
    backgroundColor: "{colors.ink-700}"
  field-input:
    backgroundColor: "#ffffff"
    textColor: "{colors.ink-900}"
    rounded: "{rounded.md}"
    padding: "10px 12px"
  panel:
    backgroundColor: "#ffffff"
    rounded: "{rounded.md}"
  tooltip:
    backgroundColor: "{colors.ink-900}"
    textColor: "#ffffff"
    rounded: "{rounded.md}"
    padding: "8px 12px"
    width: "14rem"
---

# Design System: WADULIN

## Overview

**Creative North Star: "Fajar Papuma"**

Halaman dibangun seperti fajar di pantai Papuma: langit pink pucat yang datar, satu garis cakrawala tipis berwarna plum, dan laut pink yang lebih pekat di bawahnya. Lapisan warna datar bertingkat menggantikan gradasi; kedalaman datang dari urutan pita warna, bukan dari bayangan. Data hadir sebagai titik bulat kecil, dan titik itulah satu-satunya bentuk data di sistem ini: di garis cakrawala, di legenda peta, di lencana status, di langkah-langkah.

Nadanya minimalis, profesional, dan hidup lewat gerak yang hemat. Judul display besar dan rapat, isi tenang dan mudah dibaca di ponsel murah. Pink tua adalah suara aksi, plum adalah tinta, kuning hanya muncul sebagai cincin fokus. Sistem menolak pola hero portal pemerintah (judul kiri, kotak kanan, deretan kartu statistik) dan memilih garis serta daftar bergaris tipis.

**Key Characteristics:**
- Pita warna datar bertingkat (sky, dawn, sea) tanpa gradasi.
- Garis tipis 1px plum sebagai struktur: cakrawala, pembatas judul bagian, tanda tahap.
- Titik bulat sebagai satu-satunya bentuk data.
- Display Bricolage Grotesque ekstra tebal dengan tracking rapat; isi Public Sans; kode tiket IBM Plex Mono.
- Gerak sekali jalan, tenang, dan berhenti total saat `prefers-reduced-motion`.

## Colors

Palet pink monokromatik dengan tinta plum, satu aksen kuning khusus fokus, dan set warna status yang terpisah untuk data.

### Primary
- **Pink Bupati** (primary-600): warna aksi. Tombol utama "Buat pengaduan", titik langkah, garis bawah header. Mengikuti komitmen merek di PRODUCT.md.
- **Pink Tua** (primary-700): hover tombol utama, teks tautan, angka langkah.
- **Pink Malam** (primary-800): teks di atas latar primary-50 (alert sukses).
- **Pink Embun** (primary-50): latar hover baris daftar dan alert sukses.
- **Koral Fajar** (coral): titik aduan yang masih berjalan di garis cakrawala, dan titik "Langsung" yang berdenyut.

### Secondary
- **Kuning Fokus** (accent-500): hanya untuk cincin fokus keyboard, dipasangkan dengan cincin luar plum.

### Neutral
- **Plum Tinta** (ink-900): teks utama, garis cakrawala, pembatas judul bagian, tombol "Lacak", tooltip, titik aduan selesai.
- **Plum Redup** (ink-700): teks sekunder, metadata, angka tahap.
- **Kertas** (paper): latar body.
- **Garis** (line): pembatas baris daftar dan tepi panel.
- **Langit** (sky), **Fajar** (dawn), **Laut** (sea): tiga pita latar hero, dari atas ke bawah; sea juga warna seleksi teks dan scrollbar.
- **Air Peta** (map-water): latar peta sebelum ubin dimuat.

### Status
Warna status sama dengan `ComplaintStatus::hexColor()`: pending (amber), diproses (biru), menunggu verifikasi (ungu), selesai (hijau), ditolak (merah). Dipakai di titik peta, legenda, dan lencana status.

### Named Rules
**The Satu Kuning Rule.** Kuning hanya berarti "fokus keyboard di sini". Tidak pernah jadi latar, ikon, atau sorotan isi.

**The Pita Datar Rule.** Kedalaman latar dibuat dengan pita warna datar bertingkat (sky, dawn, sea). Tidak ada gradasi, apalagi teks bergradasi.

## Typography

**Display Font:** Bricolage Grotesque (dengan Public Sans), di-host sendiri di `/fonts`.
**Body Font:** Public Sans (dengan ui-sans-serif, system-ui).
**Label/Mono Font:** IBM Plex Mono, khusus kode tiket dan angka hitungan langsung.

**Character:** Grotesque yang lebar dan berkarakter untuk judul, berpasangan dengan sans pemerintahan yang netral dan jelas untuk isi.

### Hierarchy
- **Display** (800, clamp 2.75rem sampai 5.5rem, line-height 0.95, tracking -0.035em): satu judul halaman, maksimal sekitar 19ch, `text-balance`.
- **Headline** (800, 2.25rem ke 3rem, line-height 1, tracking -0.03em): judul bagian utama.
- **Title** (800, 1.875rem ke 2.25rem, tracking -0.03em): judul bagian daftar (Aduan terbaru, Pengumuman).
- **Body** (400, 1rem; lead 1.125rem dengan line-height 2rem, maksimal 52ch): paragraf.
- **Label** (600, 0.875rem): label field, label tahap, judul item.
- **Mono** (500, 0.875rem ke 0.75rem, tracking rapat): kode tiket seperti `WDL-2026-000123`, input lacak (huruf kapital), hitungan legenda.

### Named Rules
**The Display Hanya Judul Rule.** Bricolage Grotesque hanya untuk h1 dan h2. Judul item, label, dan isi selalu Public Sans.

**The Kode Itu Mono Rule.** Setiap kode tiket tampil dalam IBM Plex Mono, di mana pun muncul.

## Layout

Satu kontainer halaman (`container-page`): lebar maksimal 72rem, gutter 16px di ponsel dan 24px mulai `sm`. Bagian dipisah oleh ruang vertikal besar (64px di ponsel, 96px mulai `sm`) dan oleh perubahan pita latar, bukan oleh kartu. Hero menempatkan judul di sepertiga atas kiri, aksi utama dan form lacak satu baris di bawahnya (bertumpuk di ponsel), lalu garis cakrawala melintang penuh lebar layar.

Daftar memakai baris bergaris tipis, bukan kartu: judul bagian di atas garis plum 1px, setiap baris dipisah garis `line`. Grid empat kolom untuk tahap dan langkah; langkah berubah jadi garis vertikal di ponsel.

## Elevation & Depth

Sistem pada dasarnya datar. Kedalaman berasal dari pita warna dan garis tipis. Bayangan hanya dipakai pada elemen yang benar-benar melayang atau satu aksi utama.

### Shadow Vocabulary
- **Angkat Aksi** (`box-shadow: 0 6px 16px -6px rgb(116 13 55 / 0.45)`): hanya tombol utama, bayangan berwarna pink malam.
- **Tooltip Melayang** (`box-shadow: 0 8px 24px -8px rgb(42 15 28 / 0.5)`): tooltip titik cakrawala.
- **Panel di Atas Peta** (`shadow-sm`): legenda dan panel aktivitas yang menumpang di atas peta.

### Named Rules
**The Datar Kecuali Melayang Rule.** Permukaan di alur halaman tidak berbayang. Bayangan hanya untuk sesuatu yang menumpang di atas konten lain, plus tombol aksi utama.

## Shapes

Dua bentuk saja: sudut yang sedikit melengkung (6px) untuk tombol, field, panel, peta, dan tooltip; lingkaran penuh untuk titik data dan pil status langsung. Garis 1px plum adalah elemen bentuk ketiga: cakrawala, pembatas bagian, tick tahap. Input dan tombol yang menempel (form lacak) berbagi satu bentuk: sudut kiri di input, sudut kanan di tombol.

## Components

### Buttons
- **Shape:** sudut melengkung kecil (6px).
- **Primary:** pink Bupati, teks putih, semibold 0.875rem, padding 10px 16px; versi hero 16px 28px dengan teks 1rem. Membawa bayangan Angkat Aksi.
- **Hover / Focus:** hover ke pink tua (transisi warna). Fokus: outline kuning 3px dengan cincin plum 5px.
- **Secondary:** putih, tepi plum 25%, teks plum; hover ke kertas.
- **Ink:** plum penuh, teks putih, untuk aksi yang menempel pada input (Lacak); hover ke plum redup.
- **Danger:** putih, tepi dan teks merah.

### Inputs / Fields
- **Style:** putih, tepi plum 40% (30% di form lacak), sudut 6px, padding 10px 12px. Label semibold di atas, petunjuk ink-700.
- **Focus:** cincin fokus global kuning dan plum.
- **Error:** tepi merah 2px, pesan merah semibold di bawah.

### Cards / Containers
- **Corner Style:** 6px.
- **Background:** putih di atas kertas.
- **Shadow Strategy:** tanpa bayangan (lihat Elevation).
- **Border:** 1px `line`.

### Status Badge
Pil kecil bersudut 4px dengan tepi dan latar pucat sesuai status, titik bulat 8px berwarna `hexColor()` status, label semibold 0.75rem. Lencana "Tereskalasi" berdampingan bila perlu.

### Navigation
Header putih dengan garis bawah pink 4px. Tautan aktif ditandai garis bawah pink 2px dengan offset 6px. Tombol "Buat pengaduan" selalu ada di kanan.

### Garis Cakrawala (signature)
Pita dawn berisi titik aduan nyata di atas garis plum 1px yang melintang penuh, lalu pita sea berisi empat tahap (Masuk, Ditangani, Verifikasi, Selesai) dengan tick 12px dan hitungan. Titik koral 12px bercincin dawn berarti masih berjalan, titik plum berarti selesai, lingkaran merah berongga 16px berarti lewat batas waktu. Hover menampilkan tooltip plum berisi kode tiket mono, judul, kategori, dan kecamatan.
Gerak: garis tergambar dari kiri sekali (1.4s, `cubic-bezier(0.16, 1, 0.3, 1)`), titik naik berurutan (0.9s, jeda 35ms per titik) lalu terayun 3px tiap 5.5s; titik terlambat bergetar 1px. Semua berhenti saat reduced-motion.

### Peta Langsung
Peta Leaflet bersudut 6px dengan ubin OSM diredam ke abu-abu agar titik status menonjol. Pil plum "Langsung" dengan titik koral berdenyut, legenda status putih, panel aktivitas di kanan (di bawah peta pada ponsel).

## Do's and Don'ts

### Do:
- **Do** pakai pink Bupati (primary-600) untuk aksi utama dan hanya satu aksi utama per kelompok.
- **Do** tampilkan data sebagai titik bulat, dengan warna status dari `ComplaintStatus::hexColor()`.
- **Do** pisahkan bagian dengan pita latar datar atau garis plum 1px, bukan kartu.
- **Do** tulis kode tiket dalam IBM Plex Mono.
- **Do** matikan semua animasi di bawah `prefers-reduced-motion`.

### Don't:
- **Don't** pakai gradasi latar atau teks bergradasi; langit dan laut adalah pita datar.
- **Don't** pakai kuning selain untuk cincin fokus.
- **Don't** bangun hero portal pemerintah (judul kiri, kotak kanan, deretan kartu statistik); statistik ditulis sebagai satu baris fakta.
- **Don't** beri bayangan pada permukaan yang tidak melayang.
- **Don't** pakai Bricolage Grotesque untuk isi, label, atau judul item.
