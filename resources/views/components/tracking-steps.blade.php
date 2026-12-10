{{-- Langkah progres tiket: Masuk → Verifikasi → Ditangani → Selesai (atau berhenti di Ditolak/Dibatalkan). --}}
@props(['steps'])

@php
    $styles = [
        'done' => ['icon' => 'check', 'circle' => 'bg-primary-600 text-white', 'label' => 'text-ink-900'],
        'current' => ['icon' => 'clock', 'circle' => 'bg-white text-primary-600 ring-2 ring-primary-600', 'label' => 'text-primary-700'],
        'upcoming' => ['icon' => 'clock', 'circle' => 'bg-surface-muted text-ink-300 ring-1 ring-border', 'label' => 'text-ink-500'],
        'rejected' => ['icon' => 'x', 'circle' => 'bg-status-ditolak text-white', 'label' => 'text-status-ditolak'],
        'cancelled' => ['icon' => 'x', 'circle' => 'bg-ink-500 text-white', 'label' => 'text-ink-500'],
    ];
@endphp

<ol {{ $attributes->class('grid gap-y-5 sm:grid-flow-col sm:auto-cols-fr') }} aria-label="Progres pengaduan">
    @foreach ($steps as $step)
        @php $style = $styles[$step['state']]; @endphp
        <li class="relative flex gap-3 sm:flex-col sm:items-center sm:text-center" @if ($step['state'] === 'current') aria-current="step" @endif>
            @unless ($loop->last)
                <span @class([
                    'absolute top-10 left-5 h-[calc(100%-1rem)] w-0.5 sm:top-5 sm:left-1/2 sm:h-0.5 sm:w-full',
                    'bg-primary-600' => $step['state'] === 'done',
                    'bg-border' => $step['state'] !== 'done',
                ]) aria-hidden="true"></span>
            @endunless
            <span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-full {{ $style['circle'] }}">
                <x-icon :name="$style['icon']" class="size-5" />
            </span>
            <span class="pt-1.5 sm:pt-0">
                <span class="block font-semibold {{ $style['label'] }}">{{ $step['label'] }}</span>
                <span class="block text-xs text-ink-500">
                    @if ($step['at'])
                        {{ $step['at']->translatedFormat('d M Y, H.i') }}
                    @elseif ($step['state'] === 'current')
                        Sedang berjalan
                    @else
                        Menunggu
                    @endif
                </span>
            </span>
        </li>
    @endforeach
</ol>

