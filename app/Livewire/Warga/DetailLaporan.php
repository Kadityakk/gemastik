<?php

namespace App\Livewire\Warga;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Services\ReportStatusService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Laporan')]
class DetailLaporan extends Component
{
    public Report $report;

    public int $rating = 5;

    public string $feedback_text = '';

    public function mount(Report $report): void
    {
        $this->authorize('view', $report);

        $this->report = $report;

        $existing = $this->root()->rating()->where('user_id', auth()->id())->first();

        if ($existing) {
            $this->rating = $existing->rating;
            $this->feedback_text = $existing->feedback_text ?? '';
        }
    }

    public function beriRating(): void
    {
        $root = $this->root();

        $this->authorize('rate', $root);

        $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'feedback_text' => ['nullable', 'string', 'max:1000'],
        ], attributes: ['feedback_text' => 'feedback']);

        $root->rating()->updateOrCreate(
            ['user_id' => auth()->id()],
            ['rating' => $this->rating, 'feedback_text' => $this->feedback_text ?: null],
        );

        session()->flash('status', 'Terima kasih atas penilaian Anda.');
    }

    /**
     * Laporan induk — sumber kebenaran status, foto, chat, dan rating.
     */
    public function root(): Report
    {
        return $this->report->isCanonical() ? $this->report : $this->report->duplicateOf;
    }

    public function render(ReportStatusService $statuses)
    {
        $root = $this->root()->load([
            'category:id,name,default_sla_days',
            'agency:id,name,coverage_area',
            'photos',
            'statusHistory.changedBy:id,name',
            'rating',
        ]);

        return view('livewire.warga.detail-laporan', [
            'root' => $root,
            'progress' => $statuses->progress($root),
            'sudahSelesai' => $root->status === ReportStatus::Selesai,
        ]);
    }
}
