@props(['complaint'])

@php
    $dueAt = $complaint->due_at;
    // SLA hanya berlaku untuk status terbuka; `menunggu_verifikasi` sudah
    // bukan tanggung jawab petugas lapangan.
    $isTracked = in_array($complaint->status, \App\Enums\ComplaintStatus::open(), true);
    $isWaitingVerification = $complaint->status === \App\Enums\ComplaintStatus::MenungguVerifikasi;
@endphp

@if ($isWaitingVerification)
    <span class="inline-flex rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-800">
        Menunggu audit
    </span>
@elseif (! $isTracked)
    <span class="text-xs text-slate-400">—</span>
@elseif ($dueAt->isPast())
    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">
        Terlambat {{ max(1, (int) $dueAt->diffInDays(now())) }} hari
    </span>
@elseif ($dueAt->lte(now()->addDay()))
    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
        ≤ 24 jam
    </span>
@else
    <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
        Aman · {{ (int) now()->diffInDays($dueAt) }} hari
    </span>
@endif
