<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttachmentType;
use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminMapMarkerResource;
use App\Http\Resources\MapActivityResource;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LiveMapFeedController extends Controller
{
    /**
     * Live snapshot for the officers' map. Open complaints are always included;
     * finished ones only when they were closed within the chosen range.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rentang' => ['nullable', Rule::in(['24jam', '7hari', '30hari'])],
        ]);

        $user = $request->user();

        $closedSince = match ($validated['rentang'] ?? '7hari') {
            '24jam' => now()->subDay(),
            '7hari' => now()->subWeek(),
            '30hari' => now()->subDays(30),
        };

        $markers = Complaint::query()
            ->visibleTo($user)
            ->with([
                'category:id,name',
                'district:id,name',
                'attachments' => fn ($query) => $query->where('type', AttachmentType::Bukti)->oldest('id'),
            ])
            ->where(fn ($query) => $query
                ->whereIn('status', [...ComplaintStatus::open(), ComplaintStatus::MenungguVerifikasi])
                ->orWhere(fn ($query) => $query
                    ->whereIn('status', [ComplaintStatus::Selesai, ComplaintStatus::Ditolak])
                    ->where('resolved_at', '>=', $closedSince)))
            ->latest()
            ->limit(1000)
            ->get();

        $activity = ComplaintStatusHistory::query()
            ->with(['complaint:id,ticket_code,title,district_id', 'complaint.district:id,name'])
            ->whereHas('complaint', fn ($query) => $query->visibleTo($user))
            ->latest()
            ->latest('id')
            ->limit(8)
            ->get();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'counts' => [
                'today' => Complaint::query()->visibleTo($user)->where('created_at', '>=', today())->count(),
                'active' => Complaint::query()->visibleTo($user)->whereIn('status', ComplaintStatus::open())->count(),
                'overdue' => Complaint::query()->visibleTo($user)->overdue()->count(),
                'escalated' => Complaint::query()->visibleTo($user)->whereIn('status', ComplaintStatus::open())->whereNotNull('escalated_at')->count(),
            ],
            'markers' => AdminMapMarkerResource::collection($markers)->resolve($request),
            'activity' => MapActivityResource::collection($activity)->resolve($request),
        ]);
    }
}
