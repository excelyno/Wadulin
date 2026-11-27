<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Daftar tugas milik petugas yang sedang login.
     *
     * Query selalu dibatasi lewat scope assignedTo(), jadi petugas tidak
     * mungkin melihat pengaduan milik petugas lain.
     */
    public function index(Request $request): View
    {
        $officer = $request->user();

        $tasks = Complaint::query()
            ->assignedTo($officer)
            ->with(['category', 'district'])
            // Tugas yang masih perlu dikerjakan tampil paling atas.
            ->orderByRaw("CASE WHEN status = 'diproses' THEN 0 WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 2 END")
            ->latest('assigned_at')
            ->paginate(10);

        return view('petugas.tugas.index', [
            'tasks' => $tasks,
            'counts' => [
                'dikerjakan' => Complaint::query()->assignedTo($officer)
                    ->where('status', ComplaintStatus::Diproses)->count(),
                'menunggu' => Complaint::query()->assignedTo($officer)
                    ->where('status', ComplaintStatus::MenungguVerifikasi)->count(),
                'selesai' => Complaint::query()->assignedTo($officer)
                    ->where('status', ComplaintStatus::Selesai)->count(),
            ],
        ]);
    }

    /**
     * Detail tugas + form kirim hasil kerja.
     */
    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load([
            'category',
            'district',
            'user',
            'qrLocation',
            'attachments',
            'statusHistories' => fn ($query) => $query->where('is_public', true),
        ]);

        return view('petugas.tugas.show', [
            'complaint' => $complaint,
            'canSubmit' => Gate::allows('submitResult', $complaint),
        ]);
    }
}
