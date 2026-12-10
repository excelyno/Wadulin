@extends('layouts.petugas')

@section('title', 'Tugas Saya')

@section('content')
    <h1 class="text-xl font-extrabold">Tugas saya</h1>
    <p class="mt-1 text-sm text-ink-700">Hanya pengaduan yang ditugaskan kepadamu yang tampil di sini.</p>

    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        <x-kpi-card label="Dikerjakan" :value="$counts['dikerjakan']" tone="blue" />
        <x-kpi-card label="Menunggu verifikasi" :value="$counts['menunggu']" tone="violet" />
        <x-kpi-card label="Selesai" :value="$counts['selesai']" tone="green" />
    </div>

    <div class="mt-5 space-y-3">
        @forelse ($tasks as $task)
            <a href="{{ route('petugas.tugas.show', $task) }}" class="panel block p-4 hover:border-primary-600">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-xs text-ink-700">{{ $task->ticket_code }}</p>
                        <p class="mt-0.5 font-semibold">{{ $task->title }}</p>
                        <p class="mt-0.5 text-xs text-ink-700">
                            {{ $task->category->name }} · Kec. {{ $task->district->name }}
                        </p>
                        <p class="mt-1 text-xs text-ink-700">Ditugaskan {{ $task->assigned_at?->translatedFormat('d M Y, H.i') }} WIB</p>
                    </div>
                    <x-status-badge :status="$task->status" :escalated="$task->isEscalated()" />
                </div>
            </a>
        @empty
            <p class="panel p-8 text-center text-sm text-ink-700">Belum ada tugas untukmu.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $tasks->links() }}</div>
@endsection

