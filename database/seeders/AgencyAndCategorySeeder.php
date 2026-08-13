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

        $this->seedInstansiDaerahLain();
    }

    /**
     * Instansi daerah lain (Bali, Bandung, Makassar) supaya dropdown "Instansi
     * Tujuan" tidak hanya berisi Surabaya. Sengaja hanya mengisi pivot
     * handledCategories — default_agency_id kategori tetap milik instansi
     * Surabaya agar auto-routing laporan yang sudah ada tidak berpindah.
     */
    protected function seedInstansiDaerahLain(): void
    {
        $jalan = ['Jalan Raya', 'Trotoar', 'Jembatan', 'Marka Jalan'];
        $lalin = ['Rambu Lalu Lintas', 'APILL (Lampu Lalu Lintas)', 'Penerangan Jalan Umum (PJU)'];

        $agencies = [
            [
                'name' => 'Dinas Pekerjaan Umum Kota Denpasar',
                'agency_type' => 'Dinas PU',
                'coverage_area' => 'Kota Denpasar, Bali',
                'address' => 'Jl. Majapahit No. 1, Denpasar',
                'pic_name' => 'I Wayan Suardika',
                'pic_position' => 'Kepala Bidang Bina Marga',
                'official_email' => 'dpu@denpasarkota.go.id',
                'official_phone' => '0361227821',
                'handles' => $jalan,
            ],
            [
                'name' => 'Dinas Perhubungan Kota Denpasar',
                'agency_type' => 'Dinas Perhubungan',
                'coverage_area' => 'Kota Denpasar, Bali',
                'address' => 'Jl. Mulawarman No. 1, Denpasar',
                'pic_name' => 'Ni Made Ariani',
                'pic_position' => 'Kepala Bidang Lalu Lintas',
                'official_email' => 'dishub@denpasarkota.go.id',
                'official_phone' => '0361410526',
                'handles' => $lalin,
            ],
            [
                'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang Kabupaten Badung',
                'agency_type' => 'Dinas PUPR',
                'coverage_area' => 'Kabupaten Badung, Bali',
                'address' => 'Puspem Badung, Jl. Raya Sempidi, Mengwi, Badung',
                'pic_name' => 'I Gede Putra Wirawan',
                'pic_position' => 'Kepala Bidang Bina Marga',
                'official_email' => 'pupr@badungkab.go.id',
                'official_phone' => '03619009333',
                'handles' => $jalan,
            ],
            [
                'name' => 'Dinas Pekerjaan Umum Kota Bandung',
                'agency_type' => 'Dinas PU',
                'coverage_area' => 'Kota Bandung, Jawa Barat',
                'address' => 'Jl. Cianjur No. 34, Bandung',
                'pic_name' => 'Dedi Kurniawan',
                'pic_position' => 'Kepala Bidang Jalan dan Jembatan',
                'official_email' => 'dpu@bandung.go.id',
                'official_phone' => '0227207891',
                'handles' => $jalan,
            ],
            [
                'name' => 'Dinas Perhubungan Kota Makassar',
                'agency_type' => 'Dinas Perhubungan',
                'coverage_area' => 'Kota Makassar, Sulawesi Selatan',
                'address' => 'Jl. A. P. Pettarani No. 32, Makassar',
                'pic_name' => 'Andi Muh. Fajar',
                'pic_position' => 'Kepala Bidang Lalu Lintas',
                'official_email' => 'dishub@makassarkota.go.id',
                'official_phone' => '0411441101',
                'handles' => $lalin,
            ],
        ];

        foreach ($agencies as $data) {
            $handles = $data['handles'];
            unset($data['handles']);

            $agency = Agency::updateOrCreate(
                ['name' => $data['name']],
                $data + [
                    'category_handled' => implode(', ', $handles),
                    'legal_document_path' => 'legal-documents/contoh-sk-daerah.pdf',
                    'verification_status' => VerificationStatus::Approved,
                    'verified_at' => now(),
                ],
            );

            $agency->handledCategories()->syncWithoutDetaching(
                ReportCategory::whereIn('name', $handles)->pluck('id')->all(),
            );
        }
    }
}
