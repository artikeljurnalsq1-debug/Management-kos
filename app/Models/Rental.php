<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rental extends Model
{
    use BelongsToKos;

protected $fillable = [
        'kos_id', 'tenant_id', 'room_id', 'start_date', 'end_date',
        'rent_price', 'deposit', 'status', 'paid_through', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'rent_price' => 'decimal:2',
            'deposit' => 'decimal:2',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function prepayments(): HasMany
    {
        return $this->hasMany(RentalPrepayment::class);
    }

    /** Apakah periode suatu bulan (Y-m) sudah terbayar di muka? */
    public function isMonthCovered(string $ym): bool
    {
        return $this->paid_through !== null && $ym <= $this->paid_through;
    }
}



