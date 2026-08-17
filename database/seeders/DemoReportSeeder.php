<?php

namespace Database\Seeders;

use App\Enums\BaliRegency;
use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\ReportPhoto;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Services\AgencyRoutingService;
use App\Services\SlaService;
use Database\Seeders\Support\DemoPhotoLibrary;
use Illuminate\Database\Seeder;

class DemoReportSeeder extends Seeder
{
    /**
     * Laporan contoh yang tersebar di seluruh kabupaten/kota Bali.
     *
     * Halaman publik (beranda, informasi laporan, peta, rapor kinerja) baru
     * bisa dinilai kalau ada data di dalamnya: seeder ini mengisi tiap daerah
     * dengan laporan pada berbagai status, sebagian sengaja melewati batas SLA
     * agar Daftar Terlambat Publik dan grafik kinerja ikut terisi.
     *
     * Riwayat status ditulis langsung, bukan lewat ReportStatusService, supaya
     * tanggalnya bisa dimundurkan dan tidak membanjiri tabel notifikasi.
     */
    public function run(AgencyRoutingService $routing, SlaService $sla): void
    {
        // User::role() adalah metode instance (role tunggal user), sehingga
        // scope `role` milik Spatie harus dipanggil lewat query builder.
        $warga = User::query()->role(UserRole::Warga->value)->get();

        if ($warga->isEmpty()) {
            return;
        }

        $categories = ReportCategory::all()->keyBy('name');
        $photos = new DemoPhotoLibrary;
        $index = 0;

        // Nomor urut per kategori, bukan urutan global: dengan begitu laporan
        // "jalan berlubang" berikutnya mengambil foto berikutnya di foldernya,
        // sehingga daftar laporan tidak menampilkan gambar yang itu-itu saja.
        $perCategory = [];

        foreach (BaliRegency::cases() as $regency) {
            foreach ($this->blueprintsFor($regency) as $blueprint) {
                $category = $categories[$blueprint['category']] ?? $categories->first();
                [$latitude, $longitude] = $this->jitter($regency, $index);

                $createdAt = now()->subDays($blueprint['days_ago'])->setTime(8 + ($index % 9), ($index * 7) % 60);

                $report = Report::create([
                    'user_id' => $warga[$index % $warga->count()]->id,
                    'title' => $blueprint['title'],
                    'description' => $blueprint['description'],
                    'category_id' => $category->id,
                    'agency_id' => $routing->resolve($category, $regency),
                    'address_text' => $blueprint['address'].', '.$regency->label(),
                    'regency' => $regency,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'damage_level' => $blueprint['damage_level'],
                    'status' => ReportStatus::BaruMasuk,
                    'sla_deadline' => $sla->deadlineFor($category, $createdAt->copy()),
                    'reporter_count' => $blueprint['reporters'],
                ]);

                $report->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

                $variant = $perCategory[$category->name] = ($perCategory[$category->name] ?? -1) + 1;

                $this->attachPhotos($report, $photos, $category->name, $variant, $blueprint['status']);
                $this->advanceTo($report, $blueprint['status'], $createdAt, $blueprint['overdue']);

                $index++;
            }
        }
    }

