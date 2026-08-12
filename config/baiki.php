<?php

return [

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
