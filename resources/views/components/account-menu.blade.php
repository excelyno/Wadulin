{{-- Area akun yang sama di semua layout: siapa yang masuk, jalan pulang ke panel atau situs publik, dan keluar. --}}
@props(['user', 'onPublicSite' => false])

<div {{ $attributes->class('flex items-center gap-3') }}>
    <span class="hidden text-right sm:block">
        <span class="block text-sm font-semibold">{{ $user->name }}</span>
        <span class="block text-xs text-ink-700">{{ $user->role->label() }}</span>
    </span>
    @if ($onPublicSite && $user->role->isOfficer())
        <a href="{{ route($user->role->homeRoute()) }}" class="btn btn-primary py-2">Panel saya</a>
    @elseif (! $onPublicSite)
        <a href="{{ route('beranda') }}" class="link whitespace-nowrap text-sm">Situs publik</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-secondary py-2">Keluar</button>
    </form>
</div>
