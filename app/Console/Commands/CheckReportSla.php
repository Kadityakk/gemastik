<?php

namespace App\Console\Commands;

use App\Enums\EscalationType;
use App\Models\EscalationLog;
use App\Models\Report;
use App\Models\User;
use App\Notifications\SlaEscalated;
use App\Notifications\SlaReminder;
use App\Services\SlaService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class CheckReportSla extends Command
{
    protected $signature = 'reports:check-sla';

    protected $description = 'Kirim reminder laporan yang mendekati batas SLA dan eskalasi laporan yang terlambat';

    public function handle(SlaService $sla): int
    {
        $reminded = $this->sendReminders($sla);
        $escalated = $this->escalateOverdue();

        $this->info("Reminder SLA terkirim: {$reminded}. Eskalasi laporan terlambat: {$escalated}.");

        return self::SUCCESS;
    }

    /**
     * Reminder H-2 (dapat dikonfigurasi) sebelum batas SLA, satu kali per laporan.
     */
    protected function sendReminders(SlaService $sla): int
    {
        $reports = Report::query()
            ->canonical()
            ->open()
            ->whereNull('sla_reminded_at')
            ->whereNotNull('sla_deadline')
            ->whereBetween('sla_deadline', [now(), $sla->reminderThreshold()])
            ->with('agency')
            ->get();

        foreach ($reports as $report) {
            $staff = $this->agencyStaff($report);

            if ($staff->isNotEmpty()) {
                Notification::send($staff, new SlaReminder($report));
            }

            $report->forceFill(['sla_reminded_at' => now()])->save();
        }

        return $reports->count();
    }

    /**
     * Laporan yang melewati batas SLA tanpa penyelesaian dieskalasi ke admin
     * instansi dan masuk Daftar Terlambat Publik.
     */
    protected function escalateOverdue(): int
    {
        $reports = Report::query()
            ->canonical()
            ->open()
            ->whereNull('sla_escalated_at')
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->with('agency')
            ->get();

        foreach ($reports as $report) {
            $admins = $report->agency?->admins()->get() ?? collect();
            $reason = "Batas SLA terlampaui pada {$report->sla_deadline?->format('d/m/Y')} tanpa penyelesaian.";

            EscalationLog::create([
                'report_id' => $report->id,
                'escalated_to' => $admins->first()?->id,
                'type' => EscalationType::Sla,
                'reason' => $reason,
                'escalated_at' => now(),
            ]);

            $recipients = $admins->isNotEmpty() ? $admins : $this->agencyStaff($report);

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new SlaEscalated($report, $reason));
            }

            $report->forceFill(['sla_escalated_at' => now()])->save();
        }

        return $reports->count();
    }

    /**
     * @return Collection<int, User>
     */
    protected function agencyStaff(Report $report): Collection
    {
        return $report->agency?->users()->get() ?? collect();
    }
}
