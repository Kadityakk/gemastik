<?php

namespace App\Livewire\Publik;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Models\Agency;
use App\Models\Report;
use App\Services\PerformanceService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Rapor Kinerja Publik')]
class RaporKinerja extends Component
{
    #[Url]
    public string $period = '';

    /** Kabupaten/kota Bali; string kosong berarti seluruh Bali. */
    #[Url]
    public string $regency = '';

    public function pilihDaerah(string $regency): void
    {
        $this->regency = $this->regency === $regency ? '' : $regency;
    }

    public function render(PerformanceService $performance)
    {
        $period = $this->period !== '' ? $this->period : null;

        $agencies = Agency::query()
            ->approved()
            ->when($this->regency !== '', fn ($query) => $query->inRegency($this->regency))
            ->orderBy('name')
            ->get()
            ->map(fn (Agency $agency) => $performance->forAgency($agency, $period))
            ->sortByDesc('on_time_percentage')
            ->values();

        return view('livewire.publik.rapor-kinerja', [
            'agencies' => $agencies,
            'summary' => $this->summarise($agencies),
            'statusSegments' => $this->statusSegments($agencies),
            'lateReports' => $this->lateReports(),
            'regencies' => BaliRegency::sorted(),
            'periods' => collect(range(0, 5))
                ->map(fn (int $monthsAgo) => now()->subMonths($monthsAgo)->format('Y-m')),
        ]);
    }

    /**
     * Ringkasan seluruh instansi dalam cakupan filter.
     *
     * Ketepatan SLA agregat dihitung dari jumlah laporan, bukan rata-rata
     * persentase antar instansi — instansi dengan 2 laporan tidak boleh punya
     * bobot yang sama dengan instansi dengan 200 laporan.
     *
     * @param  Collection<int, array<string, mixed>>  $agencies
     * @return array<string, mixed>
     */
    protected function summarise(Collection $agencies): array
    {
        $completed = (int) $agencies->sum('completed_reports');
        $onTime = (int) $agencies->sum('on_time_reports');
        $rated = $agencies->filter(fn (array $stat) => $stat['avg_rating'] !== null);

        return [
            'total_reports' => (int) $agencies->sum('total_reports'),
            'completed_reports' => $completed,
            'on_time_percentage' => $completed > 0 ? round($onTime / $completed * 100, 1) : 0.0,
            'overdue_open_reports' => (int) $agencies->sum('overdue_open_reports'),
            'avg_rating' => $rated->isEmpty() ? null : round($rated->avg('avg_rating'), 2),
            'agency_count' => $agencies->count(),
        ];
    }

    /**
     * Distribusi status untuk grafik donat.
     *
     * @param  Collection<int, array<string, mixed>>  $agencies
     * @return array<int, array{label: string, value: int, color: string}>
     */
    protected function statusSegments(Collection $agencies): array
    {
        return collect(ReportStatus::cases())
            ->map(fn (ReportStatus $status) => [
                'label' => $status->label(),
                'value' => (int) $agencies->sum(fn (array $stat) => $stat['by_status'][$status->value] ?? 0),
                'color' => $status->color(),
            ])
            ->all();
    }

    /**
     * Daftar Terlambat Publik: laporan lewat batas SLA yang belum ditutup.
     */
    protected function lateReports()
    {
        return Report::query()
            ->canonical()
            ->open()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->when($this->regency !== '', fn ($query) => $query->inRegency($this->regency))
            ->with(['agency:id,name', 'category:id,name'])
            ->orderBy('sla_deadline')
            ->limit(20)
            ->get();
    }
}
