<?php

namespace App\Notifications;

use App\Models\Agency;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AgencyVerificationDecided extends Notification
{
    use Queueable;

    public function __construct(public Agency $agency) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->agency->isApproved();

        return [
            'type' => 'verifikasi_instansi',
            'agency_id' => $this->agency->id,
            'verification_status' => $this->agency->verification_status->value,
            'rejection_reason' => $this->agency->rejection_reason,
            'message' => $approved
                ? "Pendaftaran instansi \"{$this->agency->name}\" telah disetujui. Akun Anda kini aktif."
                : "Pendaftaran instansi \"{$this->agency->name}\" ditolak: {$this->agency->rejection_reason}",
        ];
    }
}
