---
name: WADUL GUS E
description: Layanan pengaduan resmi Pemerintah Kabupaten Jember. Situs publik bergaya hangat dan resmi, panel staf bergaya Civic Modern.
colors:
  primary-50: "#fff1f6"
  primary-100: "#ffe2ec"
  primary-200: "#ffc2d7"
  primary-500: "#e23a78"
  primary-600: "#c2185b"
  primary-700: "#9c1249"
  primary-800: "#740d37"
  maroon-900: "#6b0f2e"
  coral: "#ff4f8b"
  accent-500: "#ffcc00"
  ink-900: "#2a0f1c"
  ink-700: "#5c3a4a"
  ink-500: "#8c7380"
  ink-300: "#c9b8c1"
  surface-page: "#f7f4f6"
  surface-muted: "#fbf8fa"
  border: "#efe4ea"
  border-strong: "#dccad3"
  status-pending: "#b45309"
  status-diproses: "#1d4ed8"
  status-menunggu-verifikasi: "#7c3aed"
  status-selesai: "#15803d"
  status-ditolak: "#b91c1c"
typography:
  serif-display:
    fontFamily: "Playfair Display, Georgia, serif"
    fontWeight: 700
    use: "h1/h2 situs publik dan halaman warga; aksen italic"
  display:
    fontFamily: "Bricolage Grotesque, Public Sans, sans-serif"
    fontWeight: 700-800
    use: "judul di panel admin dan petugas"
  body:
    fontFamily: "Public Sans, system-ui, sans-serif"
  mono:
    fontFamily: "IBM Plex Mono, monospace"
    use: "kode tiket"
rounded:
  sm: "6px"
  md: "10px"
  lg: "14px"
shadows:
  card: "0 1px 2px rgb(42 15 28 / .04), 0 4px 14px -4px rgb(42 15 28 / .06)"
  primary-action: "0 6px 16px -6px rgb(116 13 55 / .40)"
  popover: "0 16px 40px -12px rgb(42 15 28 / .18)"
---

# Sistem Desain: WADUL GUS E

Sumber visual:
- Situs publik: `WADUL GUS E Civic Dashboard Collage.png` (root repo).
- Panel staf: Figma "WADULIN Redesign — Civic Modern" (`FVU0VRvDJLyVAuKXu6a2eX`), halaman Components dan Admin panel.
- Token di kode: blok `@theme` di `resources/css/app.css`. Spesifikasi: `docs/superpowers/specs/2026-12-07-wadul-guse-redesign-design.md`.

## Satu merek, dua kepadatan

- **Situs publik dan halaman warga: hangat dan resmi.** Latar gradasi pink lembut dengan gelombang pink/maroon di tepi, judul serif besar (Playfair Display) dengan aksen italic, kartu kaca (`.glass`) untuk panel yang menumpang di atas latar, tombol utama pil maroon (`.btn-maroon`). Gambar hero = peta Jember dari data 31 kecamatan, bukan foto.
- **Panel admin dan petugas: Civic Modern.** Latar `surface-page`, kartu putih (`.card`) berbayang halus, sidebar putih, judul Bricolage Grotesque, data padat, grafik Chart.js. Tanpa foto, gelombang, atau efek kaca.

Keduanya berbagi warna, logo resmi (`public/images/lambang-jember.png`), ikon (`<x-icon>`), lencana status, dan tombol.

## Warna

- **Pink** (`primary-600`) = aksi dan penanda aktif di panel. **Maroon** (`maroon-900`) = tombol utama dan judul serif di situs publik.
- **Kuning** (`accent-500`) hanya untuk cincin fokus keyboard.
- **Status** selalu sama dengan `ComplaintStatus::hexColor()`, plus latar lembut `status-*-bg` untuk lencana.
- Teks di atas kaca/pink harus lolos kontras WCAG AA.

## Komponen

`x-icon`, `x-status-badge`, `x-sla-chip`, `x-kpi-card`, `x-notification-list`, `x-account-menu`, `x-password-input`, `x-jember-map`, `x-tracking-steps`, `x-announcement-cover`, komponen panel (`x-panel.*`). Kelas dasar: `.card .card-header .card-title .card-hover .glass .btn .btn-primary .btn-maroon .btn-outline .btn-secondary .btn-ghost .btn-danger .eyebrow .title-serif .field-* .alert-* .ticket .table-base`.

## Gerak

Muncul saat discroll (`data-reveal`), angka menghitung naik (`data-count-to`), grafik tumbuh sekali saat terlihat, kartu naik 2px saat hover, kecamatan di peta hero memudar masuk berurutan, menu HP geser 200ms. Semua mati saat `prefers-reduced-motion: reduce`.

## Aturan

- Logo resmi tidak digambar ulang dan hanya diletakkan di permukaan terang.
- Kode tiket selalu IBM Plex Mono.
- Tidak ada foto buatan AI tentang tempat nyata.
- Tidak ada scroll horizontal di lebar 360px.
