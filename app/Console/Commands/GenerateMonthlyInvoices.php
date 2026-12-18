<?php

namespace App\Console\Commands;

use App\Support\MonthlyInvoiceGenerator;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'invoices:generate
        {--month= : Bulan tujuan 1-12 (default bulan berjalan)}
        {--year= : Tahun tujuan (default tahun berjalan)}
        {--months=1 : Jumlah bulan ke belakang yang dikejar}
        {--kos= : Batasi ke satu kos saja}';

    protected $description = 'Buat tagihan sewa bulanan otomatis untuk seluruh sewa aktif, lengkap dengan kode unik tagihan';

    public function handle(MonthlyInvoiceGenerator $generator): int
    {
        $base = now();
        if ($this->option('year')) {
            $base = Carbon::create((int) $this->option('year'), (int) ($this->option('month') ?? 1), 1);
        } elseif ($this->option('month')) {
            $base = Carbon::create(now()->year, (int) $this->option('month'), 1);
        }

        if (!$base) {
            $this->error('Kombinasi bulan/tahun tidak valid.');

            return self::FAILURE;
        }

        $base = $base->startOfMonth();
        $kosId = $this->option('kos') ? (int) $this->option('kos') : null;
        $months = max(1, (int) $this->option('months'));

        $totalCreated = 0;

        for ($i = $months - 1; $i >= 0; $i--) {
            $result = $generator->generateForMonth($base->copy()->subMonths($i), $kosId);
            $totalCreated += $result['created'];

            $this->line(sprintf(
                '%s | dibuat: %d | sudah ada: %d | overdue: %d',
                $result['period'],
                $result['created'],
                $result['skipped'],
                $result['overdue']
            ));
        }

        $this->info("Selesai. Total tagihan baru dibuat: {$totalCreated}.");

        return self::SUCCESS;
    }
}
