<?php

namespace App\Livewire\Instansi;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Services\AgencyInboxService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Laporan Masuk')]
class DaftarLaporan extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public $category_id = '';

    #[Url]
    public string $area = '';

    #[Url]
    public string $sort = 'terbaru';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(AgencyInboxService $inbox)
    {
        $agencyId = auth()->user()->agency_id;

        $reports = $inbox->query($agencyId, [
            'status' => $this->status ?: null,
            'category_id' => $this->category_id ?: null,
            'area' => $this->area ?: null,
            'sort' => $this->sort,
        ])
            ->with(['category:id,name,duplicate_alert_threshold', 'user:id,name,phone', 'beforePhotos', 'latestAssignment.petugas:id,name'])
            ->paginate(10);

        $reports->getCollection()->transform(fn (Report $report) => $inbox->markHighVolume($report));

        return view('livewire.instansi.daftar-laporan', [
            'reports' => $reports,
            'stats' => $inbox->stats($agencyId),
            'statuses' => ReportStatus::cases(),
            'categories' => ReportCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
