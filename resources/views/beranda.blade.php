@extends('layouts.app')

@section('title', 'WADUL GUS E · Layanan Pengaduan Kabupaten Jember')

@php
    $slaDays = config('wadulin.sla_working_days');
    $number = fn(int $value): string => number_format($value, 0, ',', '.');
    $stages = [
        'pending' => ['Masuk', $stats['pending']],
        'diproses' => ['Ditangani', $stats['diproses']],
        'menunggu_verifikasi' => ['Verifikasi', $stats['menunggu_verifikasi']],
        'selesai' => ['Selesai', $stats['selesai']],
    ];
    $stageIndex = array_flip(array_keys($stages));
    $steps = [
        [
            'tab' => 'Tandai titik & foto',
            'chip' => 'Sekitar 2 menit',
            'title' => 'Pilih kategori, tandai lokasinya di peta, lalu unggah foto.',
            'body' =>
                'Geser pin di peta atau pakai lokasi ponselmu. Kecamatan dan nama jalan terisi sendiri, jadi laporanmu langsung sampai ke petugas yang tepat.',
            'preview_label' => 'Pin lokasi',
            'preview_main' => 'Titik di peta, alamat terisi otomatis',
            'preview_sub' => '1–3 foto · kategori sesuai masalah',
        ],
        [
            'tab' => 'Simpan kode tiket',
            'chip' => 'Langsung, tanpa login',
            'title' => 'Kamu langsung dapat kode tiket untuk memantau kapan saja.',
            'body' =>
                'Begitu laporan terkirim, kode tiket muncul di layar. Simpan kodenya, lalu cek perkembangannya dari beranda ini.',
            'preview_label' => 'Kode tiket',
            'preview_main' => 'WDL-' . now()->year . '-000123',
            'preview_sub' => 'Bisa dilacak tanpa membuat akun',
        ],
        [
            'tab' => 'Petugas bergerak',
            'chip' => 'Maks. ' . $slaDays . ' hari kerja',
            'title' => 'Petugas kecamatan menindaklanjuti sebelum batas waktunya.',
            'body' =>
                'Setiap aduan punya tenggat ' .
                $slaDays .
                ' hari kerja. Kalau lewat, aduan otomatis dipantau langsung oleh kabupaten.',
            'preview_label' => 'Progres petugas',
            'preview_main' => 'Petugas sedang menangani',
            'preview_sub' => 'Status berubah setiap ada tindak lanjut',
        ],
        [
            'tab' => 'Lihat hasil & nilai',
            'chip' => 'Giliran kamu',
            'title' => 'Lihat foto hasil penanganan, lalu beri nilai 1–5.',
            'body' =>
                'Setelah selesai, petugas mengunggah foto buktinya. Penilaianmu membantu kabupaten tahu mana layanan yang sudah baik.',
            'preview_label' => 'Bukti selesai',
            'preview_main' => 'Selesai dan sudah kamu nilai',
            'preview_sub' => 'Foto sebelum dan sesudah tersimpan',
        ],
    ];
@endphp

