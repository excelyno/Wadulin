<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Ringkasan singkat tugas petugas lapangan.
     */
    public function __invoke(Request $request): View
    {
        $officer = $request->user();

        return view('petugas.beranda', [
            'officer' => $officer,
            'counts' => Complaint::taskCountsFor($officer),
            // Tugas yang perlu dikerjakan atau baru dikembalikan untuk revisi.
            'aktif' => Complaint::query()
                ->assignedTo($officer)
                ->with(['category', 'district'])
                ->where('status', ComplaintStatus::Diproses)
                ->orderBy('due_at')
                ->limit(5)
                ->get(),
            'notifications' => $officer->notifications()->latest()->limit(5)->get(),
            'unreadNotificationCount' => $officer->unreadNotifications()->count(),
        ]);
    }
}
