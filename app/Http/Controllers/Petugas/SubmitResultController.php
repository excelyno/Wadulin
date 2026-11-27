<?php

namespace App\Http\Controllers\Petugas;

use App\Enums\AttachmentType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitComplaintResultRequest;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintAwaitingVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SubmitResultController extends Controller
{
    /**
     * Petugas mengirim bukti hasil kerja. Status otomatis berpindah ke
     * "Menunggu Verifikasi" — petugas tidak pernah bisa men-set "Selesai".
     */
    public function __invoke(SubmitComplaintResultRequest $request, Complaint $complaint): RedirectResponse
    {
        $officer = $request->user();

        DB::transaction(function () use ($request, $complaint, $officer): void {
            $complaint->submitFieldResult($officer, $request->validated('field_note'));

            foreach ($request->file('photos', []) as $photo) {
                $complaint->attachments()->create([
                    'type' => AttachmentType::Hasil,
                    'file_path' => $photo->store('complaints/'.$complaint->ticket_code, 'public'),
                    'mime_type' => $photo->getMimeType(),
                    'size_kb' => (int) ceil($photo->getSize() / 1024),
                    'uploaded_by' => $officer->id,
                ]);
            }
        });

        // Beri tahu seluruh admin kecamatan bahwa hasil kerja siap diaudit.
        $admins = User::query()
            ->where('role', UserRole::AdminKecamatan)
            ->where('district_id', $complaint->district_id)
            ->where('is_active', true)
            ->get();

        Notification::send($admins, new ComplaintAwaitingVerification($complaint, $officer));

        return redirect()
            ->route('petugas.tugas.show', $complaint)
            ->with('success', 'Hasil kerja terkirim. Menunggu verifikasi admin kecamatan.');
    }
}
