<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'kos_id', 'category', 'date', 'amount', 'description',
        'vendor', 'receipt', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}



