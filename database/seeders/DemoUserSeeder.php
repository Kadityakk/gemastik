<?php

namespace Database\Seeders;

use App\Enums\BaliRegency;
use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoUserSeeder extends Seeder
{
    /**
     * Akun demo untuk presentasi. Password seluruh akun: "password".
     *
     * Tabel users disinkronkan dengan tabel agencies: setiap instansi Bali
     * hasil AgencyAndCategorySeeder mendapat satu admin instansi (PIC-nya) dan
     * satu petugas lapangan, sehingga tidak ada instansi yang tidak punya
     * penanggung jawab dan tidak ada akun instansi yang menggantung.
     */
    public function run(): void
    {
        $this->makeUser('Superadmin Platform', 'superadmin', 'superadmin@baiki.test', UserRole::Superadmin);

        Agency::whereNotNull('regency')->orderBy('id')->get()->each(function (Agency $agency) {
            $slug = $this->slugFor($agency);

            $this->makeUser(
                $agency->pic_name ?? 'Admin '.$agency->name,
                "admin_{$slug}",
                "admin.{$slug}@baiki.test",
                UserRole::AdminInstansi,
                $agency,
            );

            $this->makeUser(
                'Petugas Lapangan '.$agency->coverage_area,
                "petugas_{$slug}",
                "petugas.{$slug}@baiki.test",
                UserRole::Petugas,
                $agency,
            );
        });

        // Warga demo tersebar di beberapa kabupaten/kota agar filter daerah
        // pada halaman publik punya variasi data.
        $this->makeUser('Andi Wirawan', 'andi', 'andi@baiki.test', UserRole::Warga);
        $this->makeUser('Rina Pertiwi', 'rina', 'rina@baiki.test', UserRole::Warga);
        $this->makeUser('Kadek Ayu Lestari', 'kadek', 'kadek@baiki.test', UserRole::Warga);
    }

    /**
     * Slug akun instansi: jenis dinas + daerah, mis. `pu_denpasar`,
     * `dishub_buleleng`. Tidak boleh ditebak dari urutan baris karena jumlah
     * instansi berubah mengikuti daftar kabupaten/kota.
     */
    protected function slugFor(Agency $agency): string
    {
        $kind = str_contains(mb_strtolower($agency->agency_type ?? ''), 'perhubungan') ? 'dishub' : 'pu';
        $regency = $agency->regency instanceof BaliRegency
            ? $agency->regency->value
            : Str::slug((string) $agency->regency, '_');

        return "{$kind}_{$regency}";
    }

    protected function makeUser(
        string $name,
        string $username,
        string $email,
        UserRole $role,
        ?Agency $agency = null,
    ): User {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => $username,
                'password' => 'password',
                'gender' => 'laki-laki',
                'phone' => '0812'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                'agency_id' => $agency?->id,
            ],
        );

        $user->syncRoles([$role->value]);

        return $user;
    }
}
