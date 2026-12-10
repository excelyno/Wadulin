@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $panel = auth()->user()->role->panelPrefix();
    $isKabupaten = auth()->user()->isAdminKabupaten();
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
    $sparklines = $trends->sparklines();
    $changes = $trends->changes();
    $statusBreakdown = $trends->statusBreakdown();
    $topCategories = $perCategory->take(6);
    $chartData = [
        'daily' => $trends->daily(),
        'sparklines' => $sparklines,
        'status' => [
            'labels' => array_map(fn (string $status): string => \App\Enums\ComplaintStatus::from($status)->label(), array_keys($statusBreakdown)),
            'values' => $statusBreakdown,
            'colors' => array_map(fn (string $status): string => \App\Enums\ComplaintStatus::from($status)->hexColor(), array_keys($statusBreakdown)),
        ],
        'categories' => [
            'labels' => $topCategories->pluck('name')->all(),
            'values' => $topCategories->pluck('complaints_count')->all(),
        ],
    ];
    $statusTotal = array_sum($statusBreakdown);
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ $isKabupaten ? 'Pemerintah Kabupaten Jember' : 'Kecamatan '.auth()->user()->district?->name }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink-900 sm:text-3xl">Dashboard {{ $isKabupaten ? 'Kabupaten' : 'Kecamatan' }}</h1>
            <p class="mt-1 text-sm text-ink-500">Ringkasan per {{ now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB.</p>
        </div>
        <nav class="inline-flex rounded-md border border-border bg-white p-1 shadow-card" aria-label="Periode grafik">
            @foreach (\App\Support\DashboardTrends::PERIODS as $days)
                <a href="{{ route($panel.'.dashboard', ['periode' => $days]) }}" @if ($days === $period) aria-current="page" @endif
                   @class(['rounded-sm px-3 py-1.5 text-sm font-semibold transition-colors', 'bg-primary-600 text-white shadow-primary-action' => $days === $period, 'text-ink-700 hover:bg-surface-muted' => $days !== $period])>{{ $days }} hari</a>
            @endforeach
        </nav>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isKabupaten)
            <x-kpi-card label="Total pengaduan" icon="inbox" :value="$number($kpi['total'])" :href="route('kabupaten.pengaduan.index')"
                        :trend="$sparklines['total']" :change="$changes['total']" :caption="'vs '.$period.' hari sebelumnya'" />
            <x-kpi-card label="Tingkat penyelesaian" icon="check-circle" tone="green" :value="$kpi['total'] > 0 ? round($kpi['selesai'] / $kpi['total'] * 100).'%' : '—'"
                        :trend="$sparklines['selesai']" :change="$changes['selesai']" caption="aduan selesai" />
            <x-kpi-card label="Eskalasi aktif" icon="alert" tone="violet" :value="$kpi['eskalasi']" :href="route('kabupaten.eskalasi')"
                        :trend="$sparklines['eskalasi']" :change="$changes['eskalasi']" caption="eskalasi baru" rising-is-bad />
        @else
            <x-kpi-card label="Pending" icon="inbox" tone="amber" :value="$kpi['pending']" :href="route('kecamatan.pengaduan.index', ['status' => 'pending'])" :caption="$kpi['belum_ditugaskan'].' belum ditugaskan'" />
            <x-kpi-card label="Diproses" icon="clock" tone="blue" :value="$kpi['diproses']" :href="route('kecamatan.pengaduan.index', ['status' => 'diproses'])" caption="sedang di lapangan" />
            <x-kpi-card label="Menunggu verifikasi" icon="clipboard" tone="violet" :value="$kpi['menunggu_verifikasi']" :href="route('kecamatan.pengaduan.index', ['status' => 'menunggu_verifikasi'])" caption="perlu audit bukti" />
        @endif
        <x-kpi-card label="Melewati SLA" icon="clock" tone="red" :value="$kpi['overdue']" :href="route($panel.'.pengaduan.index', ['sla' => 'lewat'])"
                    :trend="$sparklines['overdue']" :change="$changes['overdue']" caption="jatuh tempo terlewat" rising-is-bad />
    </div>

    <div class="mt-5 grid gap-5 sm:grid-cols-3">
        <div class="card flex items-center justify-between px-5 py-4"><span class="text-sm text-ink-700">Selesai bulan ini</span><span class="font-display text-xl font-extrabold text-status-selesai">{{ $kpi['selesai_bulan_ini'] }}</span></div>
        <div class="card flex items-center justify-between px-5 py-4"><span class="text-sm text-ink-700">Rata-rata waktu selesai</span><span class="font-display text-xl font-extrabold">{{ $kpi['rata_hari'] !== null ? str_replace('.', ',', $kpi['rata_hari']).' hari' : '—' }}</span></div>
        <div class="card flex items-center justify-between px-5 py-4"><span class="text-sm text-ink-700">Rating rata-rata</span><span class="inline-flex items-center gap-1 font-display text-xl font-extrabold">@if ($kpi['rating'] !== null)<x-icon name="star" class="size-4 text-accent-500" />{{ number_format($kpi['rating'], 1, ',', '.') }}<span class="text-sm font-medium text-ink-500">/ 5</span>@else — @endif</span></div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <section class="card min-w-0 xl:col-span-2" aria-labelledby="judul-tren">
            <div class="card-header">
                <div>
                    <h2 id="judul-tren" class="card-title">Tren pengaduan</h2>
                    <p class="text-xs text-ink-500">Masuk vs selesai per hari, {{ $period }} hari terakhir</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-medium text-ink-700">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-primary-600"></span>Masuk</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-status-selesai"></span>Selesai</span>
                </div>
            </div>
            <div class="px-4 pb-4"><div class="relative h-72"><canvas data-chart="trend" role="img" aria-label="Grafik tren pengaduan masuk dan selesai per hari"></canvas></div></div>
        </section>

        <section class="card min-w-0" aria-labelledby="judul-status">
            <div class="card-header">
                <div>
                    <h2 id="judul-status" class="card-title">Status pengaduan</h2>
                    <p class="text-xs text-ink-500">Aduan masuk {{ $period }} hari terakhir</p>
                </div>
            </div>
            <div class="relative mx-auto h-48 w-48">
                <canvas data-chart="status" role="img" aria-label="Donut status pengaduan"></canvas>
                <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                    <span><span class="block font-display text-2xl font-extrabold">{{ $number($statusTotal) }}</span><span class="text-xs text-ink-500">aduan</span></span>
                </div>
            </div>
            <ul class="space-y-2 px-5 py-4 text-sm">
                @foreach ($statusBreakdown as $status => $count)
                    @php $statusEnum = \App\Enums\ComplaintStatus::from($status); @endphp
                    <li class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ $statusEnum->hexColor() }}"></span>{{ $statusEnum->label() }}</span>
                        <span class="font-semibold tabular-nums">{{ $count }} <span class="font-normal text-ink-500">· {{ $statusTotal > 0 ? round($count / $statusTotal * 100) : 0 }}%</span></span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        <section class="card min-w-0" aria-labelledby="judul-kategori">
            <div class="card-header"><h2 id="judul-kategori" class="card-title">Per kategori</h2><span class="text-xs text-ink-500">6 teratas, semua waktu</span></div>
            <div class="px-4 pb-4"><div class="relative h-64"><canvas data-chart="category" role="img" aria-label="Grafik batang pengaduan per kategori"></canvas></div></div>
        </section>

        <section class="card min-w-0" aria-labelledby="judul-jatuh-tempo">
            <div class="card-header"><h2 id="judul-jatuh-tempo" class="card-title">Segera jatuh tempo</h2><a href="{{ route($panel.'.pengaduan.index', ['sla' => 'lewat']) }}" class="link text-xs">Lihat semua</a></div>
            <div class="divide-y divide-border">
                @forelse ($dueSoon as $complaint)
                    <a href="{{ route($panel.'.pengaduan.show', $complaint) }}" class="flex items-center justify-between gap-4 px-5 py-3 transition-colors duration-150 hover:bg-surface-muted">
                        <span class="min-w-0">
                            <span class="ticket block text-xs">{{ $complaint->ticket_code }}</span>
                            <span class="block truncate text-sm font-medium">{{ $complaint->title }}</span>
                        </span>
                        <x-sla-chip :complaint="$complaint" />
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-ink-500">Tidak ada pengaduan yang mendekati tenggat.</p>
                @endforelse
            </div>
        </section>
    </div>

    <x-notification-list class="mt-5" :notifications="$notifications" :unread-count="$unreadNotificationCount" :route="$panel.'.pengaduan.show'"
                         empty="Belum ada notifikasi. Hasil kerja petugas yang siap diverifikasi akan muncul di sini." />

    @if ($isKabupaten)
        <section class="card mt-5 overflow-hidden" aria-labelledby="judul-peringkat">
            <div class="card-header"><h2 id="judul-peringkat" class="card-title">Peringkat kecamatan</h2><span class="text-xs text-ink-500">urut % selesai, dikurangi aduan lewat SLA</span></div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th class="w-10">#</th>
                            <th>Kecamatan</th>
                            <th class="text-right">Total</th>
                            <th class="w-56">% Selesai</th>
                            <th class="text-right">Lewat SLA</th>
                            <th>Status dominan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($districtRanking as $district)
                            <tr>
                                <td class="text-ink-500">{{ $loop->iteration }}</td>
                                <td><a href="{{ route('kabupaten.pengaduan.index', ['kecamatan' => $district->id]) }}" class="font-semibold hover:text-primary-700">{{ $district->name }}</a></td>
                                <td class="text-right tabular-nums">{{ $district->total_count }}</td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 flex-1 rounded-full bg-surface-muted ring-1 ring-border"><div class="h-2 rounded-full bg-primary-600" style="width: {{ $district->selesai_percentage ?? 0 }}%"></div></div>
                                        <span class="w-10 text-right text-xs font-semibold tabular-nums">{{ $district->selesai_percentage !== null ? $district->selesai_percentage.'%' : '—' }}</span>
                                    </div>
                                </td>
                                <td @class(['text-right tabular-nums', 'font-semibold text-status-ditolak' => $district->overdue_count > 0])>{{ $district->overdue_count }}</td>
                                <td>
                                    @if ($district->dominant_status)
                                        <x-status-badge :status="$district->dominant_status" data-dominant="{{ $district->dominant_status->value }}" />
                                    @else
                                        <span class="text-xs text-ink-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <script type="application/json" id="dashboard-data">{!! \Illuminate\Support\Js::encode($chartData) !!}</script>
@endsection

