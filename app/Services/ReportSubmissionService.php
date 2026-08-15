<?php

namespace App\Services;

use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportSubmissionService
{
    public function __construct(
        protected SlaService $sla,
        protected ReportPhotoService $photos,
        protected ReportStatusService $statuses,
        protected VolumeAlertService $volumeAlerts,
        protected AgencyRoutingService $routing,
    ) {}

    /**
     * Simpan laporan baru: routing instansi, batas SLA, foto, dan titik awal
     * riwayat status untuk progress bar.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     *
     * @throws ValidationException bila kategori belum punya instansi tujuan
     */
    public function submit(User $user, array $data, array $photos = []): Report
    {
        $category = ReportCategory::findOrFail($data['category_id']);

        // Daerah ditebak dari titik yang ditandai warga di peta; ini yang
        // menentukan instansi mana di Bali yang menerima laporan.
        $regency = $this->routing->regencyFor($data['latitude'] ?? null, $data['longitude'] ?? null);

        // Instansi tujuan ditentukan otomatis dari kategori + daerah. Klien API
        // masih boleh menimpanya secara eksplisit; form web tidak menampilkannya.
        $agencyId = $data['agency_id'] ?? $this->routing->resolve($category, $regency);

        if ($agencyId === null) {
            throw ValidationException::withMessages([
                'agency_id' => 'Belum ada instansi tujuan untuk kategori ini di daerah tersebut.',
            ]);
        }

        return DB::transaction(function () use ($user, $data, $photos, $category, $agencyId, $regency) {
            $report = Report::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'category_id' => $category->id,
                'agency_id' => $agencyId,
                'address_text' => $data['address_text'] ?? null,
                'regency' => $regency,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'damage_level' => $data['damage_level'] ?? null,
                'status' => ReportStatus::BaruMasuk,
                'sla_deadline' => $this->sla->deadlineFor($category),
                'reporter_count' => 1,
            ]);

            if ($photos !== []) {
                $this->photos->store($report, $photos, PhotoType::Before, $user);
            }

            $this->statuses->recordInitial($report, $user);

            return $report;
        });
    }

    /**
     * Bergabung sebagai pelapor tambahan pada laporan yang sudah ada.
     *
     * @return array{report: Report, volume_alert_sent: bool}
     *
     * @throws ValidationException bila laporan sudah ditutup
     */
    public function join(User $user, Report $report): array
    {
        $root = $report->isCanonical() ? $report : $report->duplicateOf;

        if ($root->status->isFinal()) {
            throw ValidationException::withMessages([
                'report' => 'Laporan ini sudah ditutup, silakan buat laporan baru.',
            ]);
        }

        DB::transaction(function () use ($root, $user) {
            // Pelapor tambahan memperoleh barisnya sendiri agar laporan tetap
            // muncul di riwayat pribadinya, dengan induk sebagai acuan status.
            Report::create([
                'user_id' => $user->id,
                'title' => $root->title,
                'description' => $root->description,
                'category_id' => $root->category_id,
                'agency_id' => $root->agency_id,
                'address_text' => $root->address_text,
                'regency' => $root->regency,
                'latitude' => $root->latitude,
                'longitude' => $root->longitude,
                'damage_level' => $root->damage_level,
                'status' => $root->status,
                'sla_deadline' => $root->sla_deadline,
                'duplicate_of_report_id' => $root->id,
                'reporter_count' => 1,
            ]);

            $root->increment('reporter_count');
        });

        $root->refresh();

        return [
            'report' => $root,
            'volume_alert_sent' => $this->volumeAlerts->evaluate($root),
        ];
    }
}
