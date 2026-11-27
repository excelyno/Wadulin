@extends('layouts.app')

@section('title', 'Peta Pengaduan · WADULIN')

@section('content')
    <div class="container-page py-10">
        <p class="font-mono text-xs font-semibold uppercase tracking-wider text-primary-700">Peta aduan · langsung</p>
        <h1 class="mt-2 text-3xl font-extrabold">Peta aduan</h1>
        <p class="mt-2 max-w-2xl text-ink-700">Setiap titik adalah aduan warga di Kabupaten Jember. Warnanya berubah saat petugas menindaklanjuti. Nama pelapor tidak ditampilkan dan lokasi dibulatkan sampai tingkat jalan. Klik titik untuk melihat perkembangannya.</p>

        <x-public-live-map class="mt-6" map-class="h-[70vh] min-h-[460px]" scroll-zoom />
    </div>
@endsection
