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
     * Token warnanya didefinisikan di resources/css/app.css.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::BaruMasuk => 'bg-muted text-muted-foreground ring-border',
            self::Diverifikasi => 'bg-info-soft text-info ring-info/30',
            self::DalamPengerjaan => 'bg-secondary-soft text-secondary-hover ring-secondary/40',
            self::Selesai => 'bg-success-soft text-success ring-success/30',
            self::Ditolak => 'bg-destructive-soft text-destructive ring-destructive/30',
        };
    }

    /**
     * Warna solid status untuk elemen yang tidak bisa memakai kelas Tailwind
     * (segmen SVG donat, penanda peta Leaflet yang dirender lewat innerHTML).
     * Nilainya harus sejalan dengan badgeClasses().
     */
    public function color(): string
    {
        return match ($this) {
            self::BaruMasuk => '#6b6659',
            self::Diverifikasi => '#1565c0',
            self::DalamPengerjaan => '#ff8f00',
            self::Selesai => '#2e7d32',
            self::Ditolak => '#c62828',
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