    /**
     * Dua laporan per daerah dengan campuran status, kategori, dan urgensi.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function blueprintsFor(BaliRegency $regency): array
    {
        $catalogue = [
            [
                'title' => 'Jalan berlubang di jalur utama :capital',
                'description' => 'Lubang selebar hampir satu meter tepat di jalur kendaraan roda dua. Sudah beberapa kali ada pengendara yang oleng saat menghindar, terutama pada malam hari karena penerangan minim.',
                'category' => 'Jalan Raya',
                'address' => 'Jl. Raya Utama',
                'damage_level' => 'berat',
                'status' => ReportStatus::Selesai,
                'days_ago' => 42,
                'reporters' => 6,
                'overdue' => false,
            ],
            [
                'title' => 'Trotoar amblas di depan pasar :capital',
                'description' => 'Ubin trotoar pecah dan sebagian amblas sedalam kurang lebih 20 cm. Pejalan kaki terpaksa turun ke badan jalan, padahal arus kendaraan di ruas ini cukup padat pada pagi hari.',
                'category' => 'Trotoar',
                'address' => 'Jl. Pasar Umum',
                'damage_level' => 'sedang',
                'status' => ReportStatus::DalamPengerjaan,
                'days_ago' => 12,
                'reporters' => 3,
                'overdue' => false,
            ],
            [
                'title' => 'Lampu penerangan jalan mati di ruas :capital',
                'description' => 'Delapan tiang penerangan jalan berturut-turut tidak menyala sejak dua minggu lalu. Ruas ini gelap total dan mulai rawan kecelakaan serta tindak kejahatan.',
                'category' => 'Penerangan Jalan Umum (PJU)',
                'address' => 'Jl. Lingkar Selatan',
                'damage_level' => 'sedang',
                'status' => ReportStatus::Diverifikasi,
                'days_ago' => 20,
                'reporters' => 4,
                'overdue' => true,
            ],
            [
                'title' => 'Rambu larangan roboh di simpang :capital',
                'description' => 'Tiang rambu tertabrak kendaraan dan kini roboh menutupi sebagian bahu jalan. Pengendara yang belum hafal jalur sering salah mengambil arah di simpang ini.',
                'category' => 'Rambu Lalu Lintas',
                'address' => 'Simpang Tiga',
                'damage_level' => 'ringan',
                'status' => ReportStatus::BaruMasuk,
                'days_ago' => 3,
                'reporters' => 1,
                'overdue' => false,
            ],
            [
                'title' => 'Lampu lalu lintas padam di perempatan :capital',
                'description' => 'APILL di perempatan tidak berfungsi sama sekali sejak kemarin sore, sehingga arus kendaraan dari empat arah saling berebut tanpa pengaturan.',
                'category' => 'APILL (Lampu Lalu Lintas)',
                'address' => 'Perempatan Kota',
                'damage_level' => 'berat',
                'status' => ReportStatus::DalamPengerjaan,
                'days_ago' => 9,
                'reporters' => 8,
                'overdue' => true,
            ],
            [
                'title' => 'Marka jalan pudar di tikungan :capital',
                'description' => 'Marka pembatas lajur sudah nyaris tidak terlihat, terutama saat hujan. Di tikungan ini kendaraan dari arah berlawanan kerap memakan lajur seberang.',
                'category' => 'Marka Jalan',
                'address' => 'Jl. Tikungan Panjang',
                'damage_level' => 'ringan',
                'status' => ReportStatus::Selesai,
                'days_ago' => 30,
                'reporters' => 2,
                'overdue' => false,
            ],
        ];

        // Tiap daerah mengambil dua entri berbeda dari katalog, digeser sesuai
        // urutan kabupaten/kota supaya sebarannya tidak seragam.
        $offset = array_search($regency, BaliRegency::cases(), true) * 2;

        return collect([$catalogue[$offset % 6], $catalogue[($offset + 1) % 6]])
            ->map(fn (array $blueprint) => [
                ...$blueprint,
                'title' => str_replace(':capital', $regency->capital(), $blueprint['title']),
            ])
            ->all();
    }

    /**
     * Titik acak kecil di sekitar pusat daerah agar marker peta tidak menumpuk.
     *
     * @return array{0: float, 1: float}
     */
    protected function jitter(BaliRegency $regency, int $index): array
    {
        [$latitude, $longitude] = $regency->center();

        return [
            round($latitude + (($index % 5) - 2) * 0.004, 7),
            round($longitude + (($index % 7) - 3) * 0.004, 7),
        ];
    }

    /**
     * Foto sesuai kejadian yang dilaporkan: kategori laporan yang menentukan
     * gambarnya, dan laporan yang sudah selesai mendapat pasangan foto
     * "sesudah" berisi objek yang sama dalam keadaan sudah diperbaiki.
     */
    protected function attachPhotos(
        Report $report,
        DemoPhotoLibrary $photos,
        string $categoryName,
        int $variant,
        ReportStatus $status,
    ): void {
        $before = $photos->before($categoryName, $variant);

        // Kategori tanpa folder foto dilewati saja; baris foto yang menunjuk
        // berkas tidak ada hanya akan tampil sebagai gambar rusak.
        if ($before === null) {
            return;
        }

        ReportPhoto::create([
            'report_id' => $report->id,
            'photo_path' => $before,
            'type' => PhotoType::Before,
            'uploaded_by' => $report->user_id,
        ]);

        if ($status !== ReportStatus::Selesai) {
            return;
        }

        $after = $photos->after($categoryName, $variant);

        if ($after === null) {
            return;
        }

        ReportPhoto::create([
            'report_id' => $report->id,
            'photo_path' => $after,
            'type' => PhotoType::After,
            'uploaded_by' => $report->agency?->users()->value('id'),
        ]);
    }

    /**
     * Majukan laporan sampai status tujuan sambil menulis riwayatnya.
     */
    protected function advanceTo(Report $report, ReportStatus $target, $createdAt, bool $overdue): void
    {
        $petugas = $report->agency?->users()->value('id');
        $path = [ReportStatus::BaruMasuk, ReportStatus::Diverifikasi, ReportStatus::DalamPengerjaan, ReportStatus::Selesai];

        $changedAt = $createdAt->copy();
        $payload = [];

        foreach ($path as $status) {
            ReportStatusHistory::create([
                'report_id' => $report->id,
                'status' => $status,
                'changed_by' => $status === ReportStatus::BaruMasuk ? $report->user_id : $petugas,
                'changed_at' => $changedAt,
            ]);

            if ($status === ReportStatus::Diverifikasi) {
                $payload['accepted_at'] = $changedAt->copy();
            }

            if ($status === ReportStatus::Selesai) {
                $payload['completed_at'] = $changedAt->copy();
            }

            if ($status === $target) {
                break;
            }

            $changedAt = $changedAt->copy()->addDays(2);
        }

        // Laporan "terlambat" dibuat dengan menarik mundur batas SLA-nya,
        // bukan dengan mengarang tanggal penyelesaian di masa depan.
        if ($overdue && ! $target->isFinal()) {
            $payload['sla_deadline'] = now()->subDays(random_int(2, 9))->endOfDay();
        }

        $report->forceFill([...$payload, 'status' => $target])->save();

        if ($target === ReportStatus::Selesai) {
            $report->rating()->create([
                'user_id' => $report->user_id,
                'rating' => random_int(3, 5),
                'feedback_text' => 'Perbaikan sudah dikerjakan dan kondisi jalan kembali aman dilewati.',
            ]);
        }
    }
}
