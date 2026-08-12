<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Notifications\ReportStatusChanged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ReportStatusService
{
    /**
     * Catat status awal laporan sebagai titik pertama progress bar.
     */
    public function recordInitial(Report $report, ?User $by = null, ?string $note = null): ReportStatusHistory
    {
        return $this->writeHistory($report, $report->status, $by, $note);
    }

    /**
     * Pindahkan laporan ke status berikutnya sesuai alur yang sah.
     *
     * Laporan gabungan (duplikat) tidak punya alur sendiri: perubahan selalu
     * dilakukan pada laporan induk lalu diturunkan ke seluruh anaknya, agar
     * setiap pelapor melihat progress yang sama.
     *
     * @param  array<string, mixed>  $attributes  kolom tambahan (mis. rejection_reason)
     *
     * @throws ValidationException
     */
    public function transition(
        Report $report,
        ReportStatus $target,
        ?User $by = null,
        ?string $note = null,
        array $attributes = [],
    ): Report {
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        if (! $root->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Status tidak bisa diubah dari {$root->status->label()} ke {$target->label()}.",
            ]);
        }

        if ($target === ReportStatus::Ditolak && blank($attributes['rejection_reason'] ?? null)) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        DB::transaction(function () use ($root, $target, $by, $note, $attributes) {
            $payload = array_merge($attributes, [
                'status' => $target,
            ]);

            if ($target === ReportStatus::Diverifikasi) {
                $payload['accepted_at'] = now();
            }

            if ($target === ReportStatus::Selesai) {
                $payload['completed_at'] = now();
            }

            $root->fill($payload)->save();

            // Turunkan status ke laporan gabungan milik pelapor tambahan.
            Report::query()
                ->where('duplicate_of_report_id', $root->id)
                ->update(array_intersect_key($payload, array_flip([
                    'status', 'rejection_reason', 'accepted_at', 'completed_at',
                ])));

            $this->writeHistory($root, $target, $by, $note);
        });

        $this->notifyReporters($root->refresh(), $target, $note);

        return $root;
    }

    /**
     * Data progress bar bertahap untuk halaman pemantauan warga.
     *
     * @return array<string, mixed>
     */
    public function progress(Report $report): array
    {
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        $history = $root->statusHistory()->get()->keyBy(fn ($row) => $row->status->value);

        $steps = collect([
            ReportStatus::BaruMasuk,
            ReportStatus::Diverifikasi,
            ReportStatus::DalamPengerjaan,
            ReportStatus::Selesai,
        ])->map(fn (ReportStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'step' => $status->step(),
            'reached' => $history->has($status->value),
            'reached_at' => $history->get($status->value)?->changed_at?->toIso8601String(),
        ]);

        return [
            'current_status' => $root->status->value,
            'current_label' => $root->status->label(),
            'current_step' => $root->status->step(),
            'is_rejected' => $root->status === ReportStatus::Ditolak,
            'rejection_reason' => $root->rejection_reason,
            'sla_deadline' => $root->sla_deadline?->toIso8601String(),
            'is_overdue' => $root->isOverdue(),
            'steps' => $steps->all(),
        ];
    }

    /**
     * Seluruh pelapor sebuah laporan: pelapor utama + pelapor tambahan.
     *
     * @return Collection<int, User>
     */
    public function reporters(Report $root): Collection
    {
        $userIds = Report::query()
            ->where('id', $root->id)
            ->orWhere('duplicate_of_report_id', $root->id)
            ->pluck('user_id')
            ->unique();

        return User::whereIn('id', $userIds)->get();
    }

    protected function notifyReporters(Report $root, ReportStatus $status, ?string $note): void
    {
        Notification::send(
            $this->reporters($root),
            new ReportStatusChanged($root, $status, $note),
        );
    }

    protected function writeHistory(Report $report, ReportStatus $status, ?User $by, ?string $note): ReportStatusHistory
    {
        return ReportStatusHistory::create([
            'report_id' => $report->id,
            'status' => $status,
            'changed_by' => $by?->id,
            'note' => $note,
            'changed_at' => now(),
        ]);
    }
}
