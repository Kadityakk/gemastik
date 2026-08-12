<?php

namespace Tests\Feature;

use App\Enums\EscalationType;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Notifications\SlaEscalated;
use App\Notifications\SlaReminder;
use Illuminate\Support\Facades\Notification;
use Tests\ApiTestCase;

class SlaEscalationTest extends ApiTestCase
{
    public function test_reminder_dikirim_saat_mendekati_batas_sla(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $petugas = $this->petugas($agency);

        $report = $this->reportWithDeadline($agency, now()->addDay());

        $this->artisan('reports:check-sla')->assertExitCode(0);

        Notification::assertSentTo($petugas, SlaReminder::class);
        $this->assertNotNull($report->fresh()->sla_reminded_at);
    }

    public function test_reminder_tidak_dikirim_dua_kali_untuk_laporan_yang_sama(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $petugas = $this->petugas($agency);
        $this->reportWithDeadline($agency, now()->addDay());

        $this->artisan('reports:check-sla');
        $this->artisan('reports:check-sla');

        Notification::assertSentToTimes($petugas, SlaReminder::class, 1);
    }

    public function test_laporan_masih_jauh_dari_batas_sla_tidak_memicu_reminder(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $petugas = $this->petugas($agency);
        $this->reportWithDeadline($agency, now()->addDays(10));

        $this->artisan('reports:check-sla');

        Notification::assertNothingSentTo($petugas);
    }

    public function test_laporan_lewat_batas_sla_dieskalasi_ke_admin_instansi(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $admin = $this->adminInstansi($agency);
        $report = $this->reportWithDeadline($agency, now()->subDays(2));

        $this->artisan('reports:check-sla');

        Notification::assertSentTo($admin, SlaEscalated::class);

        $this->assertDatabaseHas('escalation_logs', [
            'report_id' => $report->id,
            'type' => EscalationType::Sla->value,
            'escalated_to' => $admin->id,
        ]);

        $this->assertNotNull($report->fresh()->sla_escalated_at);
    }

    public function test_eskalasi_tidak_berulang_pada_pengecekan_berikutnya(): void
    {
        $agency = $this->agency();
        $this->adminInstansi($agency);
        $report = $this->reportWithDeadline($agency, now()->subDays(2));

        $this->artisan('reports:check-sla');
        $this->artisan('reports:check-sla');

        $this->assertSame(1, $report->escalationLogs()->where('type', EscalationType::Sla->value)->count());
    }

    public function test_laporan_yang_sudah_selesai_tidak_dieskalasi(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $admin = $this->adminInstansi($agency);
        $this->reportWithDeadline($agency, now()->subDays(2), ReportStatus::Selesai);

        $this->artisan('reports:check-sla');

        Notification::assertNothingSentTo($admin);
        $this->assertDatabaseCount('escalation_logs', 0);
    }

    public function test_laporan_terlambat_muncul_di_daftar_terlambat_publik(): void
    {
        $agency = $this->agency();
        $report = $this->reportWithDeadline($agency, now()->subDays(3));
        $this->reportWithDeadline($agency, now()->addDays(3));

        $this->getJson('/api/public/late-reports')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $report->id)
            ->assertJsonPath('data.data.0.days_late', 3);
    }

    protected function reportWithDeadline($agency, $deadline, ?ReportStatus $status = null): Report
    {
        $category = $this->category($agency);

        return Report::factory()->create([
            'user_id' => $this->warga()->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'status' => ($status ?? ReportStatus::BaruMasuk)->value,
            'sla_deadline' => $deadline,
        ]);
    }
}
