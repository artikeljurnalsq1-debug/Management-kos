<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan pembayaran sewa di muka (beberapa bulan sekaligus).
 * Saat dibuat, memperluas rentals.paid_through sehingga tagihan sewa untuk
 * periode tersebut tidak lagi dikeluarkan / ditandai lunas.
 */
class RentalPrepayment extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'rental_id', 'kos_id', 'months', 'amount',
        'period_from', 'period_through', 'note', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}