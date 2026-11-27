<?php

namespace App\Http\Resources;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A complaint on the officers' live map, with exact location and SLA state.
 *
 * @mixin Complaint
 */
class AdminMapMarkerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isOpen = in_array($this->status, ComplaintStatus::open(), true);
        $photo = $this->attachments->first();

        return [
            'ticket' => $this->ticket_code,
            'title' => $this->title,
            'category' => ['id' => $this->category_id, 'name' => $this->category->name],
            'district' => $this->district->name,
            'address' => $this->address,
            'lat' => (float) $this->latitude,
            'lng' => (float) $this->longitude,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'color' => $this->status->hexColor(),
            'is_open' => $isOpen,
            'is_overdue' => $isOpen && $this->due_at?->isPast(),
            'is_escalated' => $this->isEscalated(),
            'due_at' => $this->due_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'photo' => $photo ? Storage::disk('public')->url($photo->file_path) : null,
            'url' => route($request->user()->role->panelPrefix().'.pengaduan.show', $this->resource),
        ];
    }
}
