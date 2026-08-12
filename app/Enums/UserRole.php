<?php

namespace App\Enums;

enum UserRole: string
{
    case Warga = 'warga';
    case Petugas = 'petugas';
    case AdminInstansi = 'admin_instansi';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Warga => 'Warga',
            self::Petugas => 'Petugas Instansi',
            self::AdminInstansi => 'Admin Instansi',
            self::Superadmin => 'Superadmin Platform',
        };
    }

    /**
     * Halaman tujuan setelah login, dipakai web maupun klien API untuk redirect.
     */
    public function dashboard(): string
    {
        return match ($this) {
            self::Warga => '/laporan',
            self::Petugas, self::AdminInstansi => '/instansi/laporan',
            self::Superadmin => '/superadmin/instansi',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
