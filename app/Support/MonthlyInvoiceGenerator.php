<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Rental;
use Carbon\Carbon;

/**
 * Otomatisasi tagihan sewa bulanan.
 *
 * Setiap awal bulan (scheduler harian 00:10 + saat halaman Tagihan dibuka)
 * sistem membuatkan tagihan untuk seluruh sewa aktif, lengkap dengan kode
 * unik tagihan (INV-YYYYMM-NNNNNN) dan jatuh tempo 7 hari setelah terbit.
 *
 * Idempotent: tagihan yang sudah ada untuk periode/kamar yang sama tidak
 * akan dibuat dua kali (termasuk tagihan bulan pertama yang dibuat saat
 * sewa dibuat).
 */
class MonthlyInvoiceGenerator
{
    public const MONTH_NAMES_ID = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Jatuh tempo: hari ke-N sejak tanggal terbit (awal bulan). */
    public const DUE_DAYS = 7;

    /** Label periode tagihan, mis. "Oktober 2026". */
    public static function periodLabel(Carbon $month): string
    {
        return self::MONTH_NAMES_ID[$month->month] . ' ' . $month->year;
    }

    /**
     * Buat tagihan bulanan untuk satu periode.
     *
     * @param  Carbon  $month   bulan penagihan (hanya year & month yang dipakai)
     * @param  int|null  $kosId  batasi satu kos (null = semua kos, dipakai cron)
     * @return array{period: string, created: int, skipped: int, overdue: int}
     */
    public function generateForMonth(Carbon $month, ?int $kosId = null): array
    {
        $month = $month->copy()->startOfMonth();
        $period = self::periodLabel($month);
        $monthStart = $month->toDateString();
        $monthEnd = $month->copy()->endOfMonth()->toDateString();
        $issueDate = $monthStart;
        $dueDate = $month->copy()->addDays(self::DUE_DAYS)->toDateString();

        $rentals = Rental::withoutGlobalScopes()
            ->where('status', 'active')
            ->when($kosId !== null, fn ($q) => $q->where('kos_id', $kosId))
            ->whereDate('start_date', '<=', $monthEnd)
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $monthStart);
            })
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($rentals as $rental) {
            if (!$rental->tenant()->withoutGlobalScopes()->exists()) {
                continue;
            }

            // Sewa yang sudah membayar di muka tidak menerima tagihan selama
            // periode yang dibayarkan.
            if ($rental->isMonthCovered($month->format('Y-m'))) {
                $skipped++;
                continue;
            }

            $alreadyBilled = Invoice::withoutGlobalScopes()
                ->where('rental_id', $rental->id)
                ->where(function ($q) use ($period, $monthStart, $monthEnd) {
                    $q->where('billing_period', $period)
                        ->orWhereBetween('issue_date', [$monthStart, $monthEnd]);
                })
                ->exists();

            if ($alreadyBilled) {
                $skipped++;
                continue;
            }

            $amount = (float) $rental->rent_price;

            Invoice::withoutGlobalScopes()->create([
                'kos_id' => $rental->kos_id,
                'rental_id' => $rental->id,
                'tenant_id' => $rental->tenant_id,
                'invoice_number' => Invoice::generateUniqueNumber($month),
                'billing_period' => $period,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'amount' => $amount,
                'late_fee' => 0,
                'total_amount' => $amount,
                'status' => 'unpaid',
                'source' => Invoice::SOURCE_AUTO,
            ]);

            $created++;
        }

        $overdue = Invoice::withoutGlobalScopes()
            ->whereIn('status', ['unpaid', 'partial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);

        return [
            'period' => $period,
            'created' => $created,
            'skipped' => $skipped,
            'overdue' => $overdue,
        ];
    }

    /**
     * Pastikan tagihan bulan berjalan sudah tersedia untuk satu kos.
     * Dipanggil saat halaman Tagihan dibuka (pengganti bila cron belum jalan).
     * Idempotent: hanya menjalankan generator bila masih ada sewa yang belum
     * punya tagihan periode ini (mis. penyewa baru masuk tengah bulan).
     */
    public function ensureCurrentMonth(int $kosId): array
    {
        $label = self::periodLabel(now());

        $toBill = Rental::withoutGlobalScopes()
            ->where('kos_id', $kosId)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', now()->endOfMonth())
            ->where(fn ($q) => $q->whereNull('paid_through')
                ->orWhereRaw('paid_through < ?', [now()->format('Y-m')]))
            ->count();

        $billed = Invoice::withoutGlobalScopes()
            ->where('kos_id', $kosId)
            ->where('billing_period', $label)
            ->count();

        if ($toBill === 0 || $billed >= $toBill) {
            return ['period' => $label, 'created' => 0, 'skipped' => $toBill, 'overdue' => 0];
        }

        return $this->generateForMonth(now(), $kosId);
    }
}
