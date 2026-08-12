<?php

namespace App\Enums;

enum ReportStatus: string
{
    case BaruMasuk = 'baru_masuk';
    case Diverifikasi = 'diverifikasi';
    case DalamPengerjaan = 'dalam_pengerjaan';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::BaruMasuk => 'Laporan Diterima',
            self::Diverifikasi => 'Diverifikasi Instansi',
            self::DalamPengerjaan => 'Dalam Pengerjaan',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Kelas warna badge status, dipakai konsisten di seluruh halaman.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::BaruMasuk => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::Diverifikasi => 'bg-amber-100 text-amber-800 ring-amber-200',
            self::DalamPengerjaan => 'bg-sky-100 text-sky-800 ring-sky-200',
            self::Selesai => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
            self::Ditolak => 'bg-rose-100 text-rose-800 ring-rose-200',
        };
    }

    /**
     * Urutan tahap untuk progress bar di halaman pemantauan.
     * Ditolak adalah cabang, jadi tidak punya urutan.
     */
    public function step(): ?int
    {
        return match ($this) {
            self::BaruMasuk => 1,
            self::Diverifikasi => 2,
            self::DalamPengerjaan => 3,
            self::Selesai => 4,
            self::Ditolak => null,
        };
    }

    /**
     * Status berikutnya yang sah dari status ini.
     *
     * @return array<int, self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::BaruMasuk => [self::Diverifikasi, self::Ditolak],
            self::Diverifikasi => [self::DalamPengerjaan],
            self::DalamPengerjaan => [self::Selesai],
            self::Selesai, self::Ditolak => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedNext(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedNext() === [];
    }

    /**
     * Status yang masih menjadi tanggungan instansi (dihitung untuk SLA).
     *
     * @return array<int, string>
     */
    public static function openValues(): array
    {
        return [
            self::BaruMasuk->value,
            self::Diverifikasi->value,
            self::DalamPengerjaan->value,
        ];
    }
}
