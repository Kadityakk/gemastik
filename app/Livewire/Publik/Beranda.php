<?php

namespace App\Livewire\Publik;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Report;
use App\Services\AgencyInboxService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Beranda')]
class Beranda extends Component
{
    use WithPagination;

    public function render(AgencyInboxService $inbox)
    {
        $user = auth()->user();

        if ($user?->role() === UserRole::AdminInstansi && $user->agency_id !== null) {
            return $this->renderTindakLanjut($inbox, $user->agency_id);
        }

        return $this->renderPublik();
    }

    /**
     * Beranda admin instansi: hanya laporan masuk yang belum tuntas, batas SLA
     * terdekat di atas — tidak ada ringkasan publik yang tidak bisa ditindaklanjuti.
     */
    protected function renderTindakLanjut(AgencyInboxService $inbox, int $agencyId)
    {
        $reports = $inbox->query($agencyId, ['sort' => 'sla_terdekat'])
            ->open()
            ->with(['category:id,name,duplicate_alert_threshold', 'beforePhotos', 'latestAssignment.petugas:id,name'])
            ->paginate(10);

        $reports->getCollection()->transform(fn (Report $report) => $inbox->markHighVolume($report));

        return view('livewire.publik.beranda-instansi', [
            'reports' => $reports,
        ]);
    }

    protected function renderPublik()
    {
        $canonical = Report::query()->canonical();

        return view('livewire.publik.beranda', [
            'totalReports' => (clone $canonical)->count(),
            'completedReports' => (clone $canonical)->where('status', ReportStatus::Selesai->value)->count(),
            'lateReports' => (clone $canonical)
                ->open()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->count(),
            'totalAgencies' => Agency::where('verification_status', 'approved')->count(),
            'latest' => (clone $canonical)
                ->with(['category:id,name', 'agency:id,name'])
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
