<?php

namespace App\Support;

use App\Models\Kos;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Penyelesaian "kos aktif" bagi user yang sedang login.
 *
 * - owner : kos dipilih via session (current_kos_id), default kos pertama miliknya.
 * - admin/admin2 : kos pada users.kos_id.
 * - tenant : kos pada profil penyewa (tenants.kos_id).
 */
class KosContext
{
    public const SESSION_KEY = 'current_kos_id';

    /** id kos aktif untuk user login, atau null. */
    public static function id(): ?int
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        return match ($user->role) {
            'owner' => self::ownerActiveId($user),
            'admin', 'admin2' => $user->kos_id,
            'tenant' => $user->kos_id ?: optional(
                $user->tenantProfile()->withoutGlobalScope('belongs_to_kos')->first()
            )->kos_id,
            default => null,
        };
    }

    public static function currentId(): ?int
    {
        return self::id();
    }

    /** Alias id() — kompatibilitas pemanggil lama. */
    public static function activeId(): ?int
    {
        return self::id();
    }

    /** Alias switch() — kompatibilitas pemanggil lama. */
    public static function setActive(?int $kosId, $user = null): bool
    {
        return self::switch($kosId);
    }

    /** Model kos aktif (sidebar / nama kos), atau null. */
    public static function active(): ?Kos
    {
        $id = self::id();
        return $id ? Kos::find($id) : null;
    }

    /** Daftar kos yang tersedia untuk user (switcher). */
    public static function available(): Collection
    {
        $user = auth()->user();
        if (!$user) {
            return collect();
        }

        if ($user->role === 'owner') {
            return self::owned();
        }

        $id = self::id();
        return $id ? collect([Kos::find($id)]) : collect();
    }

    /** Semua kos milik owner yang sedang login. */
    public static function owned(): Collection
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'owner') {
            return collect();
        }

        return Kos::query()
            ->where('owner_id', auth()->id())
            ->orderBy('name')
            ->get();
    }

    /** Ganti kos aktif (owner saja, wajib kos miliknya). */
    public static function switch(?int $kosId): bool
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'owner') {
            return false;
        }

        if ($kosId === null) {
            Session::forget(self::SESSION_KEY);
            return true;
        }

        $ownedIds = self::owned()->pluck('id')->all();
        if (!in_array($kosId, $ownedIds, true)) {
            return false;
        }

        Session::put(self::SESSION_KEY, $kosId);
        return true;
    }

    /** Bagikan data kos ke semua view (sidebar switcher + nama kos aktif). */
    public static function share(): void
    {
        view()->share([
            'activeKos' => self::active(),
            'availableKos' => self::available(),
        ]);
    }

    private static function ownerActiveId($user): ?int
    {
        $owned = self::owned();
        if ($owned->isEmpty()) {
            Session::forget(self::SESSION_KEY);
            return null;
        }

        $selected = (int) Session::get(self::SESSION_KEY, 0);
        if ($selected && $owned->pluck('id')->contains($selected)) {
            return (int) $selected;
        }

        $first = (int) $owned->first()->id;
        Session::put(self::SESSION_KEY, $first);
        return (int) $first;
    }
}
