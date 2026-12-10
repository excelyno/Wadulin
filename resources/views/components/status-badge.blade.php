@props(['status', 'escalated' => false])

@php
    $classes = match ($status) {
        \App\Enums\ComplaintStatus::Pending => 'bg-status-pending-bg text-status-pending',
        \App\Enums\ComplaintStatus::Diproses => 'bg-status-diproses-bg text-status-diproses',
        \App\Enums\ComplaintStatus::MenungguVerifikasi => 'bg-status-menunggu_verifikasi-bg text-status-menunggu_verifikasi',
        \App\Enums\ComplaintStatus::Selesai => 'bg-status-selesai-bg text-status-selesai',
        \App\Enums\ComplaintStatus::Ditolak => 'bg-status-ditolak-bg text-status-ditolak',
        \App\Enums\ComplaintStatus::Dibatalkan => 'bg-surface-muted text-ink-500 ring-1 ring-border',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1']) }}>
    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $classes }}">
        <span class="size-1.5 rounded-full" style="background: {{ $status->hexColor() }}"></span>
        {{ $status->label() }}
    </span>
    @if ($escalated)
        <span class="inline-flex items-center gap-1 rounded-full bg-status-eskalasi px-2.5 py-0.5 text-xs font-semibold text-white"><x-icon name="alert" class="size-3" />Tereskalasi</span>
    @endif
</span>

