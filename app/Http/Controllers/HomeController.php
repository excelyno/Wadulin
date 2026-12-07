<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Announcement;
use App\Models\Complaint;
use App\Models\District;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Seconds the landing page statistics are reused between visitors.
     */
    private const STATS_SECONDS = 60;

    /**
     * Public landing page with live statistics.
     */
    public function __invoke(): View
    {
        // shortcut: masih membaca semua aduan Selesai sekali per menit; pindah ke agregat SQL bila jumlahnya ratusan ribu.
        $stats = Cache::remember('beranda:stats', self::STATS_SECONDS, function (): array {
            $statusCounts = Complaint::query()
                ->toBase()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $finished = Complaint::query()
                ->where('status', ComplaintStatus::Selesai)
                ->whereNotNull('resolved_at')
                ->get(['created_at', 'resolved_at', 'due_at']);

            return [
                'total' => (int) $statusCounts->sum(),
                'pending' => (int) ($statusCounts[ComplaintStatus::Pending->value] ?? 0),
                'diproses' => (int) ($statusCounts[ComplaintStatus::Diproses->value] ?? 0),
                'menunggu_verifikasi' => (int) ($statusCounts[ComplaintStatus::MenungguVerifikasi->value] ?? 0),
                'selesai' => (int) ($statusCounts[ComplaintStatus::Selesai->value] ?? 0),
                'within_sla_percentage' => $finished->isEmpty() ? null
                    : (int) round($finished->filter(fn (Complaint $complaint): bool => $complaint->resolved_at->lte($complaint->due_at))->count() / $finished->count() * 100),
                'average_days' => $finished->isEmpty() ? null
                    : round($finished->avg(fn (Complaint $complaint): float => $complaint->created_at->diffInHours($complaint->resolved_at) / 24), 1),
                'districts' => District::count(),
                'district_counts' => Complaint::query()
                    ->toBase()
                    ->whereIn('status', ComplaintStatus::publicMap())
                    ->selectRaw('district_id, count(*) as total')
                    ->groupBy('district_id')
                    ->pluck('total', 'district_id')
                    ->map(fn (int|string $total): int => (int) $total)
                    ->all(),
            ];
        });

        return view('beranda', [
            'stats' => $stats,
            'horizon' => Complaint::query()
                ->with(['category:id,name', 'district:id,name'])
                ->whereIn('status', ComplaintStatus::publicMap())
                ->latest()
                ->limit(40)
                ->get(['id', 'ticket_code', 'title', 'category_id', 'district_id', 'status', 'due_at', 'created_at']),
            'announcements' => Announcement::published()->latest('published_at')->limit(3)->get(),
            'recentComplaints' => Complaint::query()
                ->with(['category:id,name', 'district:id,name'])
                ->where('status', '!=', ComplaintStatus::Dibatalkan)
                ->latest()
                ->limit(6)
                ->get(['id', 'ticket_code', 'title', 'category_id', 'district_id', 'status', 'escalated_at', 'created_at']),
        ]);
    }
}
