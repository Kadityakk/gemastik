<?php

namespace App\Services;

use App\Enums\EscalationType;
use App\Models\EscalationLog;
use App\Models\Report;
use App\Notifications\VolumeAlert;
use Illuminate\Support\Facades\Notification;

class VolumeAlertService
{
    /**
     * Kirim reminder ke instansi bila jumlah pelapor pada satu grup laporan
     * melewati ambang batas kategorinya.
     *
     * Reminder di-throttle: selama jendela throttle masih berjalan, laporan
     * baru yang bergabung ke grup yang sama tidak memicu notifikasi lagi.
     *
     * @return bool true bila reminder benar-benar dikirim.
     */
    public function evaluate(Report $report): bool
    {
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        if ($root === null || $root->status->isFinal()) {
            return false;
        }

        $threshold = $root->loadMissing('category')->category?->duplicate_alert_threshold;

        if ($threshold === null || $root->reporter_count < $threshold) {
            return false;
        }

        if ($this->isThrottled($root)) {
            return false;
        }

        $reason = "Laporan dilaporkan oleh {$root->reporter_count} warga (ambang batas: {$threshold}).";

        EscalationLog::create([
            'report_id' => $root->id,
            'escalated_to' => $root->agency?->admins()->first()?->id,
            'type' => EscalationType::Volume,
            'reason' => $reason,
            'escalated_at' => now(),
        ]);

        $staff = $root->agency?->users()->get() ?? collect();

        if ($staff->isNotEmpty()) {
            Notification::send($staff, new VolumeAlert($root, $root->reporter_count, $threshold));
        }

        $root->forceFill(['volume_alerted_at' => now()])->save();

        return true;
    }

    protected function isThrottled(Report $root): bool
    {
        if ($root->volume_alerted_at === null) {
            return false;
        }

        $hours = (int) config('baiki.volume_alert_throttle_hours');

        return $root->volume_alerted_at->addHours($hours)->isFuture();
    }
}
