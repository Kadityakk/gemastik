<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Akun demo untuk presentasi: satu akun per role.
     * Password seluruh akun demo: "password".
     */
    public function run(): void
    {
        $this->makeUser('Superadmin Platform', 'superadmin', 'superadmin@baiki.test', UserRole::Superadmin);

        // Hanya instansi Surabaya yang punya akun demo; instansi daerah lain di
        // AgencyAndCategorySeeder hadir sebagai pilihan "Instansi Tujuan" saja,
        // jadi slug tidak boleh ditebak dari urutan baris.
        $demoAgencies = [
            'dpu' => 'Dinas Pekerjaan Umum Kota Surabaya',
            'dishub' => 'Dinas Perhubungan Kota Surabaya',
        ];

        foreach ($demoAgencies as $slug => $name) {
            $agency = Agency::where('name', $name)->first();

            if ($agency === null) {
                continue;
            }

            $this->makeUser(
                $agency->pic_name ?? "Admin {$agency->name}",
                "admin_{$slug}",
                "admin.{$slug}@baiki.test",
                UserRole::AdminInstansi,
                $agency,
            );

            $this->makeUser(
                "Petugas Lapangan {$agency->agency_type}",
                "petugas_{$slug}",
                "petugas.{$slug}@baiki.test",
                UserRole::Petugas,
                $agency,
            );
        }

        $this->makeUser('Andi Warga', 'andi', 'andi@baiki.test', UserRole::Warga);
        $this->makeUser('Rina Warga', 'rina', 'rina@baiki.test', UserRole::Warga);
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
                'origin_city' => 'Surabaya',
                'phone' => '0812'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                'agency_id' => $agency?->id,
            ],
        );

        $user->syncRoles([$role->value]);

        return $user;
    }
}
