@php
    $user = auth()->user();
    $panel = $user->role->panelPrefix();
    $groups = [
        'Utama' => array_values(array_filter([
            ['route' => "$panel.dashboard", 'active' => "$panel.dashboard", 'label' => 'Dashboard', 'icon' => 'dashboard'],
            ['route' => "$panel.pengaduan.index", 'active' => "$panel.pengaduan.*", 'label' => $user->isAdminKabupaten() ? 'Semua pengaduan' : 'Antrian pengaduan', 'icon' => 'inbox', 'count' => $navCounts['pengaduan']],
            $user->isAdminKabupaten() ? ['route' => 'kabupaten.eskalasi', 'active' => 'kabupaten.eskalasi', 'label' => 'Eskalasi', 'icon' => 'alert', 'count' => $navCounts['eskalasi']] : null,
            ['route' => "$panel.peta", 'active' => "$panel.peta", 'label' => 'Peta langsung', 'icon' => 'map'],
            ['route' => "$panel.qr.index", 'active' => "$panel.qr.*", 'label' => 'Titik QR', 'icon' => 'qr'],
        ])),
    ];
    if ($user->isAdminKabupaten()) {
        $groups['Kelola'] = [
            ['route' => 'kabupaten.kategori.index', 'active' => 'kabupaten.kategori.*', 'label' => 'Kategori', 'icon' => 'tag'],
            ['route' => 'kabupaten.petugas.index', 'active' => 'kabupaten.petugas.*', 'label' => 'Petugas', 'icon' => 'users'],
            ['route' => 'kabupaten.pengumuman.index', 'active' => 'kabupaten.pengumuman.*', 'label' => 'Pengumuman', 'icon' => 'megaphone'],
            ['route' => 'kabupaten.faq.index', 'active' => 'kabupaten.faq.*', 'label' => 'FAQ', 'icon' => 'help'],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/lambang-jember.png') }}">
    <title>@yield('title', 'Panel') · WADUL GUS E</title>
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface-page font-sans antialiased [&_h1]:font-display">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-[2000] focus:bg-accent-500 focus:px-3 focus:py-2 focus:font-semibold">Langsung ke konten</a>
    <div class="lg:flex">
        <x-panel.sidebar :user="$user" :home-route="$panel.'.dashboard'" :groups="$groups"
                         :subtitle="$user->isAdminKabupaten() ? 'Panel Pemkab Jember' : 'Panel Kec. '.$user->district?->name" />

        <div class="min-w-0 flex-1">
            <x-panel.topbar :user="$user" :search-route="$panel.'.pengaduan.index'" :notification-route="$panel.'.dashboard'" />

            <main id="konten" class="px-4 py-6 sm:px-8 sm:py-8">
                @if (session('success'))
                    <p class="alert-success mb-5" role="status">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <div class="alert-error mb-5" role="alert">
                        <p class="font-semibold">Periksa kembali isian:</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
