<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class AuthTest extends ApiTestCase
{
    public function test_warga_bisa_mendaftar_dan_langsung_mendapat_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Andi Pratama',
            'username' => 'andi_p',
            'email' => 'andi@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'gender' => 'laki-laki',
            'origin_city' => 'Surabaya',
            'phone' => '081234567890',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', UserRole::Warga->value)
            ->assertJsonPath('data.user.dashboard', '/laporan')
            ->assertJsonStructure(['data' => ['token']]);

        $this->assertDatabaseHas('users', ['username' => 'andi_p']);
    }

    public function test_pendaftaran_warga_menolak_username_ganda(): void
    {
        $this->warga(['username' => 'andi_p']);

        $this->postJson('/api/auth/register', [
            'name' => 'Andi Lain',
            'username' => 'andi_p',
            'email' => 'lain@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'gender' => 'laki-laki',
            'origin_city' => 'Malang',
            'phone' => '081234567891',
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_login_bisa_memakai_username_maupun_email(): void
    {
        $user = $this->warga(['username' => 'rina', 'email' => 'rina@example.test']);

        $this->postJson('/api/auth/login', ['login' => 'rina', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        $this->postJson('/api/auth/login', ['login' => 'rina@example.test', 'password' => 'password'])
            ->assertOk();
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->warga(['username' => 'rina']);

        $this->postJson('/api/auth/login', ['login' => 'rina', 'password' => 'salah-sekali'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('login');
    }

    public function test_pendaftaran_instansi_berstatus_pending_dan_belum_bisa_login(): void
    {
        $category = ReportCategory::factory()->create();

        $this->postJson('/api/auth/register/agency', [
            'name' => 'Dinas Pekerjaan Umum Kota Uji',
            'agency_type' => 'Dinas PU',
            'category_ids' => [$category->id],
            'coverage_area' => 'Kota Uji',
            'address' => 'Jl. Uji No. 1',
            'pic_name' => 'Budi',
            'pic_position' => 'Kabid',
            'official_email' => 'dpu@ujikota.go.id',
            'official_phone' => '0311234567',
            'username' => 'dpu_uji',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'legal_document' => UploadedFile::fake()->create('sk.pdf', 300, 'application/pdf'),
        ])->assertCreated();

        $agency = Agency::where('name', 'Dinas Pekerjaan Umum Kota Uji')->firstOrFail();

        $this->assertSame(VerificationStatus::Pending, $agency->verification_status);
        $this->assertTrue(User::where('username', 'dpu_uji')->firstOrFail()->hasRoleOf(UserRole::AdminInstansi));

        $this->postJson('/api/auth/login', ['login' => 'dpu_uji', 'password' => 'rahasia123'])
            ->assertStatus(403);
    }

    public function test_pendaftaran_instansi_wajib_melampirkan_dokumen_legalitas(): void
    {
        $category = ReportCategory::factory()->create();

        $this->postJson('/api/auth/register/agency', [
            'name' => 'Dinas Tanpa Dokumen',
            'agency_type' => 'Dinas PU',
            'category_ids' => [$category->id],
            'coverage_area' => 'Kota Uji',
            'address' => 'Jl. Uji No. 1',
            'pic_name' => 'Budi',
            'pic_position' => 'Kabid',
            'official_email' => 'tanpa@ujikota.go.id',
            'official_phone' => '0311234567',
            'username' => 'tanpa_dok',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(422)->assertJsonValidationErrors('legal_document');
    }

    public function test_superadmin_menyetujui_instansi_lalu_pic_bisa_login(): void
    {
        $agency = Agency::factory()->pending()->create();
        $category = ReportCategory::factory()->create(['default_agency_id' => null]);
        $agency->handledCategories()->attach($category->id);

        $pic = User::factory()->adminInstansi($agency)->create(['username' => 'pic_dinas']);

        Sanctum::actingAs($this->superadmin());

        $this->patchJson("/api/admin/agencies/{$agency->id}/verify", ['decision' => 'approved'])
            ->assertOk();

        $this->assertTrue($agency->fresh()->isApproved());

        // Kategori yang belum punya instansi tujuan kini di-routing ke instansi ini.
        $this->assertSame($agency->id, $category->fresh()->default_agency_id);

        $this->postJson('/api/auth/login', ['login' => $pic->username, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.role', UserRole::AdminInstansi->value);
    }

    public function test_penolakan_instansi_wajib_menyertakan_alasan(): void
    {
        $agency = Agency::factory()->pending()->create();
        Sanctum::actingAs($this->superadmin());

        $this->patchJson("/api/admin/agencies/{$agency->id}/verify", ['decision' => 'rejected'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rejection_reason');

        $this->patchJson("/api/admin/agencies/{$agency->id}/verify", [
            'decision' => 'rejected',
            'rejection_reason' => 'Dokumen legalitas tidak sah.',
        ])->assertOk();

        $this->assertSame(VerificationStatus::Rejected, $agency->fresh()->verification_status);
    }

    public function test_warga_tidak_bisa_mengakses_endpoint_superadmin(): void
    {
        Sanctum::actingAs($this->warga());

        $this->getJson('/api/admin/agencies')->assertStatus(403);
    }

    public function test_admin_instansi_bisa_menambah_akun_petugas(): void
    {
        $agency = $this->agency();
        Sanctum::actingAs($this->adminInstansi($agency));

        $this->postJson('/api/agency/staff', [
            'name' => 'Petugas Lapangan',
            'username' => 'petugas_1',
            'email' => 'petugas1@dinas.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertCreated()->assertJsonPath('data.role', UserRole::Petugas->value);

        $this->assertDatabaseHas('users', [
            'username' => 'petugas_1',
            'agency_id' => $agency->id,
        ]);
    }

    public function test_petugas_tidak_bisa_menambah_akun_petugas(): void
    {
        $agency = $this->agency();
        Sanctum::actingAs($this->petugas($agency));

        $this->postJson('/api/agency/staff', [
            'name' => 'Petugas Lain',
            'username' => 'petugas_2',
            'email' => 'petugas2@dinas.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(403);
    }
}
