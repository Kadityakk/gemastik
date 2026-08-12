<?php

namespace App\Services;

use App\Enums\PhotoType;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

class ReportPhotoService
{
    /**
     * Simpan foto laporan (sebelum/sesudah perbaikan).
     *
     * @param  array<int, UploadedFile>  $files
     * @return Collection<int, ReportPhoto>
     */
    public function store(Report $report, array $files, PhotoType $type, ?User $uploader = null): Collection
    {
        $disk = config('baiki.photos.disk');

        return collect($files)->map(function (UploadedFile $file) use ($report, $type, $uploader, $disk) {
            $path = $file->store("reports/{$report->id}/{$type->value}", $disk);

            return ReportPhoto::create([
                'report_id' => $report->id,
                'photo_path' => $path,
                'type' => $type,
                'uploaded_by' => $uploader?->id,
            ]);
        });
    }
}
