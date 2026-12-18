<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKos;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentAccount extends Model
{
    use BelongsToKos;

    protected $fillable = [
        'kos_id', 'method', 'bank_name', 'account_name', 'account_number',
        'qr_barcode', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payment_account_id');
    }

    public function label(): string
    {
        return $this->method === 'qris'
            ? 'QRIS' . ($this->account_name ? ' (' . $this->account_name . ')' : '')
            : ($this->bank_name . ' ' . $this->account_number . ($this->account_name ? ' Ã¢â‚¬â€ ' . $this->account_name : ''));
    }
}


