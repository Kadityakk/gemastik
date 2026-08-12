<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Agency;
use App\Models\AgencyPerformanceSnapshot;
use App\Models\Report;
use App\Models\ReportRating;
use Illuminate\Support\Carbon;

class PerformanceService
{
    /**
     * Rapor kinerja publik sebuah instansi.
     *
     * Hanya laporan utama yang dihitung — laporan gabungan adalah pelapor
     * tambahan pada kasus yang sama, bukan pekerjaan terpisah.
     *
     * @param  string|null  $period  format YYYY-MM; null = seluruh waktu
     * @return array<string, mixed>
     */
    public function forAgency(Agency $agency, ?string $period = null): array
    {
        $reports = Report::query()
            ->canonical()
            ->forAgency($agency->id)
            ->when($period, fn ($query) => $this->scopeToPeriod($query, $period))
            ->get([
                'id', 'status', 'sla_deadline', 'completed_at', 'reporter_count', 'created_at',
            ]);

        $byStatus = $reports->groupBy(fn (Report $report) => $report->status->value);
        $completed = $byStatus->get(ReportStatus::Selesai->value, collect());

        $onTime = $completed->filter(
            fn (Report $report) => $report->sla_deadline !== null
                && $report->completed_at !== null
                && $report->completed_at->lessThanOrEqualTo($report->sla_deadline),
        );

        $delays = $completed
            ->map(fn (Report $report) => $report->delayDays())
            ->filter(fn (?float $days) => $days !== null && $days > 0);

        $overdueOpen = $reports->filter(fn (Report $report) => $report->isOverdue());

        $avgRating = ReportRating::query()
            ->whereIn('report_id', $reports->pluck('id'))
            ->avg('rating');

        return [
            'agency' => [
                'id' => $agency->id,
                'name' => $agency->name,
                'coverage_area' => $agency->coverage_area,
            ],
            'period' => $period ?? 'all-time',
            'total_reports' => $reports->count(),
            'by_status' => collect(ReportStatus::cases())
                ->mapWithKeys(fn (ReportStatus $status) => [
                    $status->value => $byStatus->get($status->value, collect())->count(),
                ])
                ->all(),
            'completed_reports' => $completed->count(),
            'on_time_reports' => $onTime->count(),
            'on_time_percentage' => $completed->isEmpty()
                ? 0.0
                : round($onTime->count() / $completed->count() * 100, 2),
            'avg_delay_days' => $delays->isEmpty() ? 0.0 : round($delays->avg(), 2),
            'overdue_open_reports' => $overdueOpen->count(),
            'avg_rating' => $avgRating !== null ? round((float) $avgRating, 2) : null,
            'total_reporters' => (int) $reports->sum('reporter_count'),
        ];
    }

    /**
     * Simpan rapor kinerja sebuah periode sebagai snapshot historis.
     */
    public function snapshot(Agency $agency, ?string $period = null): AgencyPerformanceSnapshot
    {
        $period ??= now()->format('Y-m');
        $stats = $this->forAgency($agency, $period);

        return AgencyPerformanceSnapshot::updateOrCreate(
            ['agency_id' => $agency->id, 'period' => $period],
            [
                'total_reports' => $stats['total_reports'],
                'completed_reports' => $stats['completed_reports'],
                'on_time_percentage' => $stats['on_time_percentage'],
                'avg_delay_days' => $stats['avg_delay_days'],
                'avg_rating' => $stats['avg_rating'],
            ],
        );
    }

    protected function scopeToPeriod($query, string $period)
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();

        return $query->whereBetween('created_at', [$start, $start->copy()->endOfMonth()]);
    }
}
