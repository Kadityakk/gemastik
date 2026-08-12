<?php

namespace Tests\Feature;

use App\Enums\EscalationType;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Notifications\VolumeAlert;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class ReportJoinAndVolumeAlertTest extends ApiTestCase
{
    public function test_gabung_menaikkan_jumlah_pelapor_dan_membuat_baris_laporan_sendiri(): void
    {
        $report = $this->rootReport();
        $warga = $this->warga();

        Sanctum::actingAs($warga);

        $this->postJson("/api/reports/{$report->id}/join")
            ->assertOk()
            ->assertJsonPath('reporter_count', 2);

        $this->assertDatabaseHas('reports', [
            'user_id' => $warga->id,
            'duplicate_of_report_id' => $report->id,
            'reporter_count' => 1,
        ]);
    }

    public function test_pelapor_utama_tidak_bisa_bergabung_ke_laporannya_sendiri(): void
    {
        $report = $this->rootReport();

        Sanctum::actingAs($report->user);

        $this->postJson("/api/reports/{$report->id}/join")->assertStatus(403);
    }

    public function test_warga_tidak_bisa_bergabung_dua_kali(): void
    {
        $report = $this->rootReport();
        Sanctum::actingAs($this->warga());

        $this->postJson("/api/reports/{$report->id}/join")->assertOk();
        $this->postJson("/api/reports/{$report->id}/join")->assertStatus(403);

        $this->assertSame(2, $report->fresh()->reporter_count);
    }

    public function test_gabung_ke_laporan_gabungan_diarahkan_ke_laporan_induk(): void
    {
        $root = $this->rootReport();

        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$root->id}/join")->assertOk();

        $child = Report::where('duplicate_of_report_id', $root->id)->firstOrFail();

        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$child->id}/join")
            ->assertOk()
            ->assertJsonPath('reporter_count', 3);

        $this->assertSame(3, $root->fresh()->reporter_count);
        $this->assertSame(1, $child->fresh()->reporter_count);
    }

    public function test_laporan_yang_sudah_ditutup_tidak_bisa_digabungi(): void
    {
        $report = $this->rootReport();
        $report->forceFill(['status' => ReportStatus::Selesai])->save();

        Sanctum::actingAs($this->warga());

        $this->postJson("/api/reports/{$report->id}/join")->assertStatus(422);
    }

    public function test_reminder_volume_terkirim_saat_ambang_batas_tercapai(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $petugas = $this->petugas($agency);
        $report = $this->rootReport($agency, ['duplicate_alert_threshold' => 3]);

        // Pelapor kedua: belum mencapai ambang batas.
        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")
            ->assertOk()
            ->assertJsonPath('volume_alert_sent', false);

        Notification::assertNothingSentTo($petugas);

        // Pelapor ketiga: ambang batas tercapai.
        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")
            ->assertOk()
            ->assertJsonPath('volume_alert_sent', true);

        Notification::assertSentTo($petugas, VolumeAlert::class);

        $this->assertDatabaseHas('escalation_logs', [
            'report_id' => $report->id,
            'type' => EscalationType::Volume->value,
        ]);
    }

    public function test_reminder_volume_di_throttle_agar_tidak_jadi_alarm_palsu(): void
    {
        $agency = $this->agency();
        $report = $this->rootReport($agency, ['duplicate_alert_threshold' => 2]);

        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")
            ->assertJsonPath('volume_alert_sent', true);

        // Pelapor berikutnya dalam jendela throttle tidak memicu reminder baru.
        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")
            ->assertJsonPath('volume_alert_sent', false);

        $this->assertSame(1, $report->escalationLogs()->where('type', EscalationType::Volume->value)->count());
    }

    public function test_reminder_volume_dikirim_lagi_setelah_jendela_throttle_lewat(): void
    {
        $agency = $this->agency();
        $report = $this->rootReport($agency, ['duplicate_alert_threshold' => 2]);

        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")->assertJsonPath('volume_alert_sent', true);

        $this->travel(config('baiki.volume_alert_throttle_hours') + 1)->hours();

        Sanctum::actingAs($this->warga());
        $this->postJson("/api/reports/{$report->id}/join")->assertJsonPath('volume_alert_sent', true);

        $this->assertSame(2, $report->escalationLogs()->where('type', EscalationType::Volume->value)->count());
    }

    protected function rootReport($agency = null, array $categoryAttributes = []): Report
    {
        $agency ??= $this->agency();
        $category = $this->category($agency, $categoryAttributes);

        return Report::factory()->create([
            'user_id' => $this->warga()->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
        ]);
    }
}
