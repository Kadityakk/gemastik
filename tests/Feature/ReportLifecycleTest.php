<?php

namespace Tests\Feature;

use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Notifications\ReportStatusChanged;
use App\Services\ReportStatusService;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class ReportLifecycleTest extends ApiTestCase
{
    public function test_petugas_menerima_laporan_dan_pelapor_dinotifikasi(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $warga = $this->warga();
        $report = $this->reportFor($agency, $warga);

        Sanctum::actingAs($this->petugas($agency));

        $this->patchJson("/api/agency/reports/{$report->id}/accept", ['note' => 'Sudah dicek.'])
            ->assertOk()
            ->assertJsonPath('data.status', ReportStatus::Diverifikasi->value);

        $report->refresh();

        $this->assertSame(ReportStatus::Diverifikasi, $report->status);
        $this->assertNotNull($report->accepted_at);
        $this->assertDatabaseHas('report_status_history', [
            'report_id' => $report->id,
            'status' => ReportStatus::Diverifikasi->value,
            'note' => 'Sudah dicek.',
        ]);

        Notification::assertSentTo($warga, ReportStatusChanged::class);
    }

    public function test_penolakan_laporan_wajib_menyertakan_alasan(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);

        Sanctum::actingAs($this->petugas($agency));

        $this->patchJson("/api/agency/reports/{$report->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rejection_reason');

        $this->patchJson("/api/agency/reports/{$report->id}/reject", [
            'rejection_reason' => 'Bukan kewenangan instansi kami.',
        ])->assertOk();

        $report->refresh();

        $this->assertSame(ReportStatus::Ditolak, $report->status);
        $this->assertSame('Bukan kewenangan instansi kami.', $report->rejection_reason);
    }

    public function test_transisi_status_yang_tidak_sah_ditolak(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);

        Sanctum::actingAs($this->petugas($agency));

        // Baru Masuk tidak bisa langsung lompat ke Dalam Pengerjaan.
        $this->patchJson("/api/agency/reports/{$report->id}/status", [
            'status' => ReportStatus::DalamPengerjaan->value,
        ])->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_alur_lengkap_sampai_selesai_membutuhkan_foto_sesudah(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);
        $petugas = $this->petugas($agency);

        Sanctum::actingAs($petugas);

        $this->patchJson("/api/agency/reports/{$report->id}/accept")->assertOk();

        $this->patchJson("/api/agency/reports/{$report->id}/status", [
            'status' => ReportStatus::DalamPengerjaan->value,
        ])->assertOk();

        // Tanpa foto "sesudah", laporan tidak boleh ditandai selesai.
        $this->patchJson("/api/agency/reports/{$report->id}/status", [
            'status' => ReportStatus::Selesai->value,
        ])->assertStatus(422);

        $this->post("/api/agency/reports/{$report->id}/status", [
            '_method' => 'PATCH',
            'status' => ReportStatus::Selesai->value,
            'photos' => [$this->photo('sesudah.jpg')],
        ], ['Accept' => 'application/json'])->assertOk();

        $report->refresh();

        $this->assertSame(ReportStatus::Selesai, $report->status);
        $this->assertNotNull($report->completed_at);
        $this->assertDatabaseHas('report_photos', [
            'report_id' => $report->id,
            'type' => PhotoType::After->value,
        ]);
    }

    public function test_perubahan_status_diturunkan_ke_pelapor_tambahan(): void
    {
        $agency = $this->agency();
        $root = $this->reportFor($agency);

        $pelaporTambahan = $this->warga();
        Sanctum::actingAs($pelaporTambahan);
        $this->postJson("/api/reports/{$root->id}/join")->assertOk();

        $child = Report::where('duplicate_of_report_id', $root->id)->firstOrFail();

        Sanctum::actingAs($this->petugas($agency));
        $this->patchJson("/api/agency/reports/{$root->id}/accept")->assertOk();

        $this->assertSame(ReportStatus::Diverifikasi, $child->fresh()->status);
    }

    public function test_petugas_instansi_lain_tidak_bisa_menindaklanjuti(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);

        Sanctum::actingAs($this->petugas($this->agency()));

        $this->patchJson("/api/agency/reports/{$report->id}/accept")->assertStatus(403);
    }

    public function test_warga_tidak_bisa_mengakses_dashboard_instansi(): void
    {
        Sanctum::actingAs($this->warga());

        $this->getJson('/api/agency/reports')->assertStatus(403);
    }

    public function test_dashboard_instansi_menampilkan_statistik_dan_penanda_volume(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency, ['duplicate_alert_threshold' => 3]);

        $ramai = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'reporter_count' => 4,
        ]);

        Report::factory()->status(ReportStatus::Selesai)->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
        ]);

        // Laporan gabungan tidak boleh muncul sebagai kasus terpisah.
        Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'duplicate_of_report_id' => $ramai->id,
        ]);

        Sanctum::actingAs($this->petugas($agency));

        $response = $this->getJson('/api/agency/reports?sort=terbanyak_pelapor')
            ->assertOk()
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('stats.baru_masuk', 1)
            ->assertJsonPath('stats.selesai', 1);

        $this->assertTrue($response->json('data.data.0.is_high_volume'));
    }

    public function test_admin_instansi_bisa_assign_petugas_lapangan(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);
        $petugas = $this->petugas($agency);

        Sanctum::actingAs($this->adminInstansi($agency));

        $this->patchJson("/api/agency/reports/{$report->id}/assign", [
            'petugas_id' => $petugas->id,
        ])->assertCreated();

        $this->assertDatabaseHas('report_assignments', [
            'report_id' => $report->id,
            'petugas_id' => $petugas->id,
        ]);
    }

    public function test_assign_menolak_petugas_dari_instansi_lain(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);
        $petugasLain = $this->petugas($this->agency());

        Sanctum::actingAs($this->adminInstansi($agency));

        $this->patchJson("/api/agency/reports/{$report->id}/assign", [
            'petugas_id' => $petugasLain->id,
        ])->assertStatus(422);
    }

    public function test_detail_laporan_menyertakan_progress_bar(): void
    {
        $agency = $this->agency();
        $warga = $this->warga();
        $report = $this->reportFor($agency, $warga);

        Sanctum::actingAs($this->petugas($agency));
        $this->patchJson("/api/agency/reports/{$report->id}/accept")->assertOk();

        Sanctum::actingAs($warga);

        $response = $this->getJson("/api/reports/{$report->id}")->assertOk();

        $this->assertSame(ReportStatus::Diverifikasi->value, $response->json('progress.current_status'));
        $this->assertSame(2, $response->json('progress.current_step'));
        $this->assertTrue($response->json('progress.steps.1.reached'));
        $this->assertFalse($response->json('progress.steps.2.reached'));
    }

    /**
     * Laporan baru masuk lengkap dengan riwayat status awal.
     */
    protected function reportFor($agency, $warga = null): Report
    {
        $warga ??= $this->warga();
        $category = $this->category($agency);

        $report = Report::factory()->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
        ]);

        ReportPhoto::create([
            'report_id' => $report->id,
            'photo_path' => 'reports/dummy.jpg',
            'type' => PhotoType::Before,
            'uploaded_by' => $warga->id,
        ]);

        app(ReportStatusService::class)->recordInitial($report, $warga);

        return $report;
    }
}
