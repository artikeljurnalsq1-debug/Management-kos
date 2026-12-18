<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RegistrationCode extends Model
{
    /** @use HasFactory<\Database\Factories\RegistrationCodeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'role',
        'kos_id',
        'target_email',
        'expires_at',
        'used_by_user_id',
        'used_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    public function isUsed(): bool
    {
        return $this->used_by_user_id !== null || $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAvailable(string $role): bool
    {
        return !$this->isUsed() && !$this->isExpired() && $this->role === $role;
    }

    public function markUsed(User $user): self
    {
        $this->update([
            'used_by_user_id' => $user->id,
            'used_at' => now(),
        ]);

        return $this;
    }

    public static function generate(string $role, ?string $targetEmail = null, ?int $expireDays = 7, ?int $createdBy = null, ?int $kosId = null): self
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return static::create([
            'code' => $code,
            'role' => $role,
            'kos_id' => $role === 'owner' ? null : $kosId,
            'target_email' => $targetEmail,
            'expires_at' => $expireDays ? now()->addDays($expireDays) : null,
            'created_by' => $createdBy ?? auth()->id(),
        ]);
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'owner' => 'Owner (Pemilik Kos)',
            'admin' => 'Admin',
            default => 'Penyewa',
        };
    }
}
