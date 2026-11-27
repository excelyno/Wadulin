@php
    $user = auth()->user();
    $menu = [
        ['route' => 'petugas.beranda', 'active' => 'petugas.beranda', 'label' => 'Beranda'],
        ['route' => 'petugas.tugas.index', 'active' => 'petugas.tugas.*', 'label' => 'Tugas saya'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Petugas') · WADULIN</title>
    {{-- Panel petugas dipakai di lapangan lewat ponsel, jadi dibuat ringkas satu kolom. --}}
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col antialiased">
    <header class="border-b-4 border-primary-600 bg-white">
        <div class="mx-auto w-full max-w-3xl px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('petugas.beranda') }}" class="min-w-0">
                    <span class="block text-base font-extrabold text-ink-900">WADULIN</span>
                    <span class="block truncate text-xs text-ink-700">
                        Petugas Lapangan{{ $user->district ? ' · Kec. '.$user->district->name : '' }}
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-secondary px-3 py-1.5 text-sm">Keluar</button>
                </form>
            </div>

            <nav class="mt-3 flex gap-1 overflow-x-auto" aria-label="Menu petugas">
                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium',
                           'bg-primary-600 text-white' => request()->routeIs($item['active']),
                           'text-ink-700 hover:bg-paper' => ! request()->routeIs($item['active']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-3xl flex-1 px-4 py-5">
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

    <footer class="border-t border-line bg-white">
        <p class="mx-auto w-full max-w-3xl px-4 py-3 text-xs text-ink-700">
            Panel petugas lapangan · {{ $user->name }}
        </p>
    </footer>

    @stack('scripts')
</body>
</html>
