<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportCategory;
use Illuminate\Support\Carbon;

class SlaService
{
    /**
     * Batas waktu penanganan sebuah laporan, dihitung dari SLA kategorinya.
     */
    public function deadlineFor(?ReportCategory $category, ?Carbon $from = null): Carbon
    {
        $days = $category?->default_sla_days ?: config('baiki.sla.default_days');

        return ($from ?? now())->copy()->addDays($days)->endOfDay();
    }

    /**
     * Isi sla_deadline laporan bila belum ada (tanpa menyimpan).
     */
    public function applyTo(Report $report): Report
    {
        if ($report->sla_deadline === null) {
            $report->sla_deadline = $this->deadlineFor(
                $report->category ?? ReportCategory::find($report->category_id),
                $report->created_at ? Carbon::parse($report->created_at) : null,
            );
        }

        return $report;
    }

    public function reminderThreshold(): Carbon
    {
        return now()->addDays(config('baiki.sla.reminder_days_before'))->endOfDay();
    }
}
