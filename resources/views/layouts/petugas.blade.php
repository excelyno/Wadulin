@php
    $user = auth()->user();
    $menu = [
        ['route' => 'petugas.beranda', 'active' => 'petugas.beranda', 'label' => 'Beranda', 'icon' => 'dashboard'],
        ['route' => 'petugas.tugas.index', 'active' => 'petugas.tugas.*', 'label' => 'Tugas saya', 'icon' => 'clipboard', 'count' => $navCounts['tugas']],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/lambang-jember.png') }}">
    <title>@yield('title', 'Petugas') · WADUL GUS E</title>
    {{-- Panel petugas dipakai di lapangan lewat ponsel: satu kolom, menu bawah di HP. --}}
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface-page font-sans antialiased [&_h1]:font-display">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-[2000] focus:bg-accent-500 focus:px-3 focus:py-2 focus:font-semibold">Langsung ke konten</a>
    <div class="lg:flex">
        <x-panel.sidebar :user="$user" home-route="petugas.beranda" :groups="['Lapangan' => $menu]"
                         :subtitle="'Petugas Lapangan'.($user->district ? ' · Kec. '.$user->district->name : '')" />

        <div class="min-w-0 flex-1">
            <x-panel.topbar :user="$user" notification-route="petugas.beranda" />

            <main id="konten" class="mx-auto w-full max-w-3xl px-4 py-5 pb-24 sm:py-8 lg:pb-8">
                @if (session('success'))
                    <p class="alert-success mb-4" role="status">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <div class="alert-error mb-4" role="alert">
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

    <nav class="fixed inset-x-0 bottom-0 z-[1100] grid grid-cols-2 border-t border-border bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Menu petugas">
        @foreach ($menu as $item)
            @php $isActive = request()->routeIs($item['active']); @endphp
            <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
               @class(['relative flex flex-col items-center gap-0.5 py-2.5 text-xs font-semibold', 'text-primary-700' => $isActive, 'text-ink-500' => ! $isActive])>
                <x-icon :name="$item['icon']" />
                {{ $item['label'] }}
                @if (isset($item['count']) && $item['count'] > 0)
                    <span class="absolute top-1.5 left-1/2 ml-2 rounded-full bg-primary-600 px-1.5 text-[10px] text-white">{{ $item['count'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @stack('scripts')
</body>
</html>
