{{-- Sampul pengumuman: foto bila ada, selain itu pola pink + megafon. Tanggal di pojok. --}}
@props(['announcement'])

<div {{ $attributes->class('relative aspect-[16/9] overflow-hidden') }}>
    @if ($announcement->cover_path)
        <img src="{{ Storage::disk('public')->url($announcement->cover_path) }}" alt="" data-cover="photo" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
    @else
        <div data-cover="pattern" class="grid size-full place-items-center bg-[radial-gradient(circle_at_20%_20%,var(--color-primary-200),transparent_45%),radial-gradient(circle_at_85%_80%,var(--color-primary-100),transparent_50%),linear-gradient(135deg,var(--color-primary-50),#fff)]" aria-hidden="true">
            <svg class="absolute inset-0 size-full text-primary-500/10" aria-hidden="true">
                <defs><pattern id="cover-dots-{{ $announcement->id }}" width="18" height="18" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.6" fill="currentColor" /></pattern></defs>
                <rect width="100%" height="100%" fill="url(#cover-dots-{{ $announcement->id }})" />
            </svg>
            <span class="relative grid size-16 place-items-center rounded-full bg-white text-primary-600 shadow-card transition-transform duration-300 group-hover:scale-110">
                <x-icon name="megaphone" class="size-7" />
            </span>
        </div>
    @endif
    @if ($announcement->published_at)
        <span class="absolute top-3 left-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-semibold text-maroon-900 shadow-card backdrop-blur">{{ $announcement->published_at->translatedFormat('d M Y') }}</span>
    @endif
</div>

