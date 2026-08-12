<?php

namespace Tests;

use App\Models\Agency;
use App\Models\ReportCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Storage::fake('public');
    }

    protected function warga(array $attributes = []): User
    {
        return User::factory()->warga()->create($attributes);
    }

    protected function petugas(Agency $agency): User
    {
        return User::factory()->petugas($agency)->create();
    }

    protected function adminInstansi(Agency $agency): User
    {
        return User::factory()->adminInstansi($agency)->create();
    }

    protected function superadmin(): User
    {
        return User::factory()->superadmin()->create();
    }

    protected function agency(array $attributes = []): Agency
    {
        return Agency::factory()->create($attributes);
    }

    /**
     * Kategori dengan instansi tujuan default — dasar auto-routing laporan.
     */
    protected function category(?Agency $agency = null, array $attributes = []): ReportCategory
    {
        $agency ??= $this->agency();

        return ReportCategory::factory()->create([
            'default_agency_id' => $agency->id,
            ...$attributes,
        ]);
    }

    /**
     * Foto palsu untuk upload. Dibuat lewat create() alih-alih image() agar
     * test tidak bergantung pada ekstensi GD.
     */
    protected function photo(string $name = 'kerusakan.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 200, 'image/jpeg');
    }
}
