<?php

namespace App\Livewire\Warga;

use App\Enums\ReportStatus;
use App\Models\Report;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Laporan Saya')]
class RiwayatLaporan extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $reports = Report::query()
            ->where('user_id', auth()->id())
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->with(['category:id,name', 'agency:id,name', 'beforePhotos', 'duplicateOf:id,title'])
            ->latest()
            ->paginate(10);

        return view('livewire.warga.riwayat-laporan', [
            'reports' => $reports,
            'statuses' => ReportStatus::cases(),
        ]);
    }
}
