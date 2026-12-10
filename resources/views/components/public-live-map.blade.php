@props(['mapClass' => 'h-[520px]', 'scrollZoom' => false, 'filters' => null])

@php
    $legend = [
        ['pending', 'Menunggu', \App\Enums\ComplaintStatus::Pending],
        ['diproses', 'Ditangani', \App\Enums\ComplaintStatus::Diproses],
        ['menunggu_verifikasi', 'Verifikasi', \App\Enums\ComplaintStatus::MenungguVerifikasi],
        ['selesai', 'Selesai', \App\Enums\ComplaintStatus::Selesai],
    ];
@endphp

@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endpush
@endonce

<div data-live-map data-mode="public" data-feed-url="{{ route('peta.data') }}" @if ($scrollZoom) data-scroll-zoom @endif
     {{ $attributes->merge(['class' => 'relative isolate']) }}>
    {{ $filters }}
    <div class="relative overflow-hidden rounded-lg border border-border bg-map-water shadow-card {{ $mapClass }}">
        <div data-live-map-canvas class="absolute inset-0 bg-map-water" role="region" aria-label="Peta aduan Kabupaten Jember"></div>

        <div class="pointer-events-none absolute left-3 top-3 z-[500] flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-full bg-maroon-900 px-3 py-1.5 text-xs font-semibold text-white" role="status">
                <span class="live-dot" aria-hidden="true"></span>
                <span data-live-status>Memuat…</span>
            </span>
            <span class="hidden items-center gap-3 rounded-full border border-border bg-white/95 px-3 py-1.5 text-xs shadow-sm sm:inline-flex">
                @foreach ($legend as [$key, $label, $status])
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full" style="background: {{ $status->hexColor() }}"></span>
                        <span class="font-semibold">{{ $label }}</span>
                        <span class="font-mono text-ink-700" data-live-count="{{ $key }}">–</span>
                    </span>
                @endforeach
            </span>
        </div>

        {{ $slot }}

        <noscript>
            <p class="absolute inset-0 z-[500] grid place-items-center bg-white/90 p-6 text-center text-sm">Aktifkan JavaScript untuk melihat peta. Status aduan tetap bisa dicek lewat <a href="{{ route('lacak') }}" class="link">Lacak tiket</a>.</p>
        </noscript>
    </div>

    <aside class="mt-3 overflow-hidden rounded-md border border-border bg-white/95 shadow-card lg:absolute lg:right-3 lg:top-3 lg:z-[500] lg:mt-0 lg:w-80 lg:backdrop-blur" aria-labelledby="aktivitas-peta">
        <div class="flex items-baseline justify-between gap-3 border-b border-border px-4 py-3">
            <h3 id="aktivitas-peta" class="font-mono text-[11px] font-semibold uppercase tracking-wider text-primary-700">Baru saja</h3>
            <span class="font-mono text-[11px] text-ink-700" data-live-updated></span>
        </div>
        <ol data-live-feed data-lenis-prevent aria-live="polite" class="max-h-80 overflow-y-auto max-lg:[&>li:nth-child(n+4)]:hidden">
            <li class="px-4 py-6 text-center text-sm text-ink-700">Memuat aktivitas…</li>
        </ol>
    </aside>
</div>

