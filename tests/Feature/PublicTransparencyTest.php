<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Agency;
use App\Models\Report;
use App\Models\ReportRating;
use Tests\ApiTestCase;

class PublicTransparencyTest extends ApiTestCase
{
    public function test_peta_menampilkan_laporan_utama_tanpa_perlu_login(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $utama = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'latitude' => -7.289166,
            'longitude' => 112.734444,
        ]);

        // Laporan gabungan tidak digambar sebagai titik terpisah di peta.
        Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'duplicate_of_report_id' => $utama->id,
        ]);

        $this->getJson('/api/map/reports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $utama->id)
            ->assertJsonPath('data.0.category', $category->name);
    }

    public function test_peta_bisa_difilter_kategori_dan_bounding_box(): void
    {
        $agency = $this->agency();
        $jalan = $this->category($agency);
        $trotoar = $this->category($agency);

        Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $jalan->id,
            'latitude' => -7.28,
            'longitude' => 112.73,
        ]);

        Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $trotoar->id,
            'latitude' => -7.28,
            'longitude' => 112.73,
        ]);

        $this->getJson('/api/map/reports?category_id='.$jalan->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/map/reports?'.http_build_query([
            'north' => -8, 'south' => -9, 'east' => 113, 'west' => 112,
        ]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_rapor_kinerja_instansi_dapat_diakses_publik(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);
        $warga = $this->warga();

        // Satu laporan selesai tepat waktu.
        $tepatWaktu = Report::factory()->status(ReportStatus::Selesai)->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'sla_deadline' => now()->addDays(3),
            'completed_at' => now()->subDay(),
        ]);

        // Satu laporan selesai terlambat 2 hari.
        Report::factory()->status(ReportStatus::Selesai)->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'sla_deadline' => now()->subDays(3),
            'completed_at' => now()->subDay(),
        ]);

        // Satu laporan masih berjalan dan sudah lewat SLA.
        Report::factory()->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'sla_deadline' => now()->subDay(),
        ]);

        ReportRating::create([
            'report_id' => $tepatWaktu->id,
            'user_id' => $warga->id,
            'rating' => 4,
        ]);

        $response = $this->getJson("/api/agencies/{$agency->id}/performance")->assertOk();

        $this->assertSame(3, $response->json('data.total_reports'));
        $this->assertSame(2, $response->json('data.completed_reports'));
        $this->assertEquals(50, $response->json('data.on_time_percentage'));
        $this->assertEquals(2, $response->json('data.avg_delay_days'));
        $this->assertSame(1, $response->json('data.overdue_open_reports'));
        $this->assertEquals(4, $response->json('data.avg_rating'));
    }

    public function test_rapor_kinerja_instansi_belum_terverifikasi_tidak_ditampilkan(): void
    {
        $agency = $this->agency()->fresh();
        $agency->update(['verification_status' => 'pending']);

        $this->getJson("/api/agencies/{$agency->id}/performance")->assertStatus(404);
    }

    public function test_daftar_instansi_hanya_menampilkan_yang_terverifikasi(): void
    {
        $terverifikasi = $this->agency();
        Agency::factory()->pending()->create();

        $this->getJson('/api/agencies')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $terverifikasi->id);
    }

    public function test_daftar_kategori_menyertakan_instansi_tujuan_default(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $this->getJson('/api/report-categories')
            ->assertOk()
            ->assertJsonPath('data.0.id', $category->id)
            ->assertJsonPath('data.0.default_agency_id', $agency->id)
            ->assertJsonPath('data.0.agency.name', $agency->name);
    }
}
