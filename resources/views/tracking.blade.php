@extends('layouts.app')

@section('title', 'Lacak Tiket · WADUL GUS E')

@section('content')
    <div class="container-page py-10 lg:py-14">
        <div class="grid items-center gap-10 lg:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="eyebrow">Lacak tiket</p>
                <h1 class="title-serif mt-2 text-4xl leading-tight text-balance sm:text-5xl">Pantau tiket pengaduan Anda</h1>
                <p class="mt-3 max-w-xl text-ink-700">Masukkan kode tiket yang kamu terima setelah mengirim pengaduan. Tidak perlu masuk akun.</p>

                <form method="GET" action="{{ route('lacak') }}" class="glass mt-7 rounded-lg p-4 sm:p-5">
                    <label for="kode" class="field-label">Kode tiket</label>
                    <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                        <input id="kode" name="kode" value="{{ $code }}" required placeholder="Contoh: WDL-{{ now()->year }}-000123"
                               @class(['field-input mt-0 flex-1 font-mono uppercase', 'field-input-invalid' => $code !== '' && $complaint === null])>
                        <button class="btn btn-maroon px-6"><x-icon name="search" class="size-4" />Lacak</button>
                    </div>
                </form>
            </div>
            <div class="mx-auto hidden w-full max-w-sm opacity-90 lg:block" aria-hidden="true">
                <x-jember-map />
            </div>
        </div>

        @if ($code !== '' && $complaint === null)
            <p class="alert-error mt-6 max-w-2xl" role="alert">Kode tiket tidak ditemukan: <strong class="font-mono">{{ $code }}</strong>. Periksa lagi formatnya, contoh: WDL-{{ now()->year }}-000123.</p>
        @elseif ($complaint)
            <section class="card mt-10 p-5 sm:p-7" aria-labelledby="judul-tiket">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="ticket">{{ $complaint->ticket_code }}</p>
                        <h2 id="judul-tiket" class="mt-1 text-xl font-bold">{{ $complaint->title }}</h2>
                        <p class="mt-1 text-sm text-ink-700">{{ $complaint->category->name }} · Kec. {{ $complaint->district->name }} · Dilaporkan {{ $complaint->created_at->translatedFormat('d F Y') }}</p>
                    </div>
                    <x-status-badge :status="$complaint->status" :escalated="$complaint->isEscalated()" />
                </div>

                <x-tracking-steps :steps="$complaint->trackingSteps()" class="mt-8 border-y border-border py-6" />

                <h3 class="mt-6 font-semibold">Riwayat</h3>
                <ol class="mt-3 space-y-4 border-l-2 border-primary-100 pl-5">
                    @foreach ($complaint->statusHistories as $history)
                        <li class="relative">
                            <span class="absolute top-1.5 -left-[27px] size-3 rounded-full bg-primary-600 ring-4 ring-white"></span>
                            <p class="text-xs text-ink-500">{{ $history->created_at->translatedFormat('d M Y, H.i') }} WIB</p>
                            <p class="font-semibold">{{ $history->from_status ? $history->to_status->label() : 'Pengaduan diterima' }}</p>
                            @if ($history->note)
                                <p class="mt-1 text-sm text-ink-700">{{ $history->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
@endsection
