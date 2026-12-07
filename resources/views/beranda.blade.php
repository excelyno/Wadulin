@extends('layouts.app')

@section('title', 'WADULIN · Halo, Jember')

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
    {{-- 1. Sapaan: halo bernapas dan berputar; saat digulir cincin meluas, titik-titik mencar, lalu bagian bawah menutupinya. --}}
    @php
        $heroColors = ['var(--color-coral)', 'var(--color-primary-600)', 'var(--color-ink-900)', 'var(--color-sea)'];
        $heroDots = collect(range(0, 23))->map(function (int $index) use ($heroColors): array {
            $radius = [180, 230, 255, 300, 360, 410][$index % 6];
            $angle = deg2rad($index * 137.5);

            return [
                'cx' => round(600 + $radius * cos($angle), 1),
                'cy' => round(330 + $radius * sin($angle), 1),
                'r' => 2.5 + ($index * 7 % 5),
                'fill' => $heroColors[$index % 4],
            ];
        });
    @endphp
    <section data-hero class="relative isolate flex min-h-[92svh] items-center overflow-hidden bg-sky" aria-labelledby="judul-beranda">
        <div class="halo-aura pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <svg viewBox="0 0 1200 680" preserveAspectRatio="xMidYMid slice" class="pointer-events-none absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
            <g data-hero-parallax="12">
                @foreach ([[210, 'var(--color-coral)', 0.35], [300, 'var(--color-ink-900)', 0.12], [410, 'var(--color-primary-600)', 0.16], [520, 'var(--color-coral)', 0.1]] as [$radius, $stroke, $opacity])
                    <g data-hero-ring>
                        <circle cx="600" cy="330" r="{{ $radius }}" fill="none" stroke="{{ $stroke }}" stroke-opacity="{{ $opacity }}" class="halo-ring-breathe" style="animation-delay: -{{ $loop->index * 1.4 }}s" />
                    </g>
                @endforeach
            </g>
            <g data-hero-parallax="30">
                <g class="hero-orbit">
                    <circle cx="600" cy="330" r="255" fill="none" stroke="var(--color-sea)" stroke-dasharray="6 10" data-hero-ring />
                    @foreach ($heroDots as $dot)
                        <circle data-hero-dot cx="{{ $dot['cx'] }}" cy="{{ $dot['cy'] }}" r="{{ $dot['r'] }}" fill="{{ $dot['fill'] }}" />
                    @endforeach
                </g>
            </g>
        </svg>

        <div data-hero-content class="container-page relative flex flex-col items-center py-20 text-center lg:py-24">
            <p
                class="rise inline-flex items-center gap-2.5 rounded-full border border-line bg-white px-4 py-1.5 text-xs font-semibold">
                <span class="live-dot" aria-hidden="true"></span>
                Halo, warga Jember · {{ $stats['districts'] }} kecamatan terhubung
            </p>

            <h1 id="judul-beranda" style="--rise-delay: 0.08s"
                class="rise mt-6 max-w-[18ch] font-display text-[clamp(2.5rem,6vw,4.75rem)] font-extrabold leading-[0.98] tracking-[-0.035em] text-balance">
                <span class="sr-only">Halo, Jember. Ada yang perlu dibenahi di dekatmu?</span>
                <span aria-hidden="true">Halo, Jember. Ada
                    <span class="word-rotator text-primary-600"><span class="word-rotator-track">
                        @foreach (['jalan berlubang', 'lampu padam', 'sampah numpuk', 'saluran mampet', 'jalan berlubang'] as $word)
                            <span>{{ $word }}</span>
                        @endforeach
                    </span></span>
                    di dekatmu?</span>
            </h1>
            <p style="--rise-delay: 0.18s" class="rise mt-5 max-w-[52ch] text-lg leading-8 text-pretty text-ink-700">
                Jalan berlubang, lampu jalan padam, saluran tersumbat. Tandai titiknya di peta, kirim fotonya, dan pantau
                sampai beres dalam {{ $slaDays }} hari kerja.
            </p>

            <div style="--rise-delay: 0.3s"
                class="rise mt-9 flex w-full max-w-2xl flex-col items-stretch gap-3 rounded-lg border border-ink-900 bg-white p-3 shadow-[0_18px_40px_-24px_rgb(42_15_28/0.45)] sm:flex-row sm:items-center">
                @can('create-complaint')
                    <a href="{{ route('pengaduan.create') }}"
                        class="btn btn-primary group shrink-0 px-7 py-3.5 text-base transition hover:-translate-y-0.5 active:translate-y-0">
                        Buat pengaduan
                        <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                @else
                    <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-primary shrink-0 px-7 py-3.5 text-base">Buka panel</a>
                @endcan
                <form method="GET" action="{{ route('lacak') }}"
                    class="flex flex-1 items-center gap-2 border-t border-line pt-3 sm:border-l sm:border-t-0 sm:pl-3 sm:pt-0">
                    <label for="kode" class="sr-only">Kode tiket aduan</label>
                    <input id="kode" name="kode" required placeholder="WDL-{{ now()->year }}-000123"
                        class="min-w-0 flex-1 rounded-md border border-line bg-paper px-3.5 py-2.5 font-mono text-sm uppercase placeholder:text-ink-700/60">
                    <button class="btn btn-secondary shrink-0">Lacak tiket</button>
                </form>
            </div>

            <dl style="--rise-delay: 0.42s"
                class="rise mt-10 flex flex-wrap items-center justify-center gap-x-10 gap-y-3 font-mono text-xs uppercase tracking-wide">
                @foreach ([['Masuk', $stats['pending'], 'bg-coral'], ['Ditangani', $stats['diproses'] + $stats['menunggu_verifikasi'], 'bg-primary-600'], ['Selesai', $stats['selesai'], 'bg-ink-900']] as [$label, $count, $dotClass])
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
                        <dt class="order-last">{{ $label }}</dt>
                        <dd class="tabular-nums font-semibold" data-count-to="{{ $count }}">{{ $number($count) }}
                        </dd>
                    </div>
                @endforeach
                @if ($stats['within_sla_percentage'] !== null)
                    <div class="flex items-center gap-2 text-primary-700">
                        <dt class="order-last">tepat waktu</dt>
                        <dd class="font-semibold">{{ $stats['within_sla_percentage'] }}%</dd>
                    </div>
                @endif
            </dl>
        </div>
    </section>

    {{-- Tirai: ticker dan arus aduan naik menutupi sapaan yang sedang mencar. --}}
    <div class="hero-curtain relative z-10 -mt-10 overflow-hidden rounded-t-[2rem] bg-dawn shadow-[0_-24px_48px_-28px_rgb(42_15_28/0.4)]">
    {{-- 2. Pita berjalan: aduan terbaru lewat terus seperti papan stasiun. --}}
    @if ($recentComplaints->isNotEmpty())
        <div class="ticker group relative overflow-hidden border-b border-ink-900 bg-ink-900 py-3 text-sm text-white" role="region" aria-label="Aduan terbaru berjalan">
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
    <section class="flow-section relative overflow-hidden bg-dawn" aria-labelledby="judul-arus">
        <div class="container-page pt-14 sm:pt-16">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between" data-reveal>
                <div class="max-w-xl">
                    <p class="font-mono text-xs uppercase tracking-wide text-primary-700">Arus aduan · {{ $horizon->count() }} terbaru</p>
                    <h2 id="judul-arus" class="mt-2 font-display text-3xl font-extrabold tracking-[-0.03em] text-balance sm:text-4xl">Setiap titik ini laporan warga yang sedang jalan.</h2>
                </div>
                <p class="max-w-sm text-sm text-ink-700">Pink masih ditangani, plum sudah selesai, cincin merah lewat batas waktu. Klik titiknya untuk terbang ke lokasinya di peta.</p>
            </div>
        </div>

        <div class="container-page" data-horizon-map="#peta-beranda">
            <svg viewBox="0 0 1200 300" class="flow-svg mt-4 h-auto w-full overflow-visible" role="group" aria-label="Arus aduan dari Masuk sampai Selesai">
                <path id="arus-lintasan" d="{{ $flowPath }}" fill="none" stroke="var(--color-sea)" stroke-width="34" stroke-linecap="round" class="flow-ribbon" pathLength="1" />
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
        <div class="h-10 bg-sea/60" aria-hidden="true"></div>
    </section>

    </div>

    {{-- 4. Peta langsung (Leaflet). --}}
    <section class="bg-white" aria-labelledby="peta-langsung">
        <div class="container-page py-16 sm:py-20">
            <div class="max-w-2xl" data-reveal>
                <p
                    class="inline-flex items-center gap-2 rounded-full border border-coral/30 bg-dawn px-3 py-1 text-xs font-semibold text-primary-700">
                    <span class="live-dot" aria-hidden="true"></span> Diperbarui otomatis
                </p>
                <h2 id="peta-langsung"
                    class="mt-3 font-display text-4xl font-extrabold leading-none tracking-[-0.03em] text-balance sm:text-5xl">
                    Pantau titik aduan secara nyata.</h2>
                <p class="mt-3 text-ink-700">Lihat sendiri setiap aduan bergerak: warna titik berubah saat petugas
                    menindaklanjuti. Nama pelapor tidak pernah ditampilkan, dan lokasi hanya sampai tingkat jalan.</p>
            </div>

            <x-public-live-map id="peta-beranda" class="map-zoom-in mt-8 scroll-mt-24" map-class="h-[420px] sm:h-[540px]">
                <a href="{{ route('peta') }}" class="btn btn-primary absolute bottom-3 left-3 z-[500]">Buka peta penuh</a>
            </x-public-live-map>
        </div>
    </section>

    {{-- 5. Empat langkah, dipilih lewat tab. --}}
    <section id="cara-melapor" class="scroll-mt-6 border-y border-line bg-sky" aria-labelledby="judul-cara">
        <div class="container-page py-16 sm:py-20" data-step-tabs>
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between" data-reveal>
                <div class="max-w-xl">
                    <h2 id="judul-cara" class="font-display text-3xl font-extrabold tracking-[-0.03em] sm:text-4xl">Empat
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
                        class="step-tab group relative overflow-hidden rounded-md border border-line bg-white/70 p-4 text-left transition hover:-translate-y-0.5 hover:border-ink-900/40 aria-selected:border-ink-900 aria-selected:bg-white">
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
                    class="step-panel mt-5 grid items-center gap-8 rounded-lg border border-line bg-dawn p-6 sm:p-8 lg:grid-cols-12 lg:p-10">
                    <div class="lg:col-span-7">
                        <span
                            class="inline-block rounded-full border border-coral/30 bg-white px-3 py-1 font-mono text-xs uppercase text-primary-700">{{ $step['chip'] }}</span>
                        <h3 class="mt-4 text-2xl font-bold leading-tight">{{ $step['title'] }}</h3>
                        <p class="mt-3 max-w-xl text-ink-700">{{ $step['body'] }}</p>
                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            @can('create-complaint')
                                <a href="{{ route('pengaduan.create') }}" class="btn btn-primary">Coba buat laporan</a>
                            @endcan
                            @if (!$loop->last)
                                <button type="button" data-step-next class="link text-sm">Tahap berikutnya →</button>
                            @endif
                        </div>
                    </div>
                    <div class="lg:col-span-5">
                        <div class="step-preview rounded-md border border-line bg-white p-6">
                            <div class="mb-4 flex items-center justify-between border-b border-line pb-3">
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
        <div class="flex flex-col gap-3 border-b border-ink-900 pb-4 sm:flex-row sm:items-end sm:justify-between"
            data-reveal>
            <div>
                <h2 id="judul-terbaru" class="font-display text-3xl font-extrabold tracking-[-0.03em]">Aduan terbaru di
                    Jember</h2>
                <p class="mt-1 text-sm text-ink-700">Klik “Lihat di peta” untuk langsung melihat posisinya.</p>
            </div>
            <a href="{{ route('peta') }}" class="link text-sm">Buka peta penuh</a>
        </div>

        <ul class="mt-6 grid gap-4 md:grid-cols-2" data-horizon-map="#peta-beranda">
            @forelse ($recentComplaints as $complaint)
                <li data-reveal style="--reveal-delay: {{ ($loop->index % 2) * 0.08 }}s"
                    class="group relative flex flex-col justify-between gap-4 rounded-md border border-line bg-white p-5 transition hover:-translate-y-0.5 hover:border-ink-900/40 hover:shadow-[0_14px_30px_-22px_rgb(42_15_28/0.5)]">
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
            <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-ink-900 pb-3" data-reveal>
                <h2 id="judul-pengumuman" class="font-display text-3xl font-extrabold tracking-[-0.03em]">Pengumuman resmi
                </h2>
                <a href="{{ route('pengumuman.index') }}" class="link text-sm">Semua pengumuman</a>
            </div>
            <ul class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($announcements as $announcement)
                    <li data-reveal style="--reveal-delay: {{ $loop->index * 0.08 }}s">
                        <a href="{{ route('pengumuman.show', $announcement) }}"
                            class="group block h-full rounded-md border border-line bg-dawn/60 p-6 transition hover:-translate-y-0.5 hover:border-ink-900/40">
                            <p class="text-xs font-semibold text-primary-700">
                                {{ $announcement->published_at->translatedFormat('d F Y') }}</p>
                            <h3 class="mt-1.5 font-bold group-hover:underline">{{ $announcement->title }}</h3>
                            @if ($announcement->excerpt)
                                <p class="mt-2 line-clamp-3 text-sm text-ink-700">{{ $announcement->excerpt }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 8. Ajakan penutup. --}}
    <section class="relative isolate overflow-hidden bg-ink-900 text-white" aria-labelledby="judul-ajakan">
        <svg viewBox="0 0 400 400"
            class="halo-ring-orbit pointer-events-none absolute -right-24 top-1/2 -z-10 h-[420px] w-[420px] -translate-y-1/2 opacity-40"
            aria-hidden="true">
            <circle cx="200" cy="200" r="150" fill="none" stroke="var(--color-sea)"
                stroke-dasharray="6 10" />
            <circle cx="200" cy="200" r="90" fill="none" stroke="var(--color-coral)"
                stroke-opacity="0.6" />
            <circle cx="350" cy="200" r="6" fill="var(--color-coral)" />
        </svg>
        <div class="container-page flex flex-col items-start justify-between gap-8 py-14 md:flex-row md:items-center"
            data-reveal>
            <div class="max-w-2xl">
                <h2 id="judul-ajakan"
                    class="font-display text-3xl font-extrabold tracking-[-0.03em] text-balance sm:text-4xl">Ada yang
                    mengganggu di sekitarmu?</h2>
                <p class="mt-2 text-lg text-sea">Tandai titiknya di peta dan kirim foto. Cukup dua menit.</p>
            </div>
            @can('create-complaint')
                <a href="{{ route('pengaduan.create') }}"
                    class="btn btn-primary group shrink-0 px-7 py-3.5 text-base transition hover:-translate-y-0.5">
                    Buat pengaduan
                    <span class="transition-transform group-hover:translate-x-1" aria-hidden="true">→</span>
                </a>
            @else
                <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-primary shrink-0 px-7 py-3.5 text-base">Buka panel</a>
            @endcan
        </div>
    </section>
@endsection
