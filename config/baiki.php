<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ruang Lingkup Wilayah
    |--------------------------------------------------------------------------
    |
    | BAIKI hanya melayani Provinsi Bali. Nilai di sini dipakai bersama oleh
    | peta (pusat, batas geser, dan zoom minimum agar peta tidak bisa keluar
    | dari Bali) serta validasi koordinat laporan di backend.
    |
    | Kotak batas sengaja sedikit lebih longgar dari garis pantai supaya titik
    | di tepi pantai dan gugusan Nusa Penida tetap masuk.
    |
    */

    'region' => [
        'name' => 'Bali',
        'center' => [-8.4095, 115.1889],
        'bounds' => [
            'south' => -8.95,
            'west' => 114.30,
            'north' => -7.95,
            'east' => 115.80,
        ],
        'default_zoom' => 9,
        'min_zoom' => 9,
    ],

    /*
    |--------------------------------------------------------------------------
    | Deteksi Laporan Serupa
    |--------------------------------------------------------------------------
    |
    | Radius (meter) di mana dua laporan pada kategori yang sama dianggap
    | melaporkan kerusakan yang sama, sehingga warga ditawari untuk bergabung
    | sebagai pelapor tambahan alih-alih membuat laporan baru.
    |
    */

    'duplicate_radius_meters' => (int) env('BAIKI_DUPLICATE_RADIUS', 150),

    /*
    |--------------------------------------------------------------------------
    | SLA & Eskalasi
    |--------------------------------------------------------------------------
    |
    | reminder_days_before : berapa hari sebelum batas SLA petugas diingatkan.
    | volume_alert_throttle_hours : jeda minimum antar reminder volume untuk
    | grup laporan yang sama, agar tidak jadi "alarm palsu" yang diabaikan.
    |
    */

    'sla' => [
        'reminder_days_before' => (int) env('BAIKI_SLA_REMINDER_DAYS', 2),
        'default_days' => (int) env('BAIKI_SLA_DEFAULT_DAYS', 7),
    ],

    'volume_alert_throttle_hours' => (int) env('BAIKI_VOLUME_THROTTLE_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Upload Foto
    |--------------------------------------------------------------------------
    */

    'photos' => [
        'disk' => env('BAIKI_PHOTO_DISK', 'public'),
        'max_per_report' => 5,
        'max_size_kb' => 5120,
    ],
];
