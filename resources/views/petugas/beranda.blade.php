@extends('layouts.petugas')

@section('title', 'Beranda Petugas')

@section('content')
    <h1 class="text-xl font-extrabold">Halo, {{ $officer->name }}</h1>
    <p class="mt-1 text-sm text-ink-700">Ini ringkasan tugas lapanganmu hari ini.</p>

    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        <x-kpi-card label="Sedang dikerjakan" :value="$counts['dikerjakan']" tone="blue" />
        <x-kpi-card label="Menunggu verifikasi" :value="$counts['menunggu']" tone="violet" />
        <x-kpi-card label="Selesai" :value="$counts['selesai']" tone="green" />
    </div>

    <section class="panel mt-5">
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <h2 class="font-semibold">Perlu dikerjakan</h2>
            <a href="{{ route('petugas.tugas.index') }}" class="text-sm font-medium text-primary-700 hover:underline">Lihat semua</a>
        </div>

        @forelse ($aktif as $task)
            <a href="{{ route('petugas.tugas.show', $task) }}" class="flex items-start justify-between gap-3 border-b border-line px-4 py-3 last:border-0 hover:bg-paper">
                <span class="min-w-0">
                    <span class="block font-mono text-xs text-ink-700">{{ $task->ticket_code }}</span>
                    <span class="mt-0.5 block truncate font-medium">{{ $task->title }}</span>
                    <span class="mt-0.5 block text-xs text-ink-700">{{ $task->category->name }} · {{ $task->district->name }}</span>
                </span>
                <x-status-badge :status="$task->status" :escalated="$task->isEscalated()" />
            </a>
        @empty
            <p class="px-4 py-8 text-center text-sm text-ink-700">Belum ada tugas. Admin kecamatan akan menugaskan pengaduan kepadamu.</p>
        @endforelse
    </section>

    <x-notification-list class="mt-5" :notifications="$notifications" :unread-count="$unreadNotificationCount" route="petugas.tugas.show"
                         empty="Belum ada notifikasi. Tugas baru dan permintaan revisi akan muncul di sini." />
@endsection

