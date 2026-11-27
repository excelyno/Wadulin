<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintVerificationRequest;
use App\Models\Complaint;
use App\Notifications\ComplaintAssigned;
use App\Notifications\ComplaintUpdated;
use Illuminate\Http\RedirectResponse;

class ComplaintVerificationController extends Controller
{
    /**
     * Admin kecamatan mengaudit hasil kerja lapangan:
     * - "terima"  -> status Selesai (hanya jalur ini yang bisa menutup pengaduan)
     * - "revisi"  -> status kembali Diproses agar petugas memperbaiki hasilnya
     */
    public function __invoke(StoreComplaintVerificationRequest $request, Complaint $complaint): RedirectResponse
    {
        $admin = $request->user();
        $isAccept = $request->validated('action') === StoreComplaintVerificationRequest::ACTION_ACCEPT;

        if ($isAccept) {
            $complaint->verifyBy(
                $admin,
                $request->validated('note') ?: null,
                $request->boolean('is_public', true),
            );

            $complaint->user->notify(new ComplaintUpdated(
                $complaint,
                'Pengaduan kamu sudah selesai dan diverifikasi petugas kecamatan.',
            ));

            $message = "Hasil kerja {$complaint->ticket_code} diverifikasi. Pengaduan selesai.";
        } else {
            $complaint->rejectFieldResultBy($admin, $request->validated('note'));

            $complaint->assignedOfficer?->notify(new ComplaintAssigned(
                $complaint,
                "Hasil kerja {$complaint->ticket_code} perlu revisi: {$request->validated('note')}",
            ));

            $message = "Hasil kerja {$complaint->ticket_code} dikembalikan ke petugas untuk revisi.";
        }

        return back()->with('success', $message);
    }
}
