<?php

namespace App\Services;

use App\Enums\BaliRegency;
use App\Models\Agency;
use App\Models\ReportCategory;

class AgencyRoutingService
{
    /**
     * Instansi tujuan sebuah laporan: kategori + daerah → instansi.
     *
     * Sejak ruang lingkup dipersempit ke Bali, tiap kabupaten/kota punya
     * instansinya sendiri, sehingga kategori saja tidak lagi cukup untuk
     * menentukan tujuan — laporan jalan berlubang di Buleleng tidak boleh
     * mendarat di meja Dinas PU Denpasar.
     *
     * `report_categories.default_agency_id` tetap dipakai sebagai jaring
     * pengaman untuk titik yang daerahnya tidak terdeteksi atau daerah yang
     * belum punya instansi untuk kategori tersebut.
     */
    public function resolve(ReportCategory $category, ?BaliRegency $regency): ?int
    {
        if ($regency !== null) {
            $agencyId = Agency::query()
                ->approved()
                ->inRegency($regency)
                ->whereHas('handledCategories', fn ($query) => $query->whereKey($category->id))
                ->orderBy('id')
                ->value('id');

            if ($agencyId !== null) {
                return $agencyId;
            }
        }

        return $category->default_agency_id;
    }

    /**
     * Daerah Bali tempat sebuah titik koordinat berada.
     */
    public function regencyFor(?float $latitude, ?float $longitude): ?BaliRegency
    {
        return BaliRegency::fromCoordinates($latitude, $longitude);
    }
}
