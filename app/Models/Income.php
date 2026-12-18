<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'kos_id', 'payment_id', 'category', 'date', 'amount',
        'description', 'reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}



