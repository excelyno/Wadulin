<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Http\Resources\MapActivityResource;
use App\Http\Resources\PublicMapMarkerResource;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicMapFeedController extends Controller
{
    /**
     * Seconds a snapshot is reused, so many guests polling cost one set of queries.
     */
    private const SNAPSHOT_SECONDS = 15;

    /**
     * Live snapshot for the public map: pins, counters and recent status changes.
     * Never exposes the reporter, the officer, notes or exact coordinates.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $snapshot = Cache::remember('peta:snapshot', self::SNAPSHOT_SECONDS, function () use ($request): array {
            $publicStatuses = ComplaintStatus::publicMap();

            $statusCounts = Complaint::query()
                ->toBase()
                ->selectRaw('status, count(*) as total')
                ->whereIn('status', $publicStatuses)
                ->groupBy('status')
                ->pluck('total', 'status');

            $markers = Complaint::query()
                ->with(['category:id,name', 'district:id,name'])
                ->whereIn('status', $publicStatuses)
                ->latest()
                ->limit(500)
                ->get(['id', 'ticket_code', 'title', 'category_id', 'district_id', 'latitude', 'longitude', 'status', 'created_at']);

            $activity = ComplaintStatusHistory::query()
                ->with(['complaint:id,ticket_code,title,district_id', 'complaint.district:id,name'])
                ->where('is_public', true)
                ->whereIn('to_status', $publicStatuses)
                ->whereHas('complaint', fn ($query) => $query->whereIn('status', $publicStatuses))
                ->latest()
                ->latest('id')
                ->limit(8)
                ->get();

            return [
                'generated_at' => now()->toIso8601String(),
                'counts' => [
                    'pending' => (int) ($statusCounts[ComplaintStatus::Pending->value] ?? 0),
                    'diproses' => (int) ($statusCounts[ComplaintStatus::Diproses->value] ?? 0),
                    'selesai' => (int) ($statusCounts[ComplaintStatus::Selesai->value] ?? 0),
                    'today' => Complaint::query()->whereIn('status', $publicStatuses)->where('created_at', '>=', today())->count(),
                ],
                'markers' => PublicMapMarkerResource::collection($markers)->resolve($request),
                'activity' => MapActivityResource::collection($activity)->resolve($request),
            ];
        });

        return response()->json($snapshot)->setPublic()->setMaxAge(self::SNAPSHOT_SECONDS);
    }
}
