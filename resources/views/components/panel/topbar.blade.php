{{-- Topbar panel: tombol laci (HP), cari tiket (pintasan /), situs publik, lonceng, avatar. --}}
@props(['user', 'searchRoute' => null, 'notificationRoute'])

@php $unreadCount = $user->unreadNotifications()->count(); @endphp

<header class="sticky top-0 z-[1200] flex h-16 items-center gap-3 border-b border-border bg-white/90 px-4 backdrop-blur sm:px-8">
    <button type="button" data-panel-drawer-toggle aria-controls="panel-sidebar" aria-expanded="false"
            class="grid size-10 place-items-center rounded-sm border border-border text-ink-900 lg:hidden">
        <x-icon name="menu" /><span class="sr-only">Buka menu</span>
    </button>

    @if ($searchRoute)
        <form method="GET" action="{{ route($searchRoute) }}" class="relative w-full max-w-md" role="search">
            <label for="global-search" class="sr-only">Cari kode tiket atau judul</label>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-500" />
            <input id="global-search" name="q" value="{{ request('q') }}" placeholder="Cari kode tiket atau judul" data-search-shortcut
                   class="w-full rounded-md border border-border bg-surface-muted py-2 pr-10 pl-9 text-sm placeholder:text-ink-500 focus:bg-white">
            <kbd class="pointer-events-none absolute top-1/2 right-2.5 hidden -translate-y-1/2 rounded border border-border bg-white px-1.5 font-mono text-[11px] text-ink-500 sm:block">/</kbd>
        </form>
    @else
        <div class="flex-1"></div>
    @endif

    <div class="ml-auto flex items-center gap-1.5">
        <a href="{{ route('beranda') }}" class="btn btn-ghost hidden md:inline-flex"><x-icon name="globe" class="size-4" />Situs publik</a>
        <a href="{{ route($notificationRoute) }}" class="relative grid size-10 place-items-center rounded-sm text-ink-700 hover:bg-surface-muted" title="Notifikasi">
            <x-icon name="bell" />
            @if ($unreadCount > 0)
                <span class="absolute top-2 right-2 size-2 rounded-full bg-primary-600 ring-2 ring-white"></span>
                <span class="sr-only">{{ $unreadCount }} notifikasi belum dibaca</span>
            @endif
        </a>
        <span class="grid size-9 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700" title="{{ $user->name }}" aria-hidden="true">{{ $user->initials() }}</span>
    </div>
</header>

