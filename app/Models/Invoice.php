<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToKos;

    public const SOURCE_AUTO = 'auto';
    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'kos_id', 'rental_id', 'tenant_id', 'invoice_number', 'billing_period',
        'issue_date', 'due_date', 'amount', 'late_fee', 'total_amount', 'status', 'source',
    ];

    /**
     * Kode unik tagihan: INV-YYYYMM-NNNNNN (6 digit acak, dijamin unik).
     * Dipakai generator tagihan otomatis awal bulan & form buat tagihan manual.
     */
    public static function generateUniqueNumber(?Carbon $date = null): string
    {
        $period = ($date ?? now())->format('Ym');

        do {
            $number = sprintf('INV-%s-%s', $period, random_int(100000, 999999));
        } while (static::withoutGlobalScopes()->where('invoice_number', $number)->exists());

        return $number;
    }

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    /**
     * Sinkronkan status jatuh tempo dengan tanggal yang berlaku sekarang:
     * lewat jatuh tempo -> overdue, kembali sebelum jatuh tempo -> unpaid
     * (hanya yang belum punya pembayaran terverifikasi).
     *
     * Sengaja tidak di-scope kos: tanggal berlaku untuk seluruh data.
     */
    public static function syncOverdueStatus(): array
    {
        $today = now()->toDateString();

        $overdue = static::withoutGlobalScope('belongs_to_kos')
            ->whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', $today)
            ->update(['status' => 'overdue']);

        $reverted = static::withoutGlobalScope('belongs_to_kos')
            ->where('status', 'overdue')
            ->where('due_date', '>=', $today)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'verified'))
            ->update(['status' => 'unpaid']);

        return ['overdue' => $overdue, 'reverted' => $reverted];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return $this->payments->where('status', 'verified')->sum('amount');
    }

    public function getRemainingAmountAttribute(): float
    {
        return $this->total_amount - $this->paid_amount;
    }
}



