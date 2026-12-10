@php
    $user = auth()->user();
    $isCitizen = $user?->role === \App\Enums\UserRole::Masyarakat;

    $reportMenu = array_values(array_filter([
        \Illuminate\Support\Facades\Gate::allows('create-complaint') ? ['route' => 'pengaduan.create', 'label' => 'Buat pengaduan', 'icon' => 'send', 'hint' => 'Lapor dalam beberapa menit'] : null,
        $isCitizen ? ['route' => 'pengaduan.index', 'label' => 'Pengaduan saya', 'icon' => 'inbox', 'hint' => 'Semua laporan yang kamu kirim'] : null,
        $isCitizen ? ['route' => 'dashboard', 'label' => 'Dashboard warga', 'icon' => 'dashboard', 'hint' => 'Ringkasan dan notifikasi'] : null,
    ]));
    $infoMenu = [
        ['route' => 'pengumuman.index', 'label' => 'Pengumuman', 'icon' => 'megaphone', 'hint' => 'Kabar resmi Pemkab Jember'],
        ['route' => 'faq', 'label' => 'Bantuan & FAQ', 'icon' => 'help', 'hint' => 'Pertanyaan yang sering diajukan'],
    ];
    $navItems = [
        ['label' => 'Beranda', 'route' => 'beranda', 'active' => ['beranda']],
        ['label' => 'Pengaduan', 'route' => 'pengaduan.create', 'active' => ['pengaduan.*']],
        ['label' => 'Lacak Tiket', 'route' => 'lacak', 'active' => ['lacak']],
        ['label' => 'Statistik', 'route' => 'peta', 'active' => ['peta']],
        ['label' => 'Informasi', 'key' => 'informasi', 'children' => $infoMenu, 'active' => ['pengumuman.*', 'faq']],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="WADULIN — layanan pengaduan resmi Pemerintah Kabupaten Jember. Laporkan masalah layanan publik dan pantau penanganannya.">
    <meta name="theme-color" content="#6b0f2e">
    <link rel="icon" type="image/png" href="{{ asset('images/lambang-jember.png') }}">
    <title>@yield('title', config('app.name'))</title>
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative isolate flex min-h-screen flex-col overflow-x-clip bg-[linear-gradient(180deg,#fff8fb_0%,#fdf0f5_40%,#fbe7ef_100%)]">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-[2000] focus:bg-accent-500 focus:px-3 focus:py-2 focus:font-semibold">Langsung ke konten</a>
    <x-site-wave />

    @if ($user?->role->isOfficer())
        {{-- Staf boleh melihat situs publik seperti warga, tapi selalu tahu jalan pulang ke panelnya. --}}
        <div class="bg-maroon-900 text-sm text-white" role="note">
            <div class="container-page flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
                <span>Kamu masuk sebagai <strong>{{ $user->role->label() }}</strong>. Ini tampilan situs publik untuk warga.</span>
                <a href="{{ route($user->role->homeRoute()) }}" class="font-semibold underline underline-offset-4">Kembali ke panel →</a>
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-[1200] border-b border-white/70 bg-white/80 backdrop-blur-md">
        <div class="container-page flex h-[72px] items-center justify-between gap-4">
            <a href="{{ route('beranda') }}" class="flex shrink-0 items-center gap-3">
                <img src="{{ asset('images/lambang-jember.png') }}" alt="Lambang Kabupaten Jember" width="44" height="44" class="size-11 object-contain">
                <span class="leading-tight">
                    <span class="block font-display text-lg font-extrabold tracking-tight text-maroon-900">WADULIN</span>
                    <span class="block text-xs font-medium text-ink-700">Kabupaten Jember</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Menu utama">
                @foreach ($navItems as $item)
                    @php $isActive = request()->routeIs(...$item['active']); @endphp
                    {{-- DEBUG: remove after fix --}}
                    {{-- {{ $item['label'] }}: {{ request()->route()?->getName() }} | active: {{ $isActive ? 'yes' : 'no' }} --}}
                    @if (isset($item['children']))
                        <details class="group relative" data-dropdown data-menu="{{ $item['key'] }}">
                            <summary @class([
                                'flex cursor-pointer list-none items-center gap-1 rounded-sm px-3 py-2 text-sm font-semibold transition-colors [&::-webkit-details-marker]:hidden',
                                'text-maroon-900' => $isActive,
                                'text-ink-700 hover:text-maroon-900' => ! $isActive,
                            ])>
                                {{ $item['label'] }}
                                <x-icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" />
                                @if ($isActive)<span class="absolute inset-x-3 -bottom-[15px] h-0.5 rounded-full bg-primary-600"></span>@endif
                            </summary>
                            <div class="absolute top-full left-0 mt-3 w-72 origin-top-left rounded-md border border-border bg-white p-2 shadow-popover">
                                @foreach ($item['children'] as $child)
                                    <a href="{{ route($child['route']) }}" class="flex items-start gap-3 rounded-sm p-2.5 transition-colors hover:bg-primary-50">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-sm bg-primary-50 text-primary-700"><x-icon :name="$child['icon']" class="size-4" /></span>
                                        <span>
                                            <span class="block text-sm font-semibold text-ink-900">{{ $child['label'] }}</span>
                                            <span class="block text-xs text-ink-500">{{ $child['hint'] }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                           @class([
                               'relative rounded-sm px-3 py-2 text-sm font-semibold transition-colors',
                               'text-maroon-900' => $isActive,
                               'text-ink-700 hover:text-maroon-900' => ! $isActive,
                           ])>
                            {{ $item['label'] }}
                            @if ($isActive)<span class="absolute inset-x-3 -bottom-[15px] h-0.5 rounded-full bg-primary-600"></span>@endif
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                @auth
                    <x-account-menu :user="$user" on-public-site />
                @else
                    <a href="{{ route('login') }}" class="btn btn-maroon"><x-icon name="user" class="size-4" />Masuk / Daftar</a>
                @endauth
            </div>

            <details class="lg:hidden" data-dropdown data-mobile-nav>
                <summary class="grid size-11 cursor-pointer list-none place-items-center rounded-sm border border-border bg-white text-ink-900 [&::-webkit-details-marker]:hidden" aria-label="Buka menu">
                    <x-icon name="menu" class="size-5" />
                </summary>
                <div class="fixed inset-x-0 top-[72px] max-h-[calc(100svh-72px)] overflow-y-auto border-b border-border bg-white shadow-popover">
                    <nav class="container-page flex flex-col gap-1 py-4" aria-label="Menu utama">
                        @foreach ($navItems as $item)
                            @if (isset($item['children']))
                                <p class="px-2 pt-3 pb-1 text-[11px] font-bold tracking-[0.06em] text-ink-500 uppercase">{{ $item['label'] }}</p>
                                @foreach ($item['children'] as $child)
                                    <a href="{{ route($child['route']) }}" class="flex items-center gap-3 rounded-sm px-2 py-2.5 text-sm font-semibold text-ink-900 hover:bg-primary-50">
                                        <x-icon :name="$child['icon']" class="size-4 text-primary-700" />{{ $child['label'] }}
                                    </a>
                                @endforeach
                            @else
                                <a href="{{ route($item['route']) }}" class="rounded-sm px-2 py-2.5 text-sm font-semibold text-ink-900 hover:bg-primary-50">{{ $item['label'] }}</a>
                            @endif
                        @endforeach
                        <div class="mt-3 border-t border-border pt-4">
                            @auth
                                <x-account-menu :user="$user" on-public-site />
                            @else
                                <a href="{{ route('login') }}" class="btn btn-maroon w-full"><x-icon name="user" class="size-4" />Masuk / Daftar</a>
                            @endauth
                        </div>
                    </nav>
                </div>
            </details>
        </div>
    </header>

    @if (session('success') || session('error'))
        <div class="container-page mt-5">
            @if (session('success'))
                <p class="alert-success" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="alert-error" role="alert">{{ session('error') }}</p>
            @endif
        </div>
    @endif

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-20 bg-maroon-900 text-white/80">
        <div class="container-page grid gap-10 py-12 text-sm sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
            <div>
                <div class="flex items-center gap-3">
                    <span class="grid size-12 place-items-center rounded-full bg-white p-1.5"><img src="{{ asset('images/lambang-jember.png') }}" alt="" class="size-full object-contain"></span>
                    <span class="leading-tight">
                        <span class="block font-display text-lg font-extrabold text-white">WADULIN</span>
                        <span class="block text-xs">Pemerintah Kabupaten Jember</span>
                    </span>
                </div>
                <p class="mt-4 max-w-sm">Layanan pengaduan resmi Pemerintah Kabupaten Jember. Setiap aduan ditangani petugas kecamatan dalam {{ config('wadulin.sla_working_days') }} hari kerja.</p>
            </div>
            <div>
                <p class="font-semibold text-white">Layanan</p>
                <ul class="mt-3 space-y-2">
                    @can('create-complaint')
                        <li><a href="{{ route('pengaduan.create') }}" class="hover:text-white hover:underline">Buat pengaduan</a></li>
                    @endcan
                    <li><a href="{{ route('lacak') }}" class="hover:text-white hover:underline">Lacak tiket</a></li>
                    <li><a href="{{ route('peta') }}" class="hover:text-white hover:underline">Peta &amp; statistik</a></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white">Informasi</p>
                <ul class="mt-3 space-y-2">
                    <li><a href="{{ route('pengumuman.index') }}" class="hover:text-white hover:underline">Pengumuman</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-white hover:underline">Bantuan &amp; FAQ</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="container-page py-4 text-xs">&copy; {{ date('Y') }} Pemerintah Kabupaten Jember</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

