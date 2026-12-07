@extends('layouts.app')

@section('title', 'Peta & Statistik Aduan · WADUL GUS E')

@php
    $filterStatuses = [
        \App\Enums\ComplaintStatus::Pending,
        \App\Enums\ComplaintStatus::Diproses,
        \App\Enums\ComplaintStatus::MenungguVerifikasi,
        \App\Enums\ComplaintStatus::Selesai,
    ];
    $change = $totals['change_percentage'];
@endphp

@section('content')
    <div class="container-page py-10 lg:py-14">
        <x-public-live-map class="grid gap-6 lg:grid-cols-[300px_1fr] lg:items-start" map-class="h-[70vh] min-h-[460px]" scroll-zoom>
            <x-slot:filters>
                <div class="space-y-5">
                    <div>
                        <p class="eyebrow">Peta & statistik · langsung</p>
                        <h1 class="title-serif mt-2 text-4xl leading-tight">Peta aduan Jember</h1>
                        <p class="mt-3 text-sm text-ink-700">Setiap titik adalah aduan warga. Warnanya berubah saat petugas menindaklanjuti. Nama pelapor tidak ditampilkan dan lokasi dibulatkan sampai tingkat jalan.</p>
                    </div>

                    <div class="card p-5">
                        <p class="card-title">Filter status</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" data-status-all class="btn btn-secondary px-3 py-1.5 text-xs">Semua</button>
                            @foreach ($filterStatuses as $status)
                                <button type="button" data-status-toggle="{{ $status->value }}" aria-pressed="true"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-white px-3 py-1.5 text-xs font-semibold text-ink-500 transition-colors aria-pressed:border-primary-200 aria-pressed:bg-primary-50 aria-pressed:text-ink-900">
                                    <span class="size-2 rounded-full" style="background: {{ $status->hexColor() }}" aria-hidden="true"></span>{{ $status->label() }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="card p-5">
                        <p class="card-title">Total aduan · 30 hari</p>
                        <p class="mt-2 flex items-baseline gap-3">
                            <span class="font-display text-4xl font-extrabold text-ink-900 tabular-nums" data-total-recent="{{ $totals['recent'] }}" data-count-to="{{ $totals['recent'] }}">{{ number_format($totals['recent'], 0, ',', '.') }}</span>
                            <span @class([
                                'inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-status-pending-bg text-status-pending' => $change !== null && $change > 0,
                                'bg-status-selesai-bg text-status-selesai' => $change !== null && $change <= 0,
                                'bg-surface-muted text-ink-500' => $change === null,
                            ]) data-total-change>{{ $change === null ? '—' : ($change > 0 ? '+' : '').$change.'%' }}</span>
                        </p>
                        <p class="mt-1 text-xs text-ink-500">dibanding 30 hari sebelumnya</p>
                    </div>
                </div>
            </x-slot:filters>
        </x-public-live-map>
    </div>
@endsection
