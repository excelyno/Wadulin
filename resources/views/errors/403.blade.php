@extends('layouts.app')

@section('title', 'Akses ditolak · WADULIN')

@section('content')
    <div class="container-page py-16">
        <div class="max-w-xl">
            <p class="font-mono text-sm text-ink-700">403</p>
            <h1 class="mt-2 text-3xl font-extrabold">Halaman ini bukan untuk akunmu</h1>
            <p class="mt-3 text-ink-700">
                @auth
                    Kamu masuk sebagai <strong>{{ auth()->user()->role->label() }}</strong>, dan peran ini tidak bisa membuka halaman tersebut.
                @else
                    Kamu tidak memiliki akses ke halaman tersebut.
                @endauth
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-primary">Kembali ke {{ auth()->user()->role->isOfficer() ? 'panel' : 'dashboard' }}</a>
                @endauth
                <a href="{{ route('beranda') }}" class="btn btn-secondary">Ke beranda</a>
            </div>
        </div>
    </div>
@endsection
