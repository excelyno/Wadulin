@props(['complaint'])

@php
    $dueAt = $complaint->due_at;
    // SLA hanya berlaku untuk status terbuka; `menunggu_verifikasi` sudah
    // bukan tanggung jawab petugas lapangan.
    $isTracked = in_array($complaint->status, \App\Enums\ComplaintStatus::open(), true);
    $isWaitingVerification = $complaint->status === \App\Enums\ComplaintStatus::MenungguVerifikasi;
    $chip = 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap';
@endphp

@if ($isWaitingVerification)
    <span class="{{ $chip }} bg-status-menunggu_verifikasi-bg text-status-menunggu_verifikasi"><x-icon name="clipboard" class="size-3" />Menunggu audit</span>
@elseif (! $isTracked)
    <span class="text-xs text-ink-300">—</span>
@elseif ($dueAt->isPast())
    <span class="{{ $chip }} bg-status-ditolak-bg text-status-ditolak"><x-icon name="clock" class="size-3" />Terlambat {{ max(1, (int) $dueAt->diffInDays(now())) }} hari</span>
@elseif ($dueAt->lte(now()->addDay()))
    <span class="{{ $chip }} bg-status-pending-bg text-status-pending"><x-icon name="clock" class="size-3" />≤ 24 jam</span>
@else
    <span class="{{ $chip }} bg-status-selesai-bg text-status-selesai"><x-icon name="clock" class="size-3" />Aman · {{ (int) now()->diffInDays($dueAt) }} hari</span>
@endif

