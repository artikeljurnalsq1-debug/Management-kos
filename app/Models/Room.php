<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'kos_id', 'room_number', 'floor', 'room_type', 'price', 'status',
        'facilities', 'description', 'photo',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function activeRental()
    {
        return $this->rentals()->where('status', 'active')->first();
    }
}
