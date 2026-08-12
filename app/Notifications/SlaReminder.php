<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SlaReminder extends Notification
{
    use Queueable;

    public function __construct(public Report $report) {}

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
            'type' => 'sla_reminder',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'sla_deadline' => $this->report->sla_deadline?->toIso8601String(),
            'message' => "Laporan \"{$this->report->title}\" mendekati batas SLA. Segera tindak lanjuti.",
        ];
    }
}
