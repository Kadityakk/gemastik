<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Notifications\NewChatMessage;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class ChatAndRatingTest extends ApiTestCase
{
    public function test_pelapor_dan_petugas_bisa_saling_berkirim_pesan(): void
    {
        Notification::fake();

        $agency = $this->agency();
        $warga = $this->warga();
        $petugas = $this->petugas($agency);
        $report = $this->reportFor($agency, $warga);

        Sanctum::actingAs($warga);
        $this->postJson("/api/reports/{$report->id}/chat", [
            'message' => 'Apakah laporan saya sudah diproses?',
        ])->assertCreated()->assertJsonPath('data.sender_type', 'pelapor');

        Notification::assertSentTo($petugas, NewChatMessage::class);

        Sanctum::actingAs($petugas);
        $this->postJson("/api/reports/{$report->id}/chat", [
            'message' => 'Boleh minta foto dari sudut lain?',
        ])->assertCreated()->assertJsonPath('data.sender_type', 'petugas');

        Notification::assertSentTo($warga, NewChatMessage::class);

        $this->getJson("/api/reports/{$report->id}/chat")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_pesan_lawan_bicara_ditandai_terbaca_saat_riwayat_dibuka(): void
    {
        $agency = $this->agency();
        $warga = $this->warga();
        $petugas = $this->petugas($agency);
        $report = $this->reportFor($agency, $warga);

        Sanctum::actingAs($warga);
        $this->postJson("/api/reports/{$report->id}/chat", ['message' => 'Halo'])->assertCreated();

        Sanctum::actingAs($petugas);
        $this->getJson("/api/reports/{$report->id}/chat")->assertOk();

        $this->assertNotNull($report->chatMessages()->first()->read_at);
    }

    public function test_warga_lain_tidak_bisa_mengakses_chat_laporan(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);

        Sanctum::actingAs($this->warga());

        $this->getJson("/api/reports/{$report->id}/chat")->assertStatus(403);
        $this->postJson("/api/reports/{$report->id}/chat", ['message' => 'Halo'])->assertStatus(403);
    }

    public function test_pelapor_tambahan_ikut_bisa_mengakses_chat(): void
    {
        $agency = $this->agency();
        $report = $this->reportFor($agency);
        $pelaporTambahan = $this->warga();

        Sanctum::actingAs($pelaporTambahan);
        $this->postJson("/api/reports/{$report->id}/join")->assertOk();

        $this->postJson("/api/reports/{$report->id}/chat", ['message' => 'Saya juga terdampak.'])
            ->assertCreated();
    }

    public function test_rating_hanya_bisa_diberikan_setelah_laporan_selesai(): void
    {
        $agency = $this->agency();
        $warga = $this->warga();
        $report = $this->reportFor($agency, $warga);

        Sanctum::actingAs($warga);

        $this->postJson("/api/reports/{$report->id}/rating", ['rating' => 5])
            ->assertStatus(403);

        $report->forceFill(['status' => ReportStatus::Selesai])->save();

        $this->postJson("/api/reports/{$report->id}/rating", [
            'rating' => 4,
            'feedback_text' => 'Perbaikan cukup cepat, terima kasih.',
        ])->assertCreated();

        $this->assertDatabaseHas('report_ratings', [
            'report_id' => $report->id,
            'user_id' => $warga->id,
            'rating' => 4,
        ]);
    }

    public function test_rating_di_luar_rentang_ditolak(): void
    {
        $agency = $this->agency();
        $warga = $this->warga();
        $report = $this->reportFor($agency, $warga);
        $report->forceFill(['status' => ReportStatus::Selesai])->save();

        Sanctum::actingAs($warga);

        $this->postJson("/api/reports/{$report->id}/rating", ['rating' => 9])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rating');
    }

    public function test_rating_diperbarui_bila_pelapor_menilai_ulang(): void
    {
        $agency = $this->agency();
        $warga = $this->warga();
        $report = $this->reportFor($agency, $warga);
        $report->forceFill(['status' => ReportStatus::Selesai])->save();

        Sanctum::actingAs($warga);

        $this->postJson("/api/reports/{$report->id}/rating", ['rating' => 3])->assertCreated();
        $this->postJson("/api/reports/{$report->id}/rating", ['rating' => 5])->assertCreated();

        $this->assertDatabaseCount('report_ratings', 1);
        $this->assertSame(5, $report->rating()->first()->rating);
    }

    protected function reportFor($agency, $warga = null): Report
    {
        $warga ??= $this->warga();

        return Report::factory()->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $this->category($agency)->id,
        ]);
    }
}
