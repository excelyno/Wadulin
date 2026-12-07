<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\View\View;

class PublicMapController extends Controller
{
    /**
     * Public live map. Pins arrive from the feed endpoint and never expose the reporter.
     */
    public function __invoke(): View
    {
        $publicComplaints = fn () => Complaint::query()->whereIn('status', ComplaintStatus::publicMap());
        $periodStart = now()->subDays(30);
        $recent = $publicComplaints()->where('created_at', '>=', $periodStart)->count();
        $previous = $publicComplaints()->where('created_at', '>=', $periodStart->copy()->subDays(30))->where('created_at', '<', $periodStart)->count();

        return view('map', [
            'totals' => [
                'recent' => $recent,
                'change_percentage' => $previous === 0 ? null : (int) round(($recent - $previous) / $previous * 100),
            ],
        ]);
    }
}
