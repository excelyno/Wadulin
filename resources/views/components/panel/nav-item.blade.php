{{-- Satu tautan menu panel (komponen Figma "Nav item"): ikon, label, angka opsional. --}}
@props(['href', 'icon', 'active' => false, 'count' => null])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   {{ $attributes->class([
       'group flex items-center gap-3 rounded-sm px-3 py-2 text-sm font-medium transition-colors duration-150',
       'bg-primary-50 font-semibold text-primary-700' => $active,
       'text-ink-700 hover:bg-surface-muted hover:text-ink-900' => ! $active,
   ]) }}>
    <x-icon :name="$icon" @class(['size-[18px]', 'text-primary-600' => $active, 'text-ink-500 group-hover:text-ink-700' => ! $active]) />
    <span class="flex-1 truncate">{{ $slot }}</span>
    @if ($count !== null)
        <span data-nav-count="{{ $count }}" @class([
            'min-w-6 rounded-full px-1.5 py-0.5 text-center text-[11px] font-bold tabular-nums',
            'bg-primary-600 text-white' => $active,
            'bg-surface-page text-ink-700 ring-1 ring-border' => ! $active,
        ])>{{ $count }}</span>
    @endif
</a>

