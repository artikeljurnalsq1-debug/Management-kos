<?php

use App\Console\Commands\GenerateMonthlyInvoices;
use App\Console\Commands\MarkInvoicesOverdue;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(MarkInvoicesOverdue::class)->dailyAt('00:05');

// Tagihan sewa bulanan dibuat otomatis. Dijalankan harian (idempotent) sebagai
// jaring pengaman - puncaknya tepat tanggal 1 setiap bulan jam 00:10.
Schedule::command(GenerateMonthlyInvoices::class)->dailyAt('00:10')->withoutOverlapping();