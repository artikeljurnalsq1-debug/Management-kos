<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const MENU_DEFAULTS = [
        'owner' => [
            'dashboard', 'rooms', 'tenants', 'rentals', 'invoices', 'payments',
            'payment-accounts', 'incomes', 'expenses', 'finance-analysis', 'reports', 'users', 'registration-codes',
        ],
        'programmer' => [
            'dashboard', 'rooms', 'tenants', 'rentals', 'payments',
            'registration-codes', 'users',
        ],
        'admin' => [
            'dashboard', 'rooms', 'tenants', 'rentals', 'invoices', 'payments',
            'payment-accounts', 'incomes', 'expenses', 'reports', 'users', 'registration-codes',
        ],
        'tenant' => [
            'dashboard', 'rooms', 'tenants', 'rentals', 'invoices', 'payments',
        ],
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'kos_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public static function roleLabel(?string $role): string
    {
        return [
            'owner' => 'Owner',
            'admin' => 'Admin',
            'tenant' => 'Penyewa',
            'programmer' => 'Programmer',
        ][$role] ?? ucfirst((string) $role);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAdmin2(): bool
    {
        return $this->role === 'admin2';
    }

    public function tenantProfile(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    /**
     * Profil penghuni milik user ini tanpa terpengaruh scope kos aktif.
     * Dipakai penyewa agar tetap menemukan datanya walau kos belum dipilih.
     */
    public function ownTenantProfile(): ?Tenant
    {
        return Tenant::withoutGlobalScope('belongs_to_kos')
            ->where('user_id', $this->id)
            ->orderBy('id')
            ->first();
    }

    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    public function menuAccess(): HasMany
    {
        return $this->hasMany(UserMenuAccess::class);
    }

    /**
     * Daftar menu yang boleh diakses user.
     * null = belum diatur → semua menu boleh (perilaku lama).
     */
    public function allowedMenus(): ?array
    {
        $menus = $this->menuAccess()->pluck('menu')->all();

        return $menus === [] ? null : $menus;
    }

    public function canAccessMenu(string $menu): bool
    {
        $allowed = $this->allowedMenus();

        return $allowed === null || in_array($menu, $allowed, true);
    }

    public function seedMenuAccessDefaults(): void
    {
        foreach (self::MENU_DEFAULTS[$this->role] ?? [] as $menu) {
            $this->menuAccess()->firstOrCreate(['menu' => $menu]);
        }
    }
}
