<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintAssignmentRequest;
use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintAssigned;
use Illuminate\Http\RedirectResponse;

class ComplaintAssignmentController extends Controller
{
    /**
     * Admin kecamatan menugaskan petugas lapangan. Status otomatis
     * bergerak dari Pending ke Diproses.
     */
    public function __invoke(StoreComplaintAssignmentRequest $request, Complaint $complaint): RedirectResponse
    {
        $officer = User::findOrFail($request->validated('assigned_officer_id'));

        $complaint->assignTo($officer, $request->user());

        $officer->notify(new ComplaintAssigned(
            $complaint,
            "Anda mendapat tugas baru {$complaint->ticket_code}: {$complaint->title}.",
        ));

        return back()->with('success', "Pengaduan {$complaint->ticket_code} ditugaskan ke {$officer->name}.");
    }
}
