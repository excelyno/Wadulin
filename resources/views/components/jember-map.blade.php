{{-- Peta 31 kecamatan; warna makin pekat = makin banyak aduan publik. Kecamatan memudar masuk berurutan sekali. --}}
@props(['counts' => []])

@php
    $paths = \App\Support\JemberMap::paths();
    $shades = ['fill-primary-50', 'fill-primary-100', 'fill-primary-200', 'fill-primary-500/70', 'fill-primary-600/80', 'fill-primary-700'];
    $nonZero = collect($counts)->filter()->sort()->values();
    $shadeOf = function (int $count) use ($nonZero, $shades): string {
        if ($count === 0 || $nonZero->isEmpty()) {
            return $shades[0];
        }
        $rank = $nonZero->search(fn (int $value): bool => $value >= $count);

        return $shades[1 + (int) floor($rank / max(1, $nonZero->count()) * 5)];
    };
@endphp

<svg {{ $attributes->class('jember-map h-auto w-full') }} viewBox="0 0 {{ \App\Support\JemberMap::WIDTH }} {{ \App\Support\JemberMap::HEIGHT }}" role="img" aria-label="Peta 31 kecamatan Kabupaten Jember">
    @foreach ($paths as $path)
        @php $count = (int) ($counts[$path['id']] ?? 0); @endphp
        <path data-district="{{ $path['id'] }}" data-count="{{ $count }}" d="{{ $path['d'] }}" style="--i: {{ $loop->index }}"
              class="{{ $shadeOf($count) }} stroke-white stroke-[1.5] transition-colors duration-200 hover:fill-primary-600"><title>Kec. {{ $path['name'] }} · {{ $count }} aduan</title></path>
    @endforeach
</svg>

