{{-- Notifikasi terbaru pengguna; tiap item menautkan ke halaman pengaduan di panel milik pengguna itu. --}}
@props(['notifications', 'unreadCount', 'route', 'empty' => 'Belum ada notifikasi.'])

<section {{ $attributes }}>
    <div class="flex items-baseline justify-between">
        <h2 class="text-xl font-bold">Notifikasi
            @if ($unreadCount > 0)
                <span class="ml-1 rounded bg-primary-600 px-1.5 py-0.5 align-middle text-xs font-semibold text-white">{{ $unreadCount }}</span>
            @endif
        </h2>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifikasi.read') }}">
                @csrf
                <button class="link text-sm">Tandai dibaca</button>
            </form>
        @endif
    </div>
    <ul class="panel mt-3 divide-y divide-line">
        @forelse ($notifications as $notification)
            <li>
                <a href="{{ route($route, $notification->data['ticket_code']) }}" @class(['block px-4 py-3 hover:bg-paper', 'border-l-4 border-primary-600' => ! $notification->read_at])>
                    <span class="ticket block text-xs">{{ $notification->data['ticket_code'] }} · {{ $notification->created_at->diffForHumans() }}</span>
                    <span @class(['mt-0.5 block text-sm', 'font-semibold' => ! $notification->read_at, 'text-ink-700' => $notification->read_at])>{{ $notification->data['message'] }}</span>
                </a>
            </li>
        @empty
            <li class="px-4 py-6 text-sm text-ink-700">{{ $empty }}</li>
        @endforelse
    </ul>
</section>