@section('content')
    {{-- 1. Hero: ajakan resmi di kiri, peta 31 kecamatan + kartu lacak di kanan. --}}
    <section data-hero class="relative" aria-labelledby="judul-beranda">
        <div class="container-page grid items-center gap-12 pt-10 pb-14 lg:grid-cols-[1.05fr_1fr] lg:pt-16 lg:pb-20">
            <div data-hero-content>
                <p data-reveal class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-maroon-900 shadow-card">
                    <x-icon name="check-circle" class="size-4 text-primary-600" />
                    Layanan Pengaduan Resmi · Pemerintah Kabupaten Jember
                </p>
                <h1 id="judul-beranda" data-reveal style="--reveal-delay: .08s"
                    class="title-serif mt-6 max-w-[15ch] text-[clamp(2.5rem,5.6vw,4.4rem)] leading-[1.04] text-balance">
                    Jember yang lebih baik, <em class="text-primary-600">dimulai dari suaramu.</em>
                </h1>
                <p data-reveal style="--reveal-delay: .16s" class="mt-5 max-w-[50ch] text-lg leading-8 text-pretty text-ink-700">
                    Laporkan jalan rusak, lampu padam, sampah, atau layanan yang lambat. Tandai titiknya, kirim foto, dan pantau
                    penanganannya sampai selesai dalam {{ $slaDays }} hari kerja.
                </p>
                <div data-reveal style="--reveal-delay: .24s" class="mt-8 flex flex-wrap gap-3">
                    @can('create-complaint')
                        <a href="{{ route('pengaduan.create') }}" class="btn btn-maroon group px-6 py-3 text-base">
                            <x-icon name="send" class="size-4" />Buat Pengaduan
                            <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                        </a>
                    @else
                        <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-maroon px-6 py-3 text-base">Buka panel</a>
                    @endcan
                    <a href="{{ route('lacak') }}" class="btn btn-outline px-6 py-3 text-base"><x-icon name="search" class="size-4" />Lacak Tiket</a>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div data-hero-parallax="14" class="relative">
                    <x-jember-map :counts="$stats['district_counts']" class="drop-shadow-[0_24px_40px_rgb(116_13_55/0.18)]" />
                    <div class="absolute top-2 right-2 flex items-center gap-2 rounded-full bg-white/85 px-3 py-1 text-[11px] font-semibold text-ink-700 shadow-card backdrop-blur">
                        <span class="live-dot" aria-hidden="true"></span>{{ $stats['districts'] }} kecamatan · makin pekat makin banyak aduan
                    </div>
                </div>
                <form method="GET" action="{{ route('lacak') }}" data-reveal style="--reveal-delay: .3s"
                      class="glass relative -mt-10 mx-3 rounded-lg p-5 sm:mx-8">
                    <p class="flex items-center gap-2 font-semibold text-maroon-900"><x-icon name="search" class="size-4" />Lacak Pengaduan Anda</p>
                    <div class="mt-3 flex gap-2">
                        <label for="kode" class="sr-only">Kode tiket aduan</label>
                        <input id="kode" name="kode" required placeholder="Contoh: WDL-{{ now()->year }}-000123"
                               class="field-input mt-0 min-w-0 flex-1 font-mono uppercase">
                        <button class="btn btn-maroon shrink-0">Lacak</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bar statistik: angka nyata dari data aplikasi. --}}
        <div class="container-page pb-6">
            <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-border bg-border shadow-card lg:grid-cols-4">
                @foreach ([
                    ['Total Aduan', $stats['total'], 'inbox', 'total'],
                    ['Selesai', $stats['selesai'], 'check-circle', 'selesai'],
                    ['Sedang Diproses', $stats['diproses'] + $stats['menunggu_verifikasi'], 'clock', 'diproses'],
                ] as [$label, $count, $icon, $key])
                    <div class="flex items-center gap-4 bg-white p-5" data-reveal style="--reveal-delay: {{ $loop->index * .06 }}s">
                        <span class="grid size-11 shrink-0 place-items-center rounded-md bg-primary-50 text-primary-700"><x-icon :name="$icon" /></span>
                        <div>
                            <dt class="text-xs font-semibold text-ink-500 uppercase tracking-[0.06em]">{{ $label }}</dt>
                            <dd class="font-display text-2xl font-extrabold text-ink-900 tabular-nums" data-stat="{{ $key }}" data-count-to="{{ $count }}">{{ $number($count) }}</dd>
                        </div>
                    </div>
                @endforeach
                <div class="flex items-center gap-4 bg-white p-5" data-reveal style="--reveal-delay: .18s">
                    <span class="grid size-11 shrink-0 place-items-center rounded-md bg-primary-50 text-primary-700"><x-icon name="trending-up" /></span>
                    <div>
                        <dt class="text-xs font-semibold text-ink-500 uppercase tracking-[0.06em]">Tingkat Ketepatan</dt>
                        <dd class="font-display text-2xl font-extrabold text-ink-900 tabular-nums" data-stat="ketepatan">{{ $stats['within_sla_percentage'] === null ? '—' : $stats['within_sla_percentage'].'%' }}</dd>
                    </div>
                </div>
            </dl>
        </div>
    </section>

    {{-- 2. Pita berjalan: aduan terbaru lewat terus seperti papan stasiun. --}}
    @if ($recentComplaints->isNotEmpty())
        <div class="ticker group relative overflow-hidden bg-maroon-900 py-3 text-sm text-white" role="region" aria-label="Aduan terbaru berjalan">
            <div class="ticker-track flex w-max gap-10 group-hover:[animation-play-state:paused]">
                @foreach ([false, true] as $isCopy)
                    <ul class="flex shrink-0 gap-10" @if ($isCopy) aria-hidden="true" @endif>
                        @foreach ($recentComplaints as $complaint)
                            <li class="flex items-center gap-2.5 whitespace-nowrap">
                                <span class="h-2 w-2 rounded-full" style="background: {{ $complaint->status->hexColor() }}" aria-hidden="true"></span>
                                <span class="font-mono text-xs text-white/60">{{ $complaint->ticket_code }}</span>
                                <span class="font-semibold">{{ $complaint->title }}</span>
                                <span class="text-white/60">Kec. {{ $complaint->district->name }} · {{ $complaint->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 3. Arus aduan: setiap partikel adalah aduan nyata yang mengalir sampai tahapnya sekarang. --}}
    @php
        // Empat segmen kurva kongruen, jadi tiap simpul tahap tepat di 0, 1/3, 2/3, dan 1 panjang lintasan.
        $flowPath = 'M80 200 C253 200 253 110 427 110 C600 110 600 200 773 200 C947 200 947 110 1120 110';
        $flowNodes = [[80, 200], [427, 110], [773, 200], [1120, 110]];
        $flowCycle = 9;
    @endphp
    <section class="flow-section relative overflow-hidden" aria-labelledby="judul-arus">
        <div class="container-page pt-14 sm:pt-16">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between" data-reveal>
                <div class="max-w-xl">
                    <p class="eyebrow">Arus aduan · {{ $horizon->count() }} terbaru</p>
                    <h2 id="judul-arus" class="title-serif mt-2 text-3xl text-balance sm:text-4xl">Setiap titik ini laporan warga yang sedang jalan.</h2>
                </div>
                <p class="max-w-sm text-sm text-ink-700">Pink masih ditangani, plum sudah selesai, cincin merah lewat batas waktu. Klik titiknya untuk terbang ke lokasinya di peta.</p>
            </div>
        </div>

        <div class="container-page" data-horizon-map="#peta-beranda">
            <svg viewBox="0 0 1200 300" class="flow-svg card mt-6 h-auto w-full overflow-visible p-4" role="group" aria-label="Arus aduan dari Masuk sampai Selesai">
                <path id="arus-lintasan" d="{{ $flowPath }}" fill="none" stroke="var(--color-primary-100)" stroke-width="34" stroke-linecap="round" class="flow-ribbon" pathLength="1" />
                <path d="{{ $flowPath }}" fill="none" stroke="var(--color-ink-900)" stroke-opacity="0.35" stroke-width="1.5" class="flow-dash" />

                @foreach ($flowNodes as $index => [$nodeX, $nodeY])
                    @php [$label, $count] = array_values($stages)[$index]; @endphp
                    <g class="flow-node" style="--node-delay: {{ $index * 0.6 }}s">
                        <circle cx="{{ $nodeX }}" cy="{{ $nodeY }}" r="24" fill="none" stroke="var(--color-primary-600)" stroke-width="1.5" class="flow-node-ping" />
                        <circle cx="{{ $nodeX }}" cy="{{ $nodeY }}" r="22" fill="white" stroke="var(--color-ink-900)" stroke-width="1.5" />
                        <text x="{{ $nodeX }}" y="{{ $nodeY + 5 }}" text-anchor="middle" class="fill-ink-900 font-mono text-[13px] font-semibold">0{{ $index + 1 }}</text>
                        <text x="{{ $nodeX }}" y="{{ $nodeY + 56 }}" text-anchor="middle" class="fill-ink-900 text-[17px] font-bold">{{ $label }}</text>
                        <text x="{{ $nodeX }}" y="{{ $nodeY + 78 }}" text-anchor="middle" class="fill-ink-700 font-mono text-[14px]" data-count-to="{{ $count }}">{{ $number($count) }}</text>
                    </g>
                @endforeach

                @foreach ($horizon as $complaint)
                    @php
                        $stage = $complaint->status->value;
                        $stop = round($stageIndex[$stage] / 3, 4);
                        $travel = round(0.12 + $stageIndex[$stage] * 0.24, 3);
                        $offsetY = (crc32($complaint->ticket_code) % 37) - 18;
                        $begin = round($loop->index * ($flowCycle / max(1, $horizon->count())), 2);
                        $isOverdue = in_array($complaint->status, \App\Enums\ComplaintStatus::open(), true) && $complaint->due_at?->isPast();
                    @endphp
                    <g data-horizon-point data-stage="{{ $stage }}" @if ($isOverdue) data-overdue @endif data-ticket="{{ $complaint->ticket_code }}"
                       class="flow-particle" role="button" tabindex="0" aria-label="{{ $complaint->ticket_code }}: {{ $complaint->title }}. Lihat di peta"
                       transform="translate(0 {{ $offsetY }})">
                        <g opacity="0">
                            <title>{{ $complaint->ticket_code }} · {{ $complaint->title }} · Kec. {{ $complaint->district->name }}</title>
                            <circle r="14" fill="transparent" />
                            @if ($isOverdue)
                                <circle r="7" fill="white" stroke="var(--color-status-ditolak)" stroke-width="3" />
                            @else
                                <circle r="6" fill="{{ $stage === 'selesai' ? 'var(--color-ink-900)' : 'var(--color-coral)' }}" stroke="white" stroke-width="2" />
                            @endif
                            <animateMotion dur="{{ $flowCycle }}s" begin="{{ $begin }}s" repeatCount="indefinite" calcMode="spline"
                                           keyPoints="0;{{ $stop }};{{ $stop }}" keyTimes="0;{{ $travel }};1" keySplines="0.22 1 0.36 1;0 0 1 1">
                                <mpath href="#arus-lintasan" />
                            </animateMotion>
                            <animate attributeName="opacity" dur="{{ $flowCycle }}s" begin="{{ $begin }}s" repeatCount="indefinite" values="0;1;1;0" keyTimes="0;0.06;0.92;1" />
                        </g>
                    </g>
                @endforeach
            </svg>
        </div>
            </section>

    {{-- 4. Peta langsung (Leaflet). --}}
    <section aria-labelledby="peta-langsung">
        <div class="container-page py-16 sm:py-20">
            <div class="max-w-2xl" data-reveal>
                <p
                    class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-white px-3 py-1 text-xs font-semibold text-primary-700">
                    <span class="live-dot" aria-hidden="true"></span> Diperbarui otomatis
                </p>
                <h2 id="peta-langsung"
                    class="title-serif mt-3 text-4xl leading-tight text-balance sm:text-5xl">
                    Pantau titik aduan secara nyata.</h2>
                <p class="mt-3 text-ink-700">Lihat sendiri setiap aduan bergerak: warna titik berubah saat petugas
                    menindaklanjuti. Nama pelapor tidak pernah ditampilkan, dan lokasi hanya sampai tingkat jalan.</p>
            </div>

            <x-public-live-map id="peta-beranda" class="map-zoom-in card mt-8 scroll-mt-24 overflow-hidden p-0" map-class="h-[420px] sm:h-[540px]">
                <a href="{{ route('peta') }}" class="btn btn-maroon absolute bottom-3 left-3 z-[500]">Buka peta penuh</a>
            </x-public-live-map>
        </div>
    </section>

    {{-- 5. Empat langkah, dipilih lewat tab. --}}
    <section id="cara-melapor" class="scroll-mt-24 border-y border-white/70 bg-white/60" aria-labelledby="judul-cara">
        <div class="container-page py-16 sm:py-20" data-step-tabs>
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between" data-reveal>
                <div class="max-w-xl">
                    <h2 id="judul-cara" class="title-serif text-3xl sm:text-4xl">Empat
                        langkah, satu kode tiket.</h2>
                    <p class="mt-2 text-ink-700">Tidak perlu bikin akun. Klik tiap tahap untuk melihat apa yang terjadi.</p>
                </div>
                <p class="font-mono text-xs uppercase tracking-wide text-primary-700" aria-hidden="true">Tahap <span
                        data-step-counter>01</span> / 04</p>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4" role="tablist" aria-label="Langkah pelaporan">
                @foreach ($steps as $index => $step)
                    <button type="button" role="tab" id="tab-langkah-{{ $index }}"
                        aria-controls="panel-langkah-{{ $index }}"
                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}" tabindex="{{ $index === 0 ? 0 : -1 }}"
                        data-reveal style="--reveal-delay: {{ $index * 0.08 }}s"
                        class="step-tab group relative overflow-hidden rounded-md border border-border bg-white p-4 text-left shadow-card transition hover:-translate-y-0.5 hover:border-primary-200 aria-selected:border-primary-600 aria-selected:bg-primary-50">
                        <span
                            class="block font-mono text-xs text-ink-700 group-aria-selected:text-primary-600">0{{ $index + 1 }}</span>
                        <span class="mt-1 block font-semibold">{{ $step['tab'] }}</span>
                        <span class="step-tab-bar absolute inset-x-0 bottom-0 h-0.5 origin-left bg-primary-600"
                            aria-hidden="true"></span>
                    </button>
                @endforeach
            </div>

            @foreach ($steps as $index => $step)
                <div role="tabpanel" id="panel-langkah-{{ $index }}"
                    aria-labelledby="tab-langkah-{{ $index }}" @if ($index > 0) hidden @endif
                    class="step-panel card mt-5 grid items-center gap-8 p-6 sm:p-8 lg:grid-cols-12 lg:p-10">
                    <div class="lg:col-span-7">
                        <span
                            class="inline-block rounded-full bg-primary-50 px-3 py-1 font-mono text-xs uppercase text-primary-700">{{ $step['chip'] }}</span>
                        <h3 class="mt-4 text-2xl font-bold leading-tight">{{ $step['title'] }}</h3>
                        <p class="mt-3 max-w-xl text-ink-700">{{ $step['body'] }}</p>
                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            @can('create-complaint')
                                <a href="{{ route('pengaduan.create') }}" class="btn btn-maroon">Coba buat laporan</a>
                            @endcan
                            @if (!$loop->last)
                                <button type="button" data-step-next class="link text-sm">Tahap berikutnya →</button>
                            @endif
                        </div>
                    </div>
                    <div class="lg:col-span-5">
                        <div class="step-preview rounded-md border border-border bg-surface-muted p-6">
                            <div class="mb-4 flex items-center justify-between border-b border-border pb-3">
                                <span class="font-mono text-xs uppercase text-ink-700">Pratinjau ·
                                    {{ $step['preview_label'] }}</span>
                                <span class="live-dot" aria-hidden="true"></span>
                            </div>
                            <p class="{{ $index === 1 ? 'font-mono text-lg' : 'text-lg font-semibold' }}">
                                {{ $step['preview_main'] }}</p>
                            <p class="mt-1.5 text-sm text-ink-700">{{ $step['preview_sub'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 6. Aduan terbaru. --}}
    <section class="container-page py-16 sm:py-20" aria-labelledby="judul-terbaru">
        <div class="flex flex-col gap-3 pb-2 sm:flex-row sm:items-end sm:justify-between"
            data-reveal>
            <div>
                <h2 id="judul-terbaru" class="title-serif text-3xl">Aduan terbaru di
                    Jember</h2>
                <p class="mt-1 text-sm text-ink-700">Klik “Lihat di peta” untuk langsung melihat posisinya.</p>
            </div>
            <a href="{{ route('peta') }}" class="link text-sm">Buka peta penuh</a>
        </div>

        <ul class="mt-6 grid gap-4 md:grid-cols-2" data-horizon-map="#peta-beranda">
            @forelse ($recentComplaints as $complaint)
                <li data-reveal style="--reveal-delay: {{ ($loop->index % 2) * 0.08 }}s"
                    class="card card-hover group relative flex flex-col justify-between gap-4 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="ticket text-xs">{{ $complaint->ticket_code }}</span>
                        <x-status-badge :status="$complaint->status" class="shrink-0" />
                    </div>
                    <div>
                        <h3 class="font-semibold leading-snug group-hover:text-primary-700">
                            <a href="{{ route('lacak', ['kode' => $complaint->ticket_code]) }}"
                                class="after:absolute after:inset-0">{{ $complaint->title }}</a>
                        </h3>
                        <p class="mt-1 text-sm text-ink-700">{{ $complaint->category->name }} · Kec.
                            {{ $complaint->district->name }} · {{ $complaint->created_at->diffForHumans() }}</p>
                    </div>
                    @if (in_array($complaint->status, \App\Enums\ComplaintStatus::publicMap(), true))
                        <button type="button" data-horizon-point data-ticket="{{ $complaint->ticket_code }}"
                            class="relative z-10 self-start text-sm font-semibold text-primary-700 hover:underline">Lihat
                            di peta ↑</button>
                    @endif
                </li>
            @empty
                <li class="py-10 text-center text-sm text-ink-700 md:col-span-2">Belum ada aduan. Jadilah yang pertama
                    melapor.</li>
            @endforelse
        </ul>
    </section>

    {{-- 7. Pengumuman. --}}
    @if ($announcements->isNotEmpty())
        <section class="container-page pb-16" aria-labelledby="judul-pengumuman">
            <div class="flex flex-wrap items-baseline justify-between gap-3 pb-2" data-reveal>
                <h2 id="judul-pengumuman" class="title-serif text-3xl">Pengumuman resmi
                </h2>
                <a href="{{ route('pengumuman.index') }}" class="link text-sm">Semua pengumuman</a>
            </div>
            <ul class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($announcements as $announcement)
                    <li data-reveal style="--reveal-delay: {{ $loop->index * 0.08 }}s">
                        @include('announcements._card', ['announcement' => $announcement])
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 8. Ajakan penutup. --}}
    <section class="container-page" aria-labelledby="judul-ajakan"><div class="relative isolate overflow-hidden rounded-lg bg-[linear-gradient(120deg,var(--color-maroon-900),var(--color-primary-700))] text-white shadow-popover">
        <svg viewBox="0 0 400 400"
            class="halo-ring-orbit pointer-events-none absolute -right-24 top-1/2 -z-10 h-[420px] w-[420px] -translate-y-1/2 opacity-40"
            aria-hidden="true">
            <circle cx="200" cy="200" r="150" fill="none" stroke="white" stroke-opacity="0.35"
                stroke-dasharray="6 10" />
            <circle cx="200" cy="200" r="90" fill="none" stroke="var(--color-coral)"
                stroke-opacity="0.6" />
            <circle cx="350" cy="200" r="6" fill="var(--color-coral)" />
        </svg>
        <div class="flex flex-col items-start justify-between gap-8 px-6 py-12 sm:px-10 md:flex-row md:items-center"
            data-reveal>
            <div class="max-w-2xl">
                <h2 id="judul-ajakan"
                    class="title-serif text-3xl text-white text-balance sm:text-4xl">Ada yang
                    mengganggu di sekitarmu?</h2>
                <p class="mt-2 text-lg text-white/80">Tandai titiknya di peta dan kirim foto. Cukup dua menit.</p>
            </div>
            @can('create-complaint')
                <a href="{{ route('pengaduan.create') }}"
                    class="btn group shrink-0 rounded-full bg-white px-7 py-3.5 text-base text-maroon-900 transition hover:-translate-y-0.5">
                    Buat pengaduan
                    <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
                </a>
            @else
                <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn shrink-0 rounded-full bg-white px-7 py-3.5 text-base text-maroon-900">Buka panel</a>
            @endcan
        </div>
    </div></section>
@endsection
