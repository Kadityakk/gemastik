<?php

namespace App\Livewire\Publik;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportCategory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Peta Laporan')]
class PetaLaporan extends Component
{
    #[Url]
    public $category_id = '';

    #[Url]
    public string $status = '';

    /** Kabupaten/kota Bali; string kosong berarti seluruh Bali. */
    #[Url]
    public string $regency = '';

    /**
     * Peta di-render sekali lalu marker digambar ulang lewat event browser,
     * sehingga ganti filter tidak menginisialisasi ulang Leaflet.
     */
    public function updated(): void
    {
        $this->dispatch('markers-updated', markers: $this->markers());
    }

    public function pilihDaerah(string $regency): void
    {
        $this->regency = $this->regency === $regency ? '' : $regency;

        $this->dispatch('markers-updated', markers: $this->markers());
    }

    /**
     * Payload peta sengaja ramping (tanpa data pribadi pelapor) agar tetap
     * ringan untuk ribuan titik; marker dikelompokkan lewat clustering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function markers(): array
    {
        return Report::query()
            ->canonical()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($this->category_id !== '', fn ($q) => $q->where('category_id', $this->category_id))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->regency !== '', fn ($q) => $q->inRegency($this->regency))
            ->with('category:id,name')
            ->latest()
            ->limit(1000)
            ->get()
            ->map(fn (Report $report) => [
                'id' => $report->id,
                'title' => $report->title,
                'category' => $report->category?->name,
                'status_label' => $report->status->label(),
                'regency' => $report->regency?->label(),
                'address_text' => $report->address_text,
                'reporter_count' => $report->reporter_count,
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
                'url' => route('informasi.detail', $report),
            ])
            ->all();
    }

    public function render()
    {
        $markers = $this->markers();

        return view('livewire.publik.peta-laporan', [
            'markers' => $markers,
            'total' => count($markers),
            'categories' => ReportCategory::orderBy('name')->get(['id', 'name']),
            'statuses' => ReportStatus::cases(),
            'regencies' => BaliRegency::sorted(),
        ]);
    }
}
