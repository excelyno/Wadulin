@extends('layouts.app')

@section('title', $announcement->title.' · WADUL GUS E')

@section('content')
    <article class="container-page max-w-3xl py-10">
        <a href="{{ route('pengumuman.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-right" class="size-4 rotate-180" />Semua pengumuman</a>
        <p class="eyebrow mt-6">{{ $announcement->published_at->translatedFormat('l, d F Y') }}</p>
        <h1 class="title-serif mt-2 text-4xl leading-tight text-balance">{{ $announcement->title }}</h1>
        <div class="card mt-6 overflow-hidden">
            <x-announcement-cover :announcement="$announcement" />
            <div class="p-6 whitespace-pre-line text-base leading-8 text-ink-900 sm:p-8">{{ $announcement->body }}</div>
        </div>
    </article>
@endsection
