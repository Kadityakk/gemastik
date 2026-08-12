<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VolumeAlert extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public int $reporterCount,
        public int $threshold,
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
            'type' => 'volume_alert',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'reporter_count' => $this->reporterCount,
            'threshold' => $this->threshold,
            'message' => "Laporan \"{$this->report->title}\" sudah dilaporkan oleh {$this->reporterCount} warga. Segera tindak lanjuti.",
        ];
    }
}
