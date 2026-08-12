<?php

namespace Database\Seeders;

use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\ReportCategory;
use Illuminate\Database\Seeder;

class AgencyAndCategorySeeder extends Seeder
{
    /**
     * Instansi & kategori infrastruktur jalan sesuai ruang lingkup produk.
     * Pemetaan kategori → instansi menjadi dasar auto-routing laporan.
     */
    public function run(): void
    {
        $pu = Agency::updateOrCreate(
            ['name' => 'Dinas Pekerjaan Umum Kota Surabaya'],
            [
                'agency_type' => 'Dinas PU',
                'coverage_area' => 'Kota Surabaya',
                'address' => 'Jl. Jimerto No. 25-27, Surabaya',
                'pic_name' => 'Budi Santoso',
                'pic_position' => 'Kepala Bidang Bina Marga',
                'official_email' => 'dpu@surabaya.go.id',
                'official_phone' => '0315312144',
                'category_handled' => 'Jalan Raya, Trotoar, Jembatan, Marka Jalan',
                'legal_document_path' => 'legal-documents/contoh-sk-dpu.pdf',
                'verification_status' => VerificationStatus::Approved,
                'verified_at' => now(),
            ],
        );

        $dishub = Agency::updateOrCreate(
            ['name' => 'Dinas Perhubungan Kota Surabaya'],
            [
                'agency_type' => 'Dinas Perhubungan',
                'coverage_area' => 'Kota Surabaya',
                'address' => 'Jl. Dukuh Menanggal No. 1, Surabaya',
                'pic_name' => 'Siti Rahayu',
                'pic_position' => 'Kepala Bidang Lalu Lintas',
                'official_email' => 'dishub@surabaya.go.id',
                'official_phone' => '0318280715',
                'category_handled' => 'Rambu Lalu Lintas, APILL, PJU',
                'legal_document_path' => 'legal-documents/contoh-sk-dishub.pdf',
                'verification_status' => VerificationStatus::Approved,
                'verified_at' => now(),
            ],
        );

        // default_sla_days sengaja berbeda per kategori: APILL mati jauh lebih
        // mendesak untuk keselamatan dibanding marka jalan yang pudar.
        $categories = [
            ['name' => 'Jalan Raya', 'default_sla_days' => 7, 'agency' => $pu, 'threshold' => 5],
            ['name' => 'Trotoar', 'default_sla_days' => 10, 'agency' => $pu, 'threshold' => 5],
            ['name' => 'Jembatan', 'default_sla_days' => 14, 'agency' => $pu, 'threshold' => 3],
            ['name' => 'Marka Jalan', 'default_sla_days' => 10, 'agency' => $pu, 'threshold' => 6],
            ['name' => 'Rambu Lalu Lintas', 'default_sla_days' => 5, 'agency' => $dishub, 'threshold' => 4],
            ['name' => 'APILL (Lampu Lalu Lintas)', 'default_sla_days' => 3, 'agency' => $dishub, 'threshold' => 3],
            ['name' => 'Penerangan Jalan Umum (PJU)', 'default_sla_days' => 5, 'agency' => $dishub, 'threshold' => 5],
        ];

        foreach ($categories as $data) {
            $category = ReportCategory::updateOrCreate(
                ['name' => $data['name']],
                [
                    'default_sla_days' => $data['default_sla_days'],
                    'default_agency_id' => $data['agency']->id,
                    'duplicate_alert_threshold' => $data['threshold'],
                ],
            );

            $data['agency']->handledCategories()->syncWithoutDetaching([$category->id]);
        }
    }
}
