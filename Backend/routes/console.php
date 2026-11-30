<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwalkan pemeriksaan transaksi peminjaman jatuh tempo dan keterlambatan setiap hari
Schedule::command('loans:check-overdue')->daily();
