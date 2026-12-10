<a href="{{ route('pengumuman.show', $announcement) }}" class="card card-hover group flex flex-col overflow-hidden">
    <x-announcement-cover :announcement="$announcement" class="border-b border-border" />
    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-bold leading-snug text-ink-900 group-hover:text-primary-700">{{ $announcement->title }}</h3>
        @if ($announcement->excerpt)
            <p class="mt-2 line-clamp-3 text-sm text-ink-700">{{ $announcement->excerpt }}</p>
        @endif
        <span class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-primary-700">Selengkapnya <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" /></span>
    </div>
</a>

