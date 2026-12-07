@extends('layouts.app')

@section('title', 'FAQ · WADUL GUS E')

@section('content')
    <div class="container-page max-w-3xl py-10">
        <p class="eyebrow">Bantuan & FAQ</p>
        <h1 class="title-serif mt-2 text-4xl">Ada yang bisa kami bantu?</h1>
        <p class="mt-2 text-ink-700">Jawaban untuk pertanyaan yang paling sering diajukan warga.</p>

        <div class="mt-8 space-y-3">
            @forelse ($faqs as $faq)
                <details class="card group overflow-hidden transition-shadow duration-150 open:shadow-card-hover" data-reveal>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-semibold hover:text-primary-700 [&::-webkit-details-marker]:hidden">
                        {{ $faq->question }}
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-700 transition-transform duration-200 group-open:rotate-180"><x-icon name="chevron-down" class="size-4" /></span>
                    </summary>
                    <p class="whitespace-pre-line px-5 pb-4 leading-7 text-ink-700">{{ $faq->answer }}</p>
                </details>
            @empty
                <p class="card p-10 text-center text-sm text-ink-700">Belum ada FAQ.</p>
            @endforelse
        </div>

        <p class="mt-8 text-sm text-ink-700">Masih ada pertanyaan? @can('create-complaint')<a href="{{ route('pengaduan.create') }}" class="link">Kirim pengaduan</a> atau @endcan <a href="{{ route('lacak') }}" class="link">lacak tiketmu</a>.</p>
    </div>
@endsection
