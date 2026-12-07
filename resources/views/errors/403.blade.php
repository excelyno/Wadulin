@extends('layouts.app')

@section('title', 'Akses ditolak · WADUL GUS E')

@section('content')
    <div class="container-page py-16">
        <div class="card mx-auto max-w-xl p-8 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-primary-50 text-primary-600"><x-icon name="alert" class="size-7" /></span>
            <p class="mt-4 font-mono text-sm text-ink-500">403</p>
            <h1 class="title-serif mt-2 text-3xl">Halaman ini bukan untuk akunmu</h1>
            <p class="mt-3 text-ink-700">
                @auth
                    Kamu masuk sebagai <strong>{{ auth()->user()->role->label() }}</strong>, dan peran ini tidak bisa membuka halaman tersebut.
                @else
                    Kamu tidak memiliki akses ke halaman tersebut.
                @endauth
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                @auth
                    <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-maroon">Kembali ke {{ auth()->user()->role->isOfficer() ? 'panel' : 'dashboard' }}</a>
                @endauth
                <a href="{{ route('beranda') }}" class="btn btn-secondary">Ke beranda</a>
            </div>
        </div>
    </div>
@endsection
