<?php

namespace Database\Seeders;

use App\Enums\BaliRegency;
use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class AgencyAndCategorySeeder extends Seeder
{
    /**
     * Kategori infrastruktur jalan dan instansi penanggung jawabnya.
     *
     * Ruang lingkup BAIKI adalah Provinsi Bali, jadi tiap kabupaten/kota
     * mendapat dua instansi: Dinas PUPR untuk badan jalan dan Dinas Perhubungan
     * untuk perlengkapan lalu lintas. Pemetaan kategori + daerah → instansi
     * inilah yang dipakai AgencyRoutingService saat meneruskan laporan.
     */
    public function run(): void
    {
        $categories = $this->seedCategories();

        $jalan = ['Jalan Raya', 'Trotoar', 'Jembatan', 'Marka Jalan'];
        $lalin = ['Rambu Lalu Lintas', 'APILL (Lampu Lalu Lintas)', 'Penerangan Jalan Umum (PJU)'];

        $seeded = [];

        foreach (BaliRegency::cases() as $regency) {
            $seeded[$regency->value] = [
                'pu' => $this->seedAgency($regency, 'pu', $jalan, $categories),
                'dishub' => $this->seedAgency($regency, 'dishub', $lalin, $categories),
            ];
        }

        // Instansi Kota Denpasar menjadi tujuan default tiap kategori: jaring
        // pengaman untuk laporan yang daerahnya belum bisa ditentukan.
        $fallback = $seeded[BaliRegency::Denpasar->value];

        foreach ($categories as $name => $category) {
            $category->update([
                'default_agency_id' => in_array($name, $jalan, true)
                    ? $fallback['pu']->id
                    : $fallback['dishub']->id,
            ]);
        }

        $this->pruneNonBaliAgencies($fallback['pu'], $fallback['dishub']);
    }

    /**
     * default_sla_days sengaja berbeda per kategori: APILL mati jauh lebih
     * mendesak untuk keselamatan dibanding marka jalan yang pudar.
     *
     * @return array<string, ReportCategory>
     */
    protected function seedCategories(): array
    {
        $definitions = [
            ['name' => 'Jalan Raya', 'default_sla_days' => 7, 'threshold' => 5],
            ['name' => 'Trotoar', 'default_sla_days' => 10, 'threshold' => 5],
            ['name' => 'Jembatan', 'default_sla_days' => 14, 'threshold' => 3],
            ['name' => 'Marka Jalan', 'default_sla_days' => 10, 'threshold' => 6],
            ['name' => 'Rambu Lalu Lintas', 'default_sla_days' => 5, 'threshold' => 4],
            ['name' => 'APILL (Lampu Lalu Lintas)', 'default_sla_days' => 3, 'threshold' => 3],
            ['name' => 'Penerangan Jalan Umum (PJU)', 'default_sla_days' => 5, 'threshold' => 5],
        ];

        $categories = [];

        foreach ($definitions as $definition) {
            $categories[$definition['name']] = ReportCategory::updateOrCreate(
                ['name' => $definition['name']],
                [
                    'default_sla_days' => $definition['default_sla_days'],
                    'duplicate_alert_threshold' => $definition['threshold'],
                ],
            );
        }

        return $categories;
    }

    /**
     * @param  array<int, string>  $handles
     * @param  array<string, ReportCategory>  $categories
     */
    protected function seedAgency(
        BaliRegency $regency,
        string $kind,
        array $handles,
        array $categories,
    ): Agency {
        $profile = $this->profile($regency, $kind);

        $agency = Agency::updateOrCreate(
            ['name' => $profile['name']],
            [
                'agency_type' => $profile['agency_type'],
                'regency' => $regency->value,
                'coverage_area' => $regency->label(),
                'address' => $profile['address'],
                'pic_name' => $profile['pic_name'],
                'pic_position' => $profile['pic_position'],
                'official_email' => $profile['official_email'],
                'official_phone' => $profile['official_phone'],
                'category_handled' => implode(', ', $handles),
                'legal_document_path' => 'legal-documents/contoh-sk-'.$kind.'.pdf',
                'verification_status' => VerificationStatus::Approved,
                'verified_at' => now(),
            ],
        );

        $agency->handledCategories()->sync(
            collect($handles)->map(fn (string $name) => $categories[$name]->id)->all(),
        );

        return $agency;
    }

    /**
     * Profil instansi per daerah: nama resmi, domain go.id, dan kode area
     * telepon yang benar untuk kabupaten/kota tersebut.
     *
     * @return array<string, string>
     */
    protected function profile(BaliRegency $regency, string $kind): array
    {
        $domain = $this->domain($regency);
        $area = $this->areaCode($regency);
        $pic = $this->picNames($regency);

        if ($kind === 'pu') {
            return [
                'name' => 'Dinas Pekerjaan Umum dan Penataan Ruang '.$regency->label(),
                'agency_type' => 'Dinas PUPR',
                'address' => 'Kantor Pemerintah '.$regency->label().', '.$regency->capital(),
                'pic_name' => $pic[0],
                'pic_position' => 'Kepala Bidang Bina Marga',
                'official_email' => 'pupr@'.$domain,
                'official_phone' => $area.'420'.str_pad((string) (array_search($regency, BaliRegency::cases(), true) + 11), 3, '0', STR_PAD_LEFT),
            ];
        }

        return [
            'name' => 'Dinas Perhubungan '.$regency->label(),
            'agency_type' => 'Dinas Perhubungan',
            'address' => 'Kantor Pemerintah '.$regency->label().', '.$regency->capital(),
            'pic_name' => $pic[1],
            'pic_position' => 'Kepala Bidang Lalu Lintas',
            'official_email' => 'dishub@'.$domain,
            'official_phone' => $area.'430'.str_pad((string) (array_search($regency, BaliRegency::cases(), true) + 11), 3, '0', STR_PAD_LEFT),
        ];
    }

    protected function domain(BaliRegency $regency): string
    {
        return match ($regency) {
            BaliRegency::Denpasar => 'denpasarkota.go.id',
            BaliRegency::Badung => 'badungkab.go.id',
            BaliRegency::Gianyar => 'gianyarkab.go.id',
            BaliRegency::Tabanan => 'tabanankab.go.id',
            BaliRegency::Klungkung => 'klungkungkab.go.id',
            BaliRegency::Bangli => 'banglikab.go.id',
            BaliRegency::Karangasem => 'karangasemkab.go.id',
            BaliRegency::Buleleng => 'bulelengkab.go.id',
            BaliRegency::Jembrana => 'jembranakab.go.id',
        };
    }

    protected function areaCode(BaliRegency $regency): string
    {
        return match ($regency) {
            BaliRegency::Denpasar, BaliRegency::Badung, BaliRegency::Gianyar, BaliRegency::Tabanan => '0361',
            BaliRegency::Klungkung, BaliRegency::Bangli, BaliRegency::Karangasem => '0366',
            BaliRegency::Buleleng => '0362',
            BaliRegency::Jembrana => '0365',
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function picNames(BaliRegency $regency): array
    {
        return match ($regency) {
            BaliRegency::Denpasar => ['I Wayan Suardika', 'Ni Made Ariani'],
            BaliRegency::Badung => ['I Gede Putra Wirawan', 'Ni Luh Putu Sriasih'],
            BaliRegency::Gianyar => ['I Ketut Darmawan', 'Ni Nyoman Purnami'],
            BaliRegency::Tabanan => ['I Made Sudarsana', 'Ni Kadek Widiastuti'],
            BaliRegency::Klungkung => ['I Nyoman Astawa', 'Ni Wayan Rai Sukerti'],
            BaliRegency::Bangli => ['I Wayan Sukadana', 'Ni Made Suryani'],
            BaliRegency::Karangasem => ['I Gusti Ngurah Adnyana', 'Ni Ketut Sumiati'],
            BaliRegency::Buleleng => ['I Putu Gede Mahendra', 'Ni Luh Ayu Kartika'],
            BaliRegency::Jembrana => ['I Komang Arya Sanjaya', 'Ni Made Dwi Lestari'],
        };
    }

    /**
     * Hapus instansi luar Bali yang tersisa dari ruang lingkup lama.
     *
     * Baris yang menunjuk instansi tersebut (laporan, akun petugas, kategori)
     * dipindahkan lebih dulu ke instansi Denpasar sejenis, supaya data historis
     * tidak hilang dan foreign key tidak putus.
     */
    protected function pruneNonBaliAgencies(Agency $fallbackPu, Agency $fallbackDishub): void
    {
        Agency::whereNull('regency')->get()->each(function (Agency $agency) use ($fallbackPu, $fallbackDishub) {
            $replacement = str_contains(mb_strtolower($agency->agency_type ?? ''), 'perhubungan')
                ? $fallbackDishub
                : $fallbackPu;

            Report::where('agency_id', $agency->id)->update(['agency_id' => $replacement->id]);
            User::where('agency_id', $agency->id)->update(['agency_id' => $replacement->id]);
            ReportCategory::where('default_agency_id', $agency->id)->update(['default_agency_id' => $replacement->id]);

            // agency_report_category & snapshot ikut terhapus lewat cascade.
            $agency->delete();
        });
    }
}
