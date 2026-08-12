<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Support\Collection;

class DuplicateDetectionService
{
    /**
     * Laporan utama yang masih berjalan di sekitar sebuah titik pada kategori
     * yang sama — kandidat untuk "gabung sebagai pelapor tambahan".
     *
     * Penyaringan dilakukan dua tahap: bounding box di SQL (cepat & portabel
     * lintas MySQL/SQLite, tanpa fungsi geospasial), lalu jarak haversine yang
     * presisi di PHP.
     *
     * @return Collection<int, Report>
     */
    public function nearby(
        int $categoryId,
        ?float $latitude,
        ?float $longitude,
        ?int $excludeReportId = null,
        ?int $radiusMeters = null,
    ): Collection {
        $radius = $radiusMeters ?? (int) config('baiki.duplicate_radius_meters');

        $query = Report::query()
            ->canonical()
            ->open()
            ->where('category_id', $categoryId)
            ->when($excludeReportId, fn ($q) => $q->where('id', '!=', $excludeReportId))
            ->with(['category', 'agency']);

        // Tanpa koordinat, deteksi tidak bisa dilakukan secara spasial.
        if ($latitude === null || $longitude === null) {
            return collect();
        }

        $latDelta = $radius / 111_320;
        $lngDelta = $radius / max(1, 111_320 * cos(deg2rad($latitude)));

        return $query
            ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
            ->whereBetween('longitude', [$longitude - $lngDelta, $longitude + $lngDelta])
            ->get()
            ->map(function (Report $report) use ($latitude, $longitude) {
                $report->distance_meters = round(
                    $this->distanceInMeters($latitude, $longitude, $report->latitude, $report->longitude),
                    1,
                );

                return $report;
            })
            ->filter(fn (Report $report) => $report->distance_meters <= $radius)
            ->sortBy('distance_meters')
            ->values();
    }

    /**
     * Kandidat gabung untuk laporan yang sudah tersimpan.
     *
     * @return Collection<int, Report>
     */
    public function nearbyOf(Report $report, ?int $radiusMeters = null): Collection
    {
        return $this->nearby(
            $report->category_id,
            $report->latitude,
            $report->longitude,
            $report->id,
            $radiusMeters,
        );
    }

    /**
     * Jarak haversine antara dua titik dalam meter.
     */
    public function distanceInMeters(float $lat1, float $lng1, ?float $lat2, ?float $lng2): float
    {
        if ($lat2 === null || $lng2 === null) {
            return INF;
        }

        $earthRadius = 6_371_000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Status yang masih dianggap "berjalan" untuk pencarian duplikat.
     *
     * @return array<int, string>
     */
    public function openStatuses(): array
    {
        return ReportStatus::openValues();
    }
}
