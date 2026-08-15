<?php

namespace App\Livewire\Publik;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportCategory;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Informasi Laporan')]
class InformasiLaporan extends Component
{
    use WithPagination;

    /** Kabupaten/kota Bali; string kosong berarti seluruh Bali. */
    #[Url]
    public string $regency = '';

    #[Url]
    public $category_id = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    /** terbaru | terlama | pelapor | terlambat */
    #[Url]
    public string $sort = 'terbaru';

    public function updated(string $property): void
    {
        // Semua filter mengubah kumpulan hasil, jadi paginasi selalu kembali
        // ke halaman satu agar pengguna tidak mendarat di halaman kosong.
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function pilihDaerah(string $regency): void
    {
        $this->regency = $this->regency === $regency ? '' : $regency;
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['regency', 'category_id', 'status', 'search']);
        $this->sort = 'terbaru';
        $this->resetPage();
    }

    /**
     * Laporan utama saja: laporan gabungan adalah pelapor tambahan pada kasus
     * yang sama, bukan kerusakan terpisah.
     */
    protected function baseQuery(): Builder
    {
        return Report::query()
            ->canonical()
            ->when($this->regency !== '', fn ($query) => $query->inRegency($this->regency))
            ->when($this->category_id !== '', fn ($query) => $query->where('category_id', $this->category_id))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';

                $query->where(fn ($inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('address_text', 'like', $term));
            });
    }

    protected function applySort(Builder $query): Builder
    {
        return match ($this->sort) {
            'terlama' => $query->oldest(),
            'pelapor' => $query->orderByDesc('reporter_count')->latest(),
            'terlambat' => $query
                ->open()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->orderBy('sla_deadline'),
            default => $query->latest(),
        };
    }

    public function render()
    {
        $reports = $this->applySort($this->baseQuery())
            ->with(['category:id,name', 'agency:id,name,regency', 'beforePhotos'])
            ->paginate(9);

        $scoped = $this->baseQuery();

        return view('livewire.publik.informasi-laporan', [
            'reports' => $reports,
            'totalReports' => (clone $scoped)->count(),
            'completedReports' => (clone $scoped)->where('status', ReportStatus::Selesai->value)->count(),
            'openReports' => (clone $scoped)->open()->count(),
            'lateReports' => (clone $scoped)
                ->open()
                ->whereNotNull('sla_deadline')
                ->where('sla_deadline', '<', now())
                ->count(),
            'regencies' => BaliRegency::sorted(),
            'countsPerRegency' => $this->countsPerRegency(),
            'categories' => ReportCategory::orderBy('name')->get(['id', 'name']),
            'statuses' => ReportStatus::cases(),
        ]);
    }

    /**
     * Jumlah laporan per daerah untuk angka kecil di chip filter. Dihitung
     * tanpa filter daerah, supaya pengguna melihat sebaran penuh Bali walaupun
     * sedang menyaring satu kabupaten.
     *
     * @return array<string, int>
     */
    protected function countsPerRegency(): array
    {
        return Report::query()
            ->canonical()
            ->when($this->category_id !== '', fn ($query) => $query->where('category_id', $this->category_id))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->whereNotNull('regency')
            ->groupBy('regency')
            ->selectRaw('regency, count(*) as aggregate')
            ->pluck('aggregate', 'regency')
            ->all();
    }
}
