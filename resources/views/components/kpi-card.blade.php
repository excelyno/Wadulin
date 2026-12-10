{{-- Kartu KPI (komponen Figma "KPI card"). Opsional: sparkline 14 hari, persen perubahan, keterangan. --}}
@props(['label', 'value', 'href' => null, 'tone' => 'slate', 'icon' => null, 'trend' => null, 'change' => null, 'caption' => null, 'risingIsBad' => false])

@php
    [$accent, $iconTone] = match ($tone) {
        'amber' => ['text-status-pending', 'bg-status-pending-bg text-status-pending'],
        'blue' => ['text-status-diproses', 'bg-status-diproses-bg text-status-diproses'],
        'green' => ['text-status-selesai', 'bg-status-selesai-bg text-status-selesai'],
        'red' => ['text-status-ditolak', 'bg-status-ditolak-bg text-status-ditolak'],
        'violet' => ['text-status-menunggu_verifikasi', 'bg-status-menunggu_verifikasi-bg text-status-menunggu_verifikasi'],
        default => ['text-ink-900', 'bg-primary-50 text-primary-700'],
    };
    $isGood = $change !== null && ($risingIsBad ? $change <= 0 : $change >= 0);
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class(['card flex flex-col p-5', 'card-hover' => $href]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-700">{{ $label }}</p>
        @if ($icon)
            <span class="grid size-9 shrink-0 place-items-center rounded-md {{ $iconTone }}"><x-icon :name="$icon" class="size-[18px]" /></span>
        @endif
    </div>
    <div class="mt-2 flex items-end justify-between gap-3">
        <p class="font-display text-3xl font-extrabold tabular-nums {{ $accent }}">{{ $value }}</p>
        @if ($trend !== null)
            <div class="relative h-9 w-24 shrink-0"><canvas data-chart="spark" data-points="{{ json_encode(array_values($trend)) }}" data-tone="{{ $tone }}" aria-hidden="true"></canvas></div>
        @endif
    </div>
    @if ($trend !== null || $caption !== null)
        <p class="mt-2 flex items-center gap-1.5 text-xs text-ink-500">
            @if ($trend !== null)
                @if ($change === null)
                    <span class="font-semibold text-ink-500">—</span>
                @else
                    <span @class(['inline-flex items-center gap-0.5 font-semibold', 'text-status-selesai' => $isGood, 'text-status-ditolak' => ! $isGood])>
                        <x-icon :name="$change >= 0 ? 'trending-up' : 'trending-down'" class="size-3.5" />{{ ($change > 0 ? '+' : '').$change }}%
                    </span>
                @endif
            @endif
            {{ $caption }}
        </p>
    @endif
</{{ $tag }}>

