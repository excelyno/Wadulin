<?php

namespace App\Http\Resources;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A complaint as a guest sees it on the public map: no reporter, no exact address.
 *
 * @mixin Complaint
 */
class PublicMapMarkerResource extends JsonResource
{
    /**
     * Coordinates are rounded to about 100 m so a pin never points at a house.
     */
    private const COORDINATE_PRECISION = 3;

    /**
     * @return array{ticket: string, title: string, category: string, district: string, lat: float, lng: float, status: string, status_label: string, color: string, created_at: string, url: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'ticket' => $this->ticket_code,
            'title' => $this->title,
            'category' => $this->category->name,
            'district' => $this->district->name,
            'lat' => round((float) $this->latitude, self::COORDINATE_PRECISION),
            'lng' => round((float) $this->longitude, self::COORDINATE_PRECISION),
            'status' => $this->status->value,
            'status_label' => $this->status->publicLabel(),
            'color' => $this->status->hexColor(),
            'created_at' => $this->created_at->toIso8601String(),
            'url' => route('lacak', ['kode' => $this->ticket_code]),
        ];
    }
}
