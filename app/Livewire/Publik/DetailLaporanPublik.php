<?php

namespace App\Livewire\Publik;

use App\Models\Report;
use App\Services\ReportStatusService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Laporan')]
class DetailLaporanPublik extends Component
{
    public Report $report;

    public function mount(Report $report): void
    {
        // Laporan gabungan hanyalah pelapor tambahan pada kasus yang sama;
        // halaman publik selalu memperlihatkan laporan induknya.
        $this->report = $report->isCanonical() ? $report : $report->duplicateOf;
    }

    public function render(ReportStatusService $statuses)
    {
        $report = $this->report->load([
            'category:id,name,default_sla_days',
            'agency:id,name,regency,coverage_area,agency_type',
            'photos',
            'statusHistory',
            'rating',
        ]);

        return view('livewire.publik.detail-laporan-publik', [
            'report' => $report,
            'progress' => $statuses->progress($report),

            // Laporan serupa di daerah & kategori yang sama, sebagai konteks
            // sebaran kerusakan — bukan daftar pelapor.
            'related' => Report::query()
                ->canonical()
                ->where('id', '!=', $report->id)
                ->where('category_id', $report->category_id)
                ->when($report->regency, fn ($query) => $query->inRegency($report->regency))
                ->with(['category:id,name'])
                ->latest()
                ->limit(4)
                ->get(),
        ]);
    }
}
