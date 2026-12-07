# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Warga pelapor (utama).** Warga umum Kabupaten Jember yang melihat masalah layanan publik (jalan rusak, lampu jalan mati, sampah, layanan desa lambat). Melapor dari ponsel, sering ponsel murah dan sinyal lemah, di lokasi kejadian. Saat kebutuhan antar peran bertentangan, kebutuhan warga pelapor yang menang.
- **Pengunjung tanpa akun.** Melacak tiket dengan kode, melihat peta aduan, pengumuman, dan FAQ.
- **Petugas lapangan** (`petugas`). Mengerjakan aduan yang ditugaskan kepadanya dan mengirim bukti foto, dari ponsel di lapangan.
- **Admin kecamatan** (`admin_kecamatan`). Memproses antrian aduan di kecamatannya: menugaskan petugas, mengaudit hasil, disposisi, titik QR.
- **Admin kabupaten** (`admin_kabupaten`). Memantau semua kecamatan, menangani eskalasi, mengelola data master.

## Product Purpose

WADULIN (Wadah Aduan Digital) memindahkan pengaduan layanan publik dari loket kecamatan ke ponsel. Warga melapor dalam beberapa menit, langsung mendapat kode tiket, dan bisa memantau penanganannya tanpa menebak. Sukses berarti laporan masuk ke kecamatan yang benar, ditindaklanjuti dalam batas waktu, dan warga melihat buktinya.

## Positioning

Penanganan aduan yang bisa diawasi publik: setiap aduan punya kode tiket, batas waktu (SLA, bawaan 3 hari kerja) yang otomatis naik ke kabupaten bila terlambat, status yang hanya bisa "Selesai" lewat audit bukti foto, dan peta publik tempat warga melihat aduan bergerak tanpa nama pelapor.

## Operating Context

- Warga melapor di lokasi kejadian: ambil foto, tandai titik di peta, pilih kategori. Titik QR di fasilitas umum membuka form dengan lokasi terisi.
- Alur status: Pending → Diproses → Menunggu Verifikasi → Selesai, atau Ditolak / Dibatalkan. Eskalasi ke kabupaten bila lewat SLA. Disposisi memindahkan aduan ke kecamatan lain dan memulai ulang SLA.
- Wilayah: 31 kecamatan Kabupaten Jember. Admin kecamatan hanya melihat kecamatannya.
- Arah UX yang dipilih: mendekati one-click, sesedikit mungkin isian. Contoh yang sudah dibangun: kecamatan dan alamat terisi otomatis dari titik peta.

## Capabilities and Constraints

- Laravel 13, Blade render di server, Tailwind CSS 4, Vite. JavaScript hanya untuk peta (Leaflet + OpenStreetMap) dan QR. Tanpa framework JS, demi ponsel murah.
- Semua teks layar dan URL berbahasa Indonesia; kode berbahasa Inggris.
- Fungsi dan fitur yang ada harus dipertahankan dalam redesign.
- Batas kecamatan dari GADM 4.1 (`database/data/jember-kecamatan.geojson`) kurang presisi di pusat kota; rencana ganti ke data BIG. Alamat otomatis memakai Nominatim (batas 1 request/detik).
- Privasi: lacak tiket dan peta publik tidak menampilkan nama pelapor atau catatan internal; warga bisa menyembunyikan namanya.

## Brand Commitments

- **Status: proyek kuliah / prototipe akademik**, bukan layanan resmi Pemkab Jember. Klaim "layanan pengaduan resmi" di header sekarang tidak sesuai status ini. Keputusan terbuka: cara menampilkan konteks Pemkab tanpa mengklaim resmi.
- **Nama WADULIN** dan kepanjangan "Wadah Aduan Digital" tetap.
- **Logo Pemkab Jember** diminta tampil. File logo belum ada di repo dan harus disediakan pemilik proyek. Perlu dicek bersama status akademik di atas.
- **Warna utama pink**, mengikuti identitas Bupati Jember (Gus Fawait). Menggantikan hijau yang sekarang.

## Evidence on Hand

- Statistik, aduan terbaru, dan peta di beranda berasal dari data aplikasi sendiri (seeder saat development). Tidak ada testimoni, mitra, atau angka adopsi nyata; jangan dibuat-buat.
- Dokumentasi produk: `docs/01-gambaran-umum.md` sampai `docs/12-pembagian-modul.md`, `README.md`, `WADULIN_Rancangan_Sistem_dan_Konteks_UIUX.pdf` (belum terbaca saat init).

## Product Principles

1. Warga dulu: melapor dari ponsel harus selesai dalam beberapa tap.
2. Isi sendiri sebelum meminta: lokasi, kecamatan, dan alamat diambil dari konteks, pengguna tinggal mengoreksi.
3. Transparan tapi menjaga privasi: status, batas waktu, dan bukti terlihat; identitas pelapor tidak.
4. Ringan di perangkat murah: render di server, JavaScript seperlunya.
5. Tidak mengklaim melebihi kenyataan: prototipe tidak tampil sebagai layanan resmi.

## Accessibility & Inclusion

Tidak ada standar formal yang ditetapkan. Fondasi yang sudah ada dan harus dipertahankan: link "Langsung ke konten", fokus keyboard yang tegas, dukungan `prefers-reduced-motion`, `aria-live` di peta, menu yang tetap berfungsi tanpa JavaScript.
