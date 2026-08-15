<?php

namespace App\Enums;

/**
 * Sembilan kabupaten/kota di Provinsi Bali — satu-satunya ruang lingkup BAIKI.
 *
 * Enum ini sekaligus menjadi model wilayah aplikasi: label resmi, ibu kota,
 * titik pusat peta, dan kotak batas kasar yang dipakai untuk menebak daerah
 * sebuah laporan dari koordinatnya.
 */
enum BaliRegency: string
{
    case Denpasar = 'denpasar';
    case Badung = 'badung';
    case Gianyar = 'gianyar';
    case Tabanan = 'tabanan';
    case Klungkung = 'klungkung';
    case Bangli = 'bangli';
    case Karangasem = 'karangasem';
    case Buleleng = 'buleleng';
    case Jembrana = 'jembrana';

    public function label(): string
    {
        return match ($this) {
            self::Denpasar => 'Kota Denpasar',
            self::Badung => 'Kabupaten Badung',
            self::Gianyar => 'Kabupaten Gianyar',
            self::Tabanan => 'Kabupaten Tabanan',
            self::Klungkung => 'Kabupaten Klungkung',
            self::Bangli => 'Kabupaten Bangli',
            self::Karangasem => 'Kabupaten Karangasem',
            self::Buleleng => 'Kabupaten Buleleng',
            self::Jembrana => 'Kabupaten Jembrana',
        };
    }

    /**
     * Nama pendek untuk chip filter dan label grafik yang sempit.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Denpasar => 'Denpasar',
            self::Badung => 'Badung',
            self::Gianyar => 'Gianyar',
            self::Tabanan => 'Tabanan',
            self::Klungkung => 'Klungkung',
            self::Bangli => 'Bangli',
            self::Karangasem => 'Karangasem',
            self::Buleleng => 'Buleleng',
            self::Jembrana => 'Jembrana',
        };
    }

    /**
     * Ibu kota kabupaten/kota — dipakai untuk alamat kantor instansi seeder.
     */
    public function capital(): string
    {
        return match ($this) {
            self::Denpasar => 'Denpasar',
            self::Badung => 'Mangupura',
            self::Gianyar => 'Gianyar',
            self::Tabanan => 'Tabanan',
            self::Klungkung => 'Semarapura',
            self::Bangli => 'Bangli',
            self::Karangasem => 'Amlapura',
            self::Buleleng => 'Singaraja',
            self::Jembrana => 'Negara',
        };
    }

    /**
     * Titik pusat peta daerah (lat, lng).
     *
     * @return array{0: float, 1: float}
     */
    public function center(): array
    {
        return match ($this) {
            self::Denpasar => [-8.6705, 115.2126],
            self::Badung => [-8.5800, 115.1770],
            self::Gianyar => [-8.5370, 115.3260],
            self::Tabanan => [-8.5400, 115.1250],
            self::Klungkung => [-8.5350, 115.4020],
            self::Bangli => [-8.4530, 115.3550],
            self::Karangasem => [-8.4490, 115.6120],
            self::Buleleng => [-8.1120, 115.0880],
            self::Jembrana => [-8.3600, 114.6200],
        };
    }

    /**
     * Kotak batas kasar daerah: [south, west, north, east].
     *
     * Ini pendekatan, bukan batas administratif sungguhan. Aplikasi harus
     * portabel antara MySQL dan SQLite (lihat CLAUDE.md), jadi tidak ada
     * PostGIS/polygon di database; kotak batas cukup untuk menempatkan sebuah
     * laporan ke daerah yang benar pada hampir semua titik berpenduduk di Bali.
     * Klungkung punya dua kotak karena Nusa Penida terpisah dari daratan.
     *
     * @return array<int, array{0: float, 1: float, 2: float, 3: float}>
     */
    public function boxes(): array
    {
        return match ($this) {
            self::Denpasar => [[-8.7550, 115.1700, -8.5950, 115.2800]],
            self::Klungkung => [
                [-8.6200, 115.3700, -8.4400, 115.4700],  // daratan
                [-8.8400, 115.4000, -8.6300, 115.6600],  // Nusa Penida, Lembongan, Ceningan
            ],
            self::Gianyar => [[-8.6400, 115.2200, -8.3500, 115.3750]],
            self::Bangli => [[-8.5400, 115.2900, -8.2000, 115.4700]],
            self::Karangasem => [[-8.6100, 115.4200, -8.2200, 115.7300]],
            self::Badung => [[-8.8600, 115.0900, -8.3000, 115.2600]],
            self::Tabanan => [[-8.7000, 114.9400, -8.2600, 115.1600]],
            self::Jembrana => [[-8.5000, 114.4000, -8.1000, 114.9800]],
            self::Buleleng => [[-8.3600, 114.6000, -8.0200, 115.4600]],
        };
    }

    /**
     * Urutan pengecekan kotak batas. Wilayah yang terkurung atau paling kecil
     * diperiksa lebih dulu supaya tidak "dimakan" tetangganya yang lebih besar
     * — Kota Denpasar berada di dalam cakupan Badung, dan Buleleng memanjang di
     * seluruh pesisir utara sehingga diperiksa terakhir.
     *
     * @return array<int, self>
     */
    public static function resolutionOrder(): array
    {
        return [
            self::Denpasar,
            self::Klungkung,
            self::Gianyar,
            self::Bangli,
            self::Karangasem,
            self::Badung,
            self::Tabanan,
            self::Jembrana,
            self::Buleleng,
        ];
    }

    /**
     * Daerah yang paling mungkin memuat sebuah titik koordinat.
     *
     * Titik di luar seluruh kotak (mis. lepas pantai) jatuh ke daerah dengan
     * pusat terdekat, sehingga laporan selalu punya daerah dan tidak pernah
     * hilang dari filter.
     */
    public static function fromCoordinates(?float $latitude, ?float $longitude): ?self
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        foreach (self::resolutionOrder() as $regency) {
            foreach ($regency->boxes() as [$south, $west, $north, $east]) {
                if ($latitude >= $south && $latitude <= $north
                    && $longitude >= $west && $longitude <= $east) {
                    return $regency;
                }
            }
        }

        return self::nearestTo($latitude, $longitude);
    }

    /**
     * Daerah dengan titik pusat terdekat secara euclidean derajat — cukup
     * akurat untuk pulau sekecil Bali dan tidak butuh perhitungan haversine.
     */
    public static function nearestTo(float $latitude, float $longitude): self
    {
        $nearest = self::Denpasar;
        $shortest = INF;

        foreach (self::cases() as $regency) {
            [$lat, $lng] = $regency->center();
            $distance = ($lat - $latitude) ** 2 + ($lng - $longitude) ** 2;

            if ($distance < $shortest) {
                $shortest = $distance;
                $nearest = $regency;
            }
        }

        return $nearest;
    }

    public static function tryLabel(?string $value): ?string
    {
        return $value !== null ? self::tryFrom($value)?->label() : null;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Daftar untuk dropdown filter, diurutkan alfabetis seperti label.
     *
     * @return array<int, self>
     */
    public static function sorted(): array
    {
        $cases = self::cases();
        usort($cases, fn (self $a, self $b) => strcmp($a->shortLabel(), $b->shortLabel()));

        return $cases;
    }
}
