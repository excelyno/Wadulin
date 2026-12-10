@extends('layouts.admin')

@section('title', 'Peta langsung')

@php
    $user = auth()->user();
    $panel = $user->role->panelPrefix();
    $statusFilters = [
        \App\Enums\ComplaintStatus::Pending,
        \App\Enums\ComplaintStatus::Diproses,
        \App\Enums\ComplaintStatus::Selesai,
        \App\Enums\ComplaintStatus::Ditolak,
    ];
    $stats = [
        ['today', 'Baru hari ini', 'text-ink-900'],
        ['active', 'Aktif', 'text-ink-900'],
        ['overdue', 'Melewati SLA', 'text-red-700'],
        ['escalated', 'Tereskalasi', 'text-violet-700'],
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div data-live-map data-mode="admin" data-feed-url="{{ route("$panel.peta.data") }}" data-scroll-zoom
         @unless ($user->isAdminKabupaten()) data-fit-bounds @endunless>
        <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 sm:text-3xl">Peta langsung</h1>
                <p class="mt-1 text-sm text-ink-700">
                    {{ $user->isAdminKabupaten() ? 'Semua aduan aktif di Kabupaten Jember.' : 'Aduan aktif di Kecamatan '.$user->district?->name.'.' }}
                    Peta diperbarui otomatis.
                </p>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-800" role="status">
                <span class="live-dot" aria-hidden="true"></span>
                <span data-live-status>Memuat…</span>
                <span class="font-normal text-ink-700" data-live-updated></span>
            </span>
        </div>

        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-line bg-line lg:grid-cols-4">
            @foreach ($stats as [$key, $label, $color])
                <div class="bg-white px-4 py-3">
                    <dt class="text-xs text-ink-700">{{ $label }}</dt>
                    <dd class="mt-0.5 text-2xl font-extrabold {{ $color }}" data-live-count="{{ $key }}">–</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-4 flex flex-wrap items-center gap-2" role="toolbar" aria-label="Saring peta">
            @foreach ($statusFilters as $status)
                <button type="button" data-status-toggle="{{ $status->value }}" aria-pressed="{{ $status === \App\Enums\ComplaintStatus::Ditolak ? 'false' : 'true' }}"
                        class="inline-flex items-center gap-2 rounded-full border border-dashed border-line px-3 py-1.5 text-sm font-semibold text-ink-700 aria-pressed:border-solid aria-pressed:border-ink-900/25 aria-pressed:bg-white aria-pressed:text-ink-900">
                    <span class="h-2 w-2 rounded-full" style="background: {{ $status->hexColor() }}"></span>
                    {{ $status->label() }}
                </button>
            @endforeach

            <span class="mx-1 hidden h-6 w-px bg-line sm:block" aria-hidden="true"></span>

            <div class="inline-flex rounded-full border border-line bg-white p-0.5" role="group" aria-label="Rentang aduan selesai">
                @foreach (['24jam' => '24 jam', '7hari' => '7 hari', '30hari' => '30 hari'] as $range => $label)
                    <button type="button" data-range="{{ $range }}" aria-pressed="{{ $range === '7hari' ? 'true' : 'false' }}"
                            class="rounded-full px-3 py-1 text-sm font-semibold text-ink-700 aria-pressed:bg-ink-900 aria-pressed:text-white">{{ $label }}</button>
                @endforeach
            </div>

            <label class="sr-only" for="filter-kategori">Kategori</label>
            <select id="filter-kategori" data-category-filter class="rounded-full border border-line bg-white px-3 py-1.5 text-sm font-semibold">
                <option value="">Semua kategori</option>
            </select>

            <label class="inline-flex items-center gap-2 text-sm font-semibold text-ink-900">
                <input type="checkbox" data-overdue-filter class="h-4 w-4 accent-red-700">
                Hanya lewat SLA
            </label>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-[1fr_360px]">
            <div class="relative isolate overflow-hidden rounded-md border border-line bg-map-water">
                <div data-live-map-canvas class="h-[calc(100vh-19rem)] min-h-[480px] bg-map-water" role="region" aria-label="Peta aduan"></div>
                <p class="pointer-events-none absolute left-3 top-3 z-[500] rounded-full border border-line bg-white/95 px-3 py-1 text-xs text-ink-700 shadow-sm">
                    Garis ungu = tereskalasi · garis merah = lewat SLA
                </p>
            </div>

            <div class="flex flex-col gap-4">
                <section data-live-detail class="panel p-5" aria-live="polite" aria-label="Detail aduan terpilih">
                    <div data-live-detail-empty class="py-6 text-center">
                        <p class="font-semibold">Pilih titik di peta</p>
                        <p class="mt-1 text-sm text-ink-700">Detail aduan, foto dan batas SLA muncul di sini.</p>
                    </div>
                    <div data-live-detail-body hidden></div>
                </section>

                <section class="panel overflow-hidden" aria-labelledby="aktivitas-terbaru">
                    <h2 id="aktivitas-terbaru" class="border-b border-line px-4 py-3 font-mono text-[11px] font-semibold uppercase tracking-wider text-primary-700">Aktivitas terbaru</h2>
                    <ol data-live-feed class="max-h-96 overflow-y-auto">
                        <li class="px-4 py-6 text-center text-sm text-ink-700">Memuat aktivitas…</li>
                    </ol>
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

