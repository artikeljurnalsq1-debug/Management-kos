<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'kos_id', 'user_id', 'name', 'identity_number', 'birth_date', 'phone', 'email', 'gender',
        'address', 'photo', 'photo_identity', 'photo_ktp', 'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function activeRental()
    {
        return $this->rentals()->where('status', 'active')->first();
    }
}



