@extends('layouts.app')

@section('title', 'Pengaduan Saya · WADUL GUS E')

@section('content')
    <div class="container-page py-10">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="eyebrow">Pengaduan</p><h1 class="title-serif mt-1 text-4xl">Pengaduan saya</h1></div>
            <a href="{{ route('pengaduan.create') }}" class="btn btn-maroon"><x-icon name="plus" class="size-4" />Buat pengaduan</a>
        </div>

        <nav class="mt-6 flex gap-2 overflow-x-auto pb-1" aria-label="Filter status">
            <a href="{{ route('pengaduan.index') }}" @class(['whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition-colors', 'bg-maroon-900 text-white' => $activeStatus === null, 'bg-white text-ink-700 ring-1 ring-border hover:text-maroon-900' => $activeStatus !== null])>Semua</a>
            @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                <a href="{{ route('pengaduan.index', ['status' => $status->value]) }}" @class(['whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition-colors', 'bg-maroon-900 text-white' => $activeStatus === $status, 'bg-white text-ink-700 ring-1 ring-border hover:text-maroon-900' => $activeStatus !== $status])>{{ $status->label() }}</a>
            @endforeach
        </nav>

        <div class="card mt-4 divide-y divide-border overflow-hidden">
            @forelse ($complaints as $complaint)
                @include('complaints._card', ['complaint' => $complaint])
            @empty
                <p class="px-5 py-10 text-center text-sm text-ink-700">
                    {{ $activeStatus ? 'Tidak ada pengaduan berstatus '.$activeStatus->label().'.' : 'Kamu belum pernah membuat pengaduan.' }}
                </p>
            @endforelse
        </div>

        <div class="mt-4">{{ $complaints->links() }}</div>
    </div>
@endsection
