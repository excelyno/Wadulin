@extends('layouts.app')

@section('title', 'Pengumuman · WADUL GUS E')

@section('content')
    <div class="container-page py-10">
        <p class="eyebrow">Informasi</p>
        <h1 class="title-serif mt-2 text-4xl">Pengumuman resmi</h1>
        <p class="mt-2 text-ink-700">Informasi resmi seputar layanan pengaduan dari Pemkab Jember.</p>

        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($announcements as $announcement)
                <div data-reveal style="--reveal-delay: {{ ($loop->index % 3) * .06 }}s">@include('announcements._card', ['announcement' => $announcement])</div>
            @empty
                <p class="card p-10 text-center text-sm text-ink-700 sm:col-span-2 lg:col-span-3">Belum ada pengumuman.</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $announcements->links() }}</div>
    </div>
@endsection
