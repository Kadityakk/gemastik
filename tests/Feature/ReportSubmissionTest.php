<?php

namespace Tests\Feature;

use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Models\Report;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class ReportSubmissionTest extends ApiTestCase
{
    public function test_warga_bisa_membuat_laporan_lengkap_dengan_foto(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency, ['default_sla_days' => 7]);
        $warga = $this->warga();

        Sanctum::actingAs($warga);

        $response = $this->post('/api/reports', [
            'title' => 'Jalan berlubang parah di depan SDN 05',
            'description' => 'Lubang sedalam 30 cm, membahayakan pemotor.',
            'category_id' => $category->id,
            'address_text' => 'Jl. Ahmad Yani No. 10',
            'latitude' => -7.289166,
            'longitude' => 112.734444,
            'damage_level' => 'berat',
            'photos' => [$this->photo(), $this->photo('sudut-lain.jpg')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('message', 'Laporan berhasil dibuat.')
            ->assertJsonPath('data.status', ReportStatus::BaruMasuk->value)
            // Instansi tujuan disarankan otomatis dari kategori.
            ->assertJsonPath('data.agency_id', $agency->id);

        $report = Report::firstOrFail();

        $this->assertSame(2, $report->photos()->count());
        $this->assertSame(2, $report->beforePhotos()->count());
        $this->assertNotNull($report->sla_deadline);
        $this->assertTrue($report->sla_deadline->isAfter(now()->addDays(6)));

        // Status awal tercatat sebagai titik pertama progress bar.
        $this->assertDatabaseHas('report_status_history', [
            'report_id' => $report->id,
            'status' => ReportStatus::BaruMasuk->value,
        ]);
    }

    public function test_warga_bisa_menimpa_instansi_tujuan_secara_manual(): void
    {
        $defaultAgency = $this->agency();
        $otherAgency = $this->agency();
        $category = $this->category($defaultAgency);

        Sanctum::actingAs($this->warga());

        $this->post('/api/reports', [
            'title' => 'Rambu hilang',
            'description' => 'Rambu larangan parkir hilang.',
            'category_id' => $category->id,
            'agency_id' => $otherAgency->id,
            'latitude' => -7.28,
            'longitude' => 112.73,
            'photos' => [$this->photo()],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.agency_id', $otherAgency->id);
    }

    public function test_laporan_wajib_menyertakan_foto_dan_lokasi(): void
    {
        $category = $this->category();
        Sanctum::actingAs($this->warga());

        $this->postJson('/api/reports', [
            'title' => 'Tanpa foto',
            'description' => 'Deskripsi.',
            'category_id' => $category->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['photos', 'latitude', 'longitude']);
    }

    public function test_laporan_ditolak_jika_kategori_belum_punya_instansi_tujuan(): void
    {
        $category = $this->category(attributes: ['default_agency_id' => null]);
        Sanctum::actingAs($this->warga());

        $this->post('/api/reports', [
            'title' => 'Tanpa instansi',
            'description' => 'Deskripsi.',
            'category_id' => $category->id,
            'latitude' => -7.28,
            'longitude' => 112.73,
            'photos' => [$this->photo()],
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_riwayat_laporan_hanya_menampilkan_laporan_milik_sendiri(): void
    {
        $warga = $this->warga();
        $orang_lain = $this->warga();
        $category = $this->category();

        Report::factory()->count(2)->create([
            'user_id' => $warga->id,
            'category_id' => $category->id,
            'agency_id' => $category->default_agency_id,
        ]);

        Report::factory()->create([
            'user_id' => $orang_lain->id,
            'category_id' => $category->id,
            'agency_id' => $category->default_agency_id,
        ]);

        Sanctum::actingAs($warga);

        $this->getJson('/api/reports/me')
            ->assertOk()
            ->assertJsonCount(2, 'data.data');
    }

    public function test_pelapor_lain_tidak_bisa_melihat_detail_laporan_orang_lain(): void
    {
        $report = Report::factory()->create();

        Sanctum::actingAs($this->warga());

        $this->getJson("/api/reports/{$report->id}")->assertStatus(403);
    }

    public function test_deteksi_laporan_serupa_berdasarkan_radius_dan_kategori(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);
        $categoryLain = $this->category($agency);

        // ~50 m dari titik acuan.
        $dekat = Report::factory()->create([
            'category_id' => $category->id,
            'agency_id' => $agency->id,
            'latitude' => -7.289166,
            'longitude' => 112.734444,
        ]);

        // ~5 km dari titik acuan.
        Report::factory()->create([
            'category_id' => $category->id,
            'agency_id' => $agency->id,
            'latitude' => -7.334166,
            'longitude' => 112.734444,
        ]);

        // Dekat, tetapi kategori berbeda.
        Report::factory()->create([
            'category_id' => $categoryLain->id,
            'agency_id' => $agency->id,
            'latitude' => -7.289200,
            'longitude' => 112.734500,
        ]);

        Sanctum::actingAs($this->warga());

        $response = $this->getJson('/api/reports/nearby?'.http_build_query([
            'category_id' => $category->id,
            'latitude' => -7.289600,
            'longitude' => 112.734444,
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $dekat->id);
    }

    public function test_laporan_selesai_tidak_muncul_sebagai_kandidat_gabung(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        Report::factory()->status(ReportStatus::Selesai)->create([
            'category_id' => $category->id,
            'agency_id' => $agency->id,
            'latitude' => -7.289166,
            'longitude' => 112.734444,
        ]);

        Sanctum::actingAs($this->warga());

        $this->getJson('/api/reports/nearby?'.http_build_query([
            'category_id' => $category->id,
            'latitude' => -7.289166,
            'longitude' => 112.734444,
        ]))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_foto_laporan_tersimpan_dengan_tipe_before(): void
    {
        $category = $this->category();
        Sanctum::actingAs($this->warga());

        $this->post('/api/reports', [
            'title' => 'Trotoar rusak',
            'description' => 'Paving terangkat.',
            'category_id' => $category->id,
            'latitude' => -7.28,
            'longitude' => 112.73,
            'photos' => [$this->photo()],
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertDatabaseHas('report_photos', [
            'report_id' => Report::firstOrFail()->id,
            'type' => PhotoType::Before->value,
        ]);
    }
}
