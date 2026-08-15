<?php

namespace App\Livewire\Publik;

use App\Enums\UserRole;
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

    /**
     * Landing page publik sengaja tidak lagi memuat ringkasan angka maupun
     * sebaran per daerah — semuanya sudah punya rumah sendiri di halaman
     * Informasi Laporan dan Rapor Kinerja, jadi di sini hanya laporan terbaru.
     */
    protected function renderPublik()
    {
        return view('livewire.publik.beranda', [
            // Kartu laporan terbaru ikut menampilkan foto "sebelum".
            'latest' => Report::query()
                ->canonical()
                ->with(['category:id,name', 'agency:id,name', 'beforePhotos'])
                ->latest()
                ->limit(6)
                ->get(),
        ]);
    }
}
