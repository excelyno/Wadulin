<a href="{{ route('pengaduan.show', $complaint) }}" class="group flex items-start justify-between gap-4 px-5 py-4 transition-colors duration-150 hover:bg-primary-50/60">
    <span class="min-w-0">
        <span class="ticket block text-xs">{{ $complaint->ticket_code }}</span>
        <span class="block truncate font-semibold group-hover:text-primary-700">{{ $complaint->title }}</span>
        <span class="block text-sm text-ink-700">{{ $complaint->category->name }} · Kec. {{ $complaint->district->name }} · {{ $complaint->created_at->diffForHumans() }}</span>
    </span>
    <x-status-badge :status="$complaint->status" class="shrink-0" />
</a>

