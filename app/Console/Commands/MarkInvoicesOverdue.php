<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class MarkInvoicesOverdue extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Ubah status tagihan yang melewati jatuh tempo menjadi overdue';

    public function handle(): int
    {
        $sync = Invoice::syncOverdueStatus();

        $this->info("{$sync['overdue']} tagihan ditandai sebagai overdue, {$sync['reverted']} kembali ke belum bayar.");

        return self::SUCCESS;
    }
}