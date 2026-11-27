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

        $tasks = fn () => Complaint::query()->assignedTo($officer);

        return view('petugas.beranda', [
            'officer' => $officer,
            'counts' => [
                'dikerjakan' => $tasks()->where('status', ComplaintStatus::Diproses)->count(),
                'menunggu' => $tasks()->where('status', ComplaintStatus::MenungguVerifikasi)->count(),
                'selesai' => $tasks()->where('status', ComplaintStatus::Selesai)->count(),
            ],
            // Tugas yang perlu dikerjakan atau baru dikembalikan untuk revisi.
            'aktif' => $tasks()
                ->with(['category', 'district'])
                ->where('status', ComplaintStatus::Diproses)
                ->orderBy('due_at')
                ->limit(5)
                ->get(),
        ]);
    }
}
