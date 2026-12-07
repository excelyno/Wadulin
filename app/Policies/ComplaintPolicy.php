<?php

namespace App\Policies;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /**
     * Owners see their own complaints, field officers see their assignments,
     * district officers see their district, and regency officers see everything.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        return match ($user->role) {
            UserRole::Masyarakat => $complaint->user_id === $user->id,
            UserRole::Petugas => $complaint->assigned_officer_id === $user->id,
            UserRole::AdminKecamatan => $complaint->district_id === $user->district_id,
            UserRole::AdminKabupaten => true,
        };
    }

    /**
     * Only admins change status manually. A field officer signs off their own
     * work through the "submit result" action instead, and "Selesai" is only
     * reachable through the district admin's verification.
     */
    public function updateStatus(User $user, Complaint $complaint): bool
    {
        if ($complaint->status->isFinal()) {
            return false;
        }

        return match ($user->role) {
            UserRole::AdminKecamatan => $complaint->district_id === $user->district_id,
            UserRole::AdminKabupaten => $complaint->isEscalated(),
            UserRole::Petugas, UserRole::Masyarakat => false,
        };
    }

    /**
     * Reporters may withdraw their complaint until an officer starts on it.
     */
    public function cancel(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id
            && $complaint->status === ComplaintStatus::Pending;
    }

    /**
     * Reporters rate a finished complaint once.
     */
    public function rate(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id
            && $complaint->status === ComplaintStatus::Selesai
            && $complaint->rating === null;
    }

    /**
     * A district may only hand over complaints it has not started on yet.
     */
    public function dispose(User $user, Complaint $complaint): bool
    {
        return match ($user->role) {
            UserRole::AdminKecamatan => $complaint->district_id === $user->district_id
                && $complaint->status === ComplaintStatus::Pending,
            UserRole::AdminKabupaten => $complaint->isEscalated()
                && $complaint->status === ComplaintStatus::Pending,
            UserRole::Petugas, UserRole::Masyarakat => false,
        };
    }

    /**
     * Hand a pending complaint to a field officer of the same district, or
     * reassign one in progress (e.g. the officer was deactivated or moved).
     */
    public function assign(User $user, Complaint $complaint): bool
    {
        if (! in_array($complaint->status, [ComplaintStatus::Pending, ComplaintStatus::Diproses], true)) {
            return false;
        }

        return match ($user->role) {
            UserRole::AdminKecamatan => $complaint->district_id === $user->district_id,
            UserRole::AdminKabupaten => $complaint->isEscalated(),
            UserRole::Petugas, UserRole::Masyarakat => false,
        };
    }

    /**
     * The assigned field officer sends proof of work on a complaint in progress.
     */
    public function submitResult(User $user, Complaint $complaint): bool
    {
        return $user->role === UserRole::Petugas
            && $complaint->assigned_officer_id === $user->id
            && $complaint->status === ComplaintStatus::Diproses;
    }

    /**
     * Audit a field result: accept it (closing the complaint) or send it back.
     * A field officer can never verify their own work.
     */
    public function verify(User $user, Complaint $complaint): bool
    {
        if ($complaint->status !== ComplaintStatus::MenungguVerifikasi) {
            return false;
        }

        return match ($user->role) {
            UserRole::AdminKecamatan => $complaint->district_id === $user->district_id,
            UserRole::AdminKabupaten => $complaint->isEscalated(),
            UserRole::Petugas, UserRole::Masyarakat => false,
        };
    }
}
