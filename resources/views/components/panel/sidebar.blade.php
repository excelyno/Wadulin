{{-- Sidebar panel staf: logo, kelompok menu, kartu pengguna. Di HP jadi laci yang dibuka dari app bar. --}}
@props(['user', 'homeRoute', 'subtitle', 'groups'])

<aside id="panel-sidebar" data-panel-drawer
       class="fixed inset-y-0 left-0 z-[1300] flex w-[264px] -translate-x-full flex-col border-r border-border bg-white transition-transform duration-200 data-[open]:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
    <a href="{{ route($homeRoute) }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-border px-5">
        <img src="{{ asset('images/lambang-jember.png') }}" alt="Lambang Kabupaten Jember" width="36" height="36" class="size-9 object-contain">
        <span class="min-w-0 leading-tight">
            <span class="block font-display text-base font-extrabold text-maroon-900">WADUL GUS E</span>
            <span class="block truncate text-xs text-ink-500">{{ $subtitle }}</span>
        </span>
    </a>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu panel">
        @foreach ($groups as $group => $items)
            <div>
                <p class="px-3 pb-1.5 text-[11px] font-bold tracking-[0.06em] text-ink-500 uppercase">{{ $group }}</p>
                <div class="space-y-0.5">
                    @foreach ($items as $item)
                        <x-panel.nav-item :href="route($item['route'])" :icon="$item['icon']" :active="request()->routeIs($item['active'])" :count="$item['count'] ?? null">{{ $item['label'] }}</x-panel.nav-item>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-border p-3">
        <div class="flex items-center gap-3 rounded-md bg-surface-muted p-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700" aria-hidden="true">{{ $user->initials() }}</span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-semibold text-ink-900">{{ $user->name }}</span>
                <span class="block truncate text-xs text-ink-500">{{ $user->role->label() }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="grid size-8 place-items-center rounded-sm text-ink-500 hover:bg-white hover:text-primary-700" title="Keluar"><x-icon name="logout" class="size-4" /><span class="sr-only">Keluar</span></button>
            </form>
        </div>
    </div>
</aside>
<div data-panel-drawer-backdrop hidden class="fixed inset-0 z-[1250] bg-ink-900/40 lg:hidden"></div>
