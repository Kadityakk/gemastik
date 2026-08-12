<?php

namespace App\Livewire\Publik;

use App\Models\Agency;
use App\Models\Report;
use App\Services\PerformanceService;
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

    public function render(PerformanceService $performance)
    {
        $period = $this->period !== '' ? $this->period : null;

        $agencies = Agency::query()
            ->where('verification_status', 'approved')
            ->orderBy('name')
            ->get()
            ->map(fn (Agency $agency) => $performance->forAgency($agency, $period))
            ->sortByDesc('on_time_percentage')
            ->values();

        // Daftar Terlambat Publik: laporan lewat batas SLA yang belum ditutup.
        $lateReports = Report::query()
            ->canonical()
            ->open()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->with(['agency:id,name', 'category:id,name'])
            ->orderBy('sla_deadline')
            ->limit(20)
            ->get();

        return view('livewire.publik.rapor-kinerja', [
            'agencies' => $agencies,
            'lateReports' => $lateReports,
            'periods' => collect(range(0, 5))
                ->map(fn (int $monthsAgo) => now()->subMonths($monthsAgo)->format('Y-m')),
        ]);
    }
}
