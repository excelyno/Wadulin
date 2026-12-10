{{-- Area akun yang sama di semua layout: siapa yang masuk, jalan pulang ke panel atau situs publik, dan keluar. --}}
@props(['user', 'onPublicSite' => false])

<div {{ $attributes->class('flex items-center gap-2') }}>
    <span class="flex items-center gap-2.5">
        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700" aria-hidden="true">{{ $user->initials() }}</span>
        <span class="hidden min-w-0 leading-tight sm:block">
            <span class="block max-w-40 truncate text-sm font-semibold text-ink-900">{{ $user->name }}</span>
            <span class="block text-xs text-ink-500">{{ $user->role->label() }}</span>
        </span>
    </span>
    @if ($onPublicSite && $user->role->isOfficer())
        <a href="{{ route($user->role->homeRoute()) }}" class="btn btn-maroon py-2">Panel saya</a>
    @elseif (! $onPublicSite)
        <a href="{{ route('beranda') }}" class="btn btn-ghost whitespace-nowrap"><x-icon name="globe" class="size-4" />Situs publik</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-ghost" title="Keluar"><x-icon name="logout" class="size-4" /><span class="sr-only sm:not-sr-only">Keluar</span></button>
    </form>
</div>

