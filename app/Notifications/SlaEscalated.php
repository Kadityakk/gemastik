<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SlaEscalated extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public string $reason,
    ) {}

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
        return [
            'type' => 'sla_eskalasi',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'sla_deadline' => $this->report->sla_deadline?->toIso8601String(),
            'reason' => $this->reason,
            'message' => "Laporan \"{$this->report->title}\" melewati batas SLA dan masuk Daftar Terlambat Publik.",
        ];
    }
}
