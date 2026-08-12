<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public ReportStatus $status,
        public ?string $note = null,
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
            'type' => 'status_laporan',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'note' => $this->note,
            'message' => "Laporan \"{$this->report->title}\" kini berstatus {$this->status->label()}.",
        ];
    }
}
