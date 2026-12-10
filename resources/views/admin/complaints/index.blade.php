@extends('layouts.admin')

@php
    $panel = auth()->user()->role->panelPrefix();
    $isKabupaten = auth()->user()->isAdminKabupaten();
    $tabs = ['' => 'Semua'] + collect(\App\Enums\ComplaintStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $hasFilter = collect($filters)->except('status')->filter()->isNotEmpty();
@endphp

@section('title', $isKabupaten ? 'Semua Pengaduan' : 'Antrian Pengaduan')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 sm:text-3xl">{{ $isKabupaten ? 'Semua Pengaduan' : 'Antrian Pengaduan' }}</h1>
    </div>

    <div class="mb-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $value => $label)
            @php
                $count = $value === '' ? $statusCounts->sum() : ($statusCounts[$value] ?? 0);
                $isActive = ($filters['status'] ?? '') === $value;
            @endphp
            <a href="{{ route($panel.'.pengaduan.index', array_filter([...$filters, 'status' => $value])) }}"
               @if ($isActive) aria-current="page" @endif
               class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-1.5 text-sm font-semibold transition-colors {{ $isActive ? 'bg-primary-600 text-white shadow-primary-action' : 'bg-white text-ink-700 ring-1 ring-border hover:text-ink-900' }}">
                {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $isActive ? 'bg-white/20' : 'bg-surface-muted' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <div>
            <label for="q" class="block text-xs font-medium text-ink-700">Cari</label>
            <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Kode / judul"
                   class="field-input mt-1 w-auto py-2 text-sm">
        </div>
        <div>
            <label for="kategori" class="block text-xs font-medium text-ink-700">Kategori</label>
            <select id="kategori" name="kategori" class="field-input mt-1 w-auto py-2 pr-8 text-sm">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['kategori'] === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        @if ($isKabupaten)
            <div>
                <label for="kecamatan" class="block text-xs font-medium text-ink-700">Kecamatan</label>
                <select id="kecamatan" name="kecamatan" class="field-input mt-1 w-auto py-2 pr-8 text-sm">
                    <option value="">Semua</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected($filters['kecamatan'] === $district->id)>{{ $district->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="sla" class="block text-xs font-medium text-ink-700">SLA</label>
            <select id="sla" name="sla" class="field-input mt-1 w-auto py-2 pr-8 text-sm">
                <option value="">Semua</option>
                <option value="24jam" @selected($filters['sla'] === '24jam')>≤ 24 jam</option>
                <option value="lewat" @selected($filters['sla'] === 'lewat')>Terlambat</option>
            </select>
        </div>
        <button class="btn btn-primary">Terapkan</button>
        @if ($hasFilter)
            <a href="{{ route($panel.'.pengaduan.index', ['status' => $filters['status']]) }}" class="px-2 py-2 text-sm font-medium text-ink-700 hover:text-ink-900">Reset filter</a>
        @endif
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Kategori</th>
                        @if ($isKabupaten)<th class="px-4 py-3">Kecamatan</th>@endif
                        <th class="hidden px-4 py-3 2xl:table-cell">Pelapor</th>
                        <th class="hidden px-4 py-3 2xl:table-cell">Petugas</th>
                        <th class="hidden px-4 py-3 2xl:table-cell">Tanggal</th>
                        <th class="px-4 py-3">SLA</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($complaints as $complaint)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                <a href="{{ route($panel.'.pengaduan.show', $complaint) }}" class="font-semibold text-primary-700 hover:underline">{{ $complaint->ticket_code }}</a>
                            </td>
                            <td class="max-w-64 truncate px-4 py-3 font-medium" title="{{ $complaint->title }}">{{ $complaint->title }}</td>
                            <td class="max-w-48 truncate px-4 py-3" title="{{ $complaint->category->name }}">{{ $complaint->category->name }}</td>
                            @if ($isKabupaten)<td class="whitespace-nowrap px-4 py-3">{{ $complaint->district->name }}</td>@endif
                            <td class="hidden whitespace-nowrap px-4 py-3 2xl:table-cell">{{ $complaint->user->name }}</td>
                            <td class="hidden whitespace-nowrap px-4 py-3 2xl:table-cell">
                                @if ($complaint->assignedOfficer)
                                    {{ $complaint->assignedOfficer->name }}
                                @else
                                    <span class="text-ink-700">—</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-4 py-3 text-ink-500 2xl:table-cell">{{ $complaint->created_at->translatedFormat('d M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><x-sla-chip :complaint="$complaint" /></td>
                            <td class="whitespace-nowrap px-4 py-3"><x-status-badge :status="$complaint->status" :escalated="$complaint->isEscalated()" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-ink-700">
                                {{ $hasFilter ? 'Tidak ada pengaduan yang cocok dengan filter.' : 'Tidak ada pengaduan di antrian.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $complaints->links() }}</div>
@endsection

