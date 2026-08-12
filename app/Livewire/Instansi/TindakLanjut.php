<?php

namespace App\Livewire\Instansi;

use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\User;
use App\Services\ReportPhotoService;
use App\Services\ReportStatusService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Tindak Lanjut Laporan')]
class TindakLanjut extends Component
{
    use WithFileUploads;

    public Report $report;

    public string $note = '';

    public string $rejection_reason = '';

    public $petugas_id = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $afterPhotos = [];

    public function mount(Report $report): void
    {
        $this->authorize('manage', $report);

        $this->report = $report->isCanonical() ? $report : $report->duplicateOf;
    }

    public function terima(ReportStatusService $statuses): void
    {
        $this->authorize('manage', $this->report);

        $statuses->transition($this->report, ReportStatus::Diverifikasi, auth()->user(), $this->note ?: null);

        $this->note = '';
        $this->report->refresh();

        session()->flash('status', 'Laporan diterima dan masuk tahap verifikasi.');
    }

    public function tolak(ReportStatusService $statuses): void
    {
        $this->authorize('manage', $this->report);

        $this->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], ['rejection_reason.required' => 'Alasan penolakan wajib diisi.']);

        $statuses->transition(
            $this->report,
            ReportStatus::Ditolak,
            auth()->user(),
            $this->rejection_reason,
            ['rejection_reason' => $this->rejection_reason],
        );

        $this->report->refresh();

        session()->flash('status', 'Laporan ditolak beserta alasannya.');
    }

    public function mulaiPengerjaan(ReportStatusService $statuses): void
    {
        $this->authorize('manage', $this->report);

        $statuses->transition($this->report, ReportStatus::DalamPengerjaan, auth()->user(), $this->note ?: null);

        $this->note = '';
        $this->report->refresh();

        session()->flash('status', 'Laporan ditandai sedang dikerjakan.');
    }

    /**
     * Foto "sesudah" adalah bukti perbaikan, jadi wajib ada sebelum laporan
     * boleh ditandai selesai.
     */
    public function selesaikan(ReportStatusService $statuses, ReportPhotoService $photos): void
    {
        $this->authorize('manage', $this->report);

        if ($this->afterPhotos === [] && $this->report->afterPhotos()->doesntExist()) {
            $this->addError('afterPhotos', 'Foto "sesudah" perbaikan wajib diunggah sebelum laporan ditandai selesai.');

            return;
        }

        $this->validate([
            'afterPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('baiki.photos.max_size_kb')],
        ]);

        if ($this->afterPhotos !== []) {
            $photos->store($this->report, $this->afterPhotos, PhotoType::After, auth()->user());
        }

        $statuses->transition($this->report, ReportStatus::Selesai, auth()->user(), $this->note ?: null);

        $this->afterPhotos = [];
        $this->note = '';
        $this->report->refresh();

        session()->flash('status', 'Laporan ditandai selesai. Pelapor sudah dinotifikasi.');
    }

    public function tugaskan(): void
    {
        $this->authorize('assign', $this->report);

        $this->validate([
            'petugas_id' => ['required', 'integer', 'exists:users,id'],
        ], ['petugas_id.required' => 'Pilih petugas lapangan terlebih dahulu.']);

        $petugas = User::findOrFail($this->petugas_id);

        if (! $petugas->belongsToAgency($this->report->agency_id)) {
            $this->addError('petugas_id', 'Petugas tersebut bukan bagian dari instansi ini.');

            return;
        }

        ReportAssignment::create([
            'report_id' => $this->report->id,
            'petugas_id' => $petugas->id,
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
        ]);

        $this->petugas_id = '';

        session()->flash('status', "Laporan ditugaskan kepada {$petugas->name}.");
    }

    public function render(ReportStatusService $statuses)
    {
        $report = $this->report->load([
            'category:id,name,default_sla_days,duplicate_alert_threshold',
            'user:id,name,username,phone',
            'photos',
            'statusHistory.changedBy:id,name',
            'latestAssignment.petugas:id,name,phone',
            'escalationLogs',
        ]);

        return view('livewire.instansi.tindak-lanjut', [
            'progress' => $statuses->progress($report),
            'petugasList' => User::query()
                ->where('agency_id', $report->agency_id)
                ->whereHas('roles', fn ($query) => $query->where('name', UserRole::Petugas->value))
                ->orderBy('name')
                ->get(['id', 'name']),
            'bisaAssign' => auth()->user()->can('assign', $report),
        ]);
    }
}
