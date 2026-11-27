<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Memberi tahu admin kecamatan bahwa petugas lapangan sudah mengirim
 * hasil kerja dan pengaduan siap diaudit.
 */
class ComplaintAwaitingVerification extends Notification
{
    use Queueable;

    public function __construct(public Complaint $complaint, public User $officer) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{ticket_code: string, title: string, status: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_code' => $this->complaint->ticket_code,
            'title' => $this->complaint->title,
            'status' => $this->complaint->status->value,
            'message' => "Hasil kerja {$this->complaint->ticket_code} dari {$this->officer->name} menunggu verifikasi Anda.",
        ];
    }
}
