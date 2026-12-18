<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Session;

/**
 * Pengelola daftar akun yang sedang login dalam satu browser.
 *
 * Semua akun tersimpan di dalam session (database). Akun yang aktif
 * adalah user pada auth guard; akun lain tersimpan sebagai "slot" agar
 * bisa dipindah tanpa harus login ulang / logout terlebih dahulu.
 *
 * Cara pakai:
 *   - remember($user)  : tambah/update akun pada daftar.
 *   - all()            : seluruh slot (terbaru di awal).
 *   - has/remove/find  : bantu proses ganti akun.
 */
class AccountSwitcher
{
    public const SESSION_KEY = 'switcher_accounts';

    public const MAX_ACCOUNTS = 5;

    public static function remember(User $user): void
    {
        $accounts = self::all();

        $accounts = array_values(array_filter($accounts, fn ($a) => (int) $a['user_id'] !== (int) $user->id));

        $accounts[] = [
            'user_id' => (int) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'added_at' => now()->timestamp,
        ];

        usort($accounts, fn ($a, $b) => $b['added_at'] <=> $a['added_at']);

        $accounts = array_slice($accounts, 0, self::MAX_ACCOUNTS);

        Session::put(self::SESSION_KEY, $accounts);
    }

    public static function all(): array
    {
        return array_values((array) Session::get(self::SESSION_KEY, []));
    }

    public static function count(): int
    {
        return count(self::all());
    }

    public static function has(int $userId): bool
    {
        foreach (self::all() as $account) {
            if ((int) $account['user_id'] === $userId) {
                return true;
            }
        }

        return false;
    }

    public static function find(int $userId): ?array
    {
        foreach (self::all() as $account) {
            if ((int) $account['user_id'] === $userId) {
                return $account;
            }
        }

        return null;
    }

    public static function remove(int $userId): void
    {
        $accounts = array_values(array_filter(self::all(), fn ($a) => (int) $a['user_id'] !== $userId));

        Session::put(self::SESSION_KEY, $accounts);
    }
}