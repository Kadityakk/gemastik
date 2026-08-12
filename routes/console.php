<?php

use App\Console\Commands\CheckReportSla;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cek SLA tiap jam: reminder H-2 ke petugas dan eskalasi laporan terlambat.
Schedule::command(CheckReportSla::class)->hourly()->withoutOverlapping();
