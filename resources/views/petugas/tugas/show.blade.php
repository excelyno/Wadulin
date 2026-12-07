@extends('layouts.petugas')

@php
    $fieldRounds = $complaint->fieldPhotoRounds();
    $proofPhotos = $complaint->attachments->filter(fn ($a) => $a->type === \App\Enums\AttachmentType::Bukti);
    $mapsUrl = 'https://www.google.com/maps/dir/?api=1&destination='.$complaint->latitude.','.$complaint->longitude;
@endphp

@section('title', $complaint->ticket_code)

@section('content')
    <a href="{{ route('petugas.tugas.index') }}" class="text-sm font-medium text-primary-700 hover:underline">&larr; Kembali ke tugas</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-mono text-sm text-ink-700">{{ $complaint->ticket_code }}</p>
            <h1 class="mt-1 text-xl font-extrabold">{{ $complaint->title }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ $complaint->category->name }} · Kec. {{ $complaint->district->name }}</p>
        </div>
        <x-status-badge :status="$complaint->status" :escalated="$complaint->isEscalated()" />
    </div>

    @if ($complaint->status === \App\Enums\ComplaintStatus::MenungguVerifikasi)
        <p class="alert-info mt-4" role="status">
            Hasil kerjamu sudah terkirim dan sedang diperiksa admin kecamatan. Tunggu konfirmasi sebelum menutup tugas ini.
        </p>
    @elseif ($complaint->status === \App\Enums\ComplaintStatus::Selesai)
        <p class="alert-success mt-4" role="status">Tugas selesai dan sudah diverifikasi admin kecamatan.</p>
    @elseif ($complaint->status === \App\Enums\ComplaintStatus::Ditolak)
        <p class="alert-error mt-4" role="alert">Pengaduan ini ditolak oleh admin kecamatan.</p>
    @endif

    <section class="panel mt-4 p-4">
        <h2 class="font-semibold">Lokasi &amp; laporan warga</h2>
        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $complaint->description }}</p>
        <dl class="mt-3 space-y-1 text-sm">
            <div><dt class="inline text-ink-700">Alamat: </dt><dd class="inline">{{ $complaint->address ?: '—' }}</dd></div>
            <div><dt class="inline text-ink-700">Pelapor: </dt><dd class="inline">{{ $complaint->is_anonymous ? 'Anonim' : $complaint->user->name }}</dd></div>
            @if ($complaint->qrLocation)
                <div><dt class="inline text-ink-700">Titik QR: </dt><dd class="inline">{{ $complaint->qrLocation->name }}</dd></div>
            @endif
        </dl>

        <div id="map" class="mt-3 h-56 overflow-hidden rounded-md border border-line"
             data-lat="{{ $complaint->latitude }}" data-lng="{{ $complaint->longitude }}"></div>
        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn btn-secondary mt-3 w-full">Buka rute di Google Maps</a>
    </section>

    @if ($proofPhotos->isNotEmpty())
        <section class="panel mt-4 p-4">
            <h2 class="font-semibold">Foto dari warga</h2>
            <div class="mt-3 grid grid-cols-2 gap-3">
                @foreach ($proofPhotos as $photo)
                    <a href="{{ Storage::disk('public')->url($photo->file_path) }}" target="_blank" rel="noopener">
                        <img src="{{ Storage::disk('public')->url($photo->file_path) }}" alt="Foto bukti {{ $complaint->ticket_code }}"
                             class="aspect-square w-full rounded-md object-cover">
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @foreach (['Bukti hasil kerja' => $fieldRounds['latest'], 'Foto sebelumnya (dikembalikan untuk revisi)' => $fieldRounds['earlier']] as $heading => $fieldPhotos)
        @if ($fieldPhotos->isNotEmpty())
            <section class="panel mt-4 p-4">
                <h2 class="font-semibold">{{ $heading }}</h2>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    @foreach ($fieldPhotos as $photo)
                        <a href="{{ Storage::disk('public')->url($photo->file_path) }}" target="_blank" rel="noopener">
                            <img src="{{ Storage::disk('public')->url($photo->file_path) }}" alt="Foto hasil {{ $complaint->ticket_code }}"
                                 class="aspect-square w-full rounded-md object-cover">
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    @if ($canSubmit)
        <section class="panel mt-4 p-4">
            <h2 class="font-semibold">Kirim hasil kerja</h2>
            <p class="mt-1 text-sm text-ink-700">Setelah dikirim, status berubah menjadi <strong>Menunggu Verifikasi</strong> dan admin kecamatan akan memeriksanya.</p>

            <form method="POST" action="{{ route('petugas.tugas.hasil', $complaint) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                @csrf
                <div>
                    <label for="field_note" class="field-label">Catatan pekerjaan</label>
                    <textarea id="field_note" name="field_note" rows="4" required minlength="10" maxlength="2000"
                              class="field-input mt-1 text-sm" placeholder="Contoh: Lubang sudah ditambal dengan aspal, permukaan rata dan sudah bisa dilalui.">{{ old('field_note') }}</textarea>
                </div>
                <div>
                    <label for="photos" class="field-label">Foto hasil kerja (minimal 1)</label>
                    <input id="photos" type="file" name="photos[]" accept="image/*" multiple required data-compress
                           class="field-input mt-1 text-sm">
                    <p class="field-hint">Format jpg, png, atau webp. Maksimal 5 foto. Foto besar dikecilkan otomatis.</p>
                </div>
                <button class="btn btn-primary w-full">Kirim hasil kerja</button>
            </form>
        </section>
    @endif

    <section class="panel mt-4 p-4">
        <h2 class="font-semibold">Riwayat</h2>
        <ol class="mt-3 space-y-3 border-l-2 border-line pl-4">
            @foreach ($complaint->statusHistories as $history)
                <li class="relative">
                    <span class="absolute -left-[23px] top-1.5 h-2.5 w-2.5 rounded-full bg-primary-600 ring-4 ring-white"></span>
                    <p class="text-xs text-ink-700">{{ $history->created_at->translatedFormat('d M Y, H.i') }} WIB</p>
                    <p class="text-sm font-medium">{{ $history->from_status ? $history->to_status->label() : 'Pengaduan diterima' }}</p>
                    @if ($history->note)
                        <p class="mt-1 text-sm text-ink-700">{{ $history->note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const el = document.getElementById('map');
            const latLng = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
            const map = L.map(el).setView(latLng, 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(map);
            L.marker(latLng).addTo(map);
        })();
    </script>
@endpush
