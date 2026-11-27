<?php

namespace App\Http\Resources;

use App\Models\ComplaintStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One status change shown in a live map's activity feed. Never includes the note or the officer.
 *
 * @mixin ComplaintStatusHistory
 */
class MapActivityResource extends JsonResource
{
    /**
     * @return array{ticket: string, title: string, district: string, status: string, is_new: bool, color: string, at: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'ticket' => $this->complaint->ticket_code,
            'title' => $this->complaint->title,
            'district' => $this->complaint->district->name,
            'status' => $this->to_status->value,
            'is_new' => $this->from_status === null,
            'color' => $this->to_status->hexColor(),
            'at' => $this->created_at->toIso8601String(),
        ];
    }
}
