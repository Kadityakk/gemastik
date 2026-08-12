<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;

class AgencyInboxService
{
    /**
     * Laporan masuk milik satu instansi, sudah terfilter.
     *
     * Hanya laporan utama: laporan gabungan adalah pelapor tambahan pada kasus
     * yang sama, bukan pekerjaan terpisah.
     *
     * @param  array<string, mixed>  $filters
     */
    public function query(int $agencyId, array $filters = []): Builder
    {
        return Report::query()
            ->canonical()
            ->forAgency($agencyId)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($filters['area'] ?? null, fn ($q, $area) => $q->where('address_text', 'like', "%{$area}%"))
            ->tap(fn ($q) => $this->applySort($q, $filters['sort'] ?? 'terbaru'));
    }

    /**
     * Statistik ringkas untuk bagian atas dashboard instansi.
     *
     * @return array<string, int>
     */
    public function stats(int $agencyId): array
    {
        $base = fn () => Report::query()->canonical()->forAgency($agencyId);

        $counts = $base()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = fn (ReportStatus $status) => (int) $counts->get($status->value, 0);

        return [
            'baru_masuk' => $count(ReportStatus::BaruMasuk),
            'diverifikasi' => $count(ReportStatus::Diverifikasi),
            'dalam_pengerjaan' => $count(ReportStatus::DalamPengerjaan),
            'selesai' => $count(ReportStatus::Selesai),
            'ditolak' => $count(ReportStatus::Ditolak),
            'dalam_proses' => $count(ReportStatus::Diverifikasi) + $count(ReportStatus::DalamPengerjaan),
            'terlambat_sla' => $base()
                ->open()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->count(),
        ];
    }

    /**
     * Tandai laporan yang jumlah pelapornya melewati ambang batas kategori,
     * agar bisa diberi label mencolok di daftar laporan masuk.
     */
    public function markHighVolume(Report $report): Report
    {
        $report->status_label = $report->status->label();
        $report->is_overdue = $report->isOverdue();
        $report->is_high_volume = $report->category !== null
            && $report->reporter_count >= $report->category->duplicate_alert_threshold;

        return $report;
    }

    protected function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'terlama' => $query->oldest(),
            'terbanyak_pelapor' => $query->orderByDesc('reporter_count')->latest(),
            'sla_terdekat' => $query->orderByRaw('sla_deadline is null')->orderBy('sla_deadline'),
            default => $query->latest(),
        };
    }
}
