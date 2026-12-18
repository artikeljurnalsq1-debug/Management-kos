<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tanggal sistem untuk keperluan UJI COBA.
 *
 * Bila diaktifkan, seluruh pemakaian now()/today()/Carbon::now() di aplikasi
 * (termasuk penanda jatuh tempo otomatis) memakai tanggal simulasi, sehingga
 * alur "tanggal jatuh tempo terlambat" bisa diuji tanpa menunggu waktu nyata.
 *
 * Nilai disimpan di tabel settings (key: simulated_date, format Y-m-d).
 * Saat tidak ada nilai, aplikasi memakai waktu nyata seperti biasa.
 */
class SystemDate
{
    public const KEY = 'simulated_date';

    private static ?string $cached = null;

    /** Tanggal simulasi (Y-m-d) bila mode uji aktif, selain itu null. */
    public static function simulated(): ?string
    {
        if (self::$cached === null) {
            try {
                self::$cached = (string) (DB::table('settings')->where('key', self::KEY)->value('value') ?: '');
            } catch (\Throwable $e) {
                self::$cached = '';
            }
        }

        return self::$cached !== '' ? self::$cached : null;
    }

    public static function active(): bool
    {
        return self::simulated() !== null;
    }

    /** Instance Carbon tanggal simulasi (tengah malam) bila aktif. */
    public static function date(): ?Carbon
    {
        $date = self::simulated();

        return $date ? Carbon::parse($date)->startOfDay() : null;
    }

    /** Tanggal sistem yang berlaku sekarang (simulasi bila aktif, else waktu nyata). */
    public static function now(): Carbon
    {
        return self::date() ?? Carbon::now();
    }

    /** Waktu nyata apa adanya (diabaikan saat mode uji). */
    public static function realNow(): Carbon
    {
        $testNow = Carbon::getTestNow();
        Carbon::setTestNow();

        try {
            return Carbon::now();
        } finally {
            Carbon::setTestNow($testNow);
        }
    }

    /** Simpan tanggal simulasi (null = kembali ke waktu nyata). */
    public static function set(?string $date): void
    {
        if ($date === null) {
            DB::table('settings')->where('key', self::KEY)->delete();
            self::$cached = '';

            Carbon::setTestNow();

            return;
        }

        $value = Carbon::parse($date)->format('Y-m-d');

        $exists = DB::table('settings')->where('key', self::KEY)->exists();
        $exists
            ? DB::table('settings')->where('key', self::KEY)->update(['value' => $value, 'updated_at' => self::realNow()])
            : DB::table('settings')->insert(['key' => self::KEY, 'value' => $value, 'created_at' => self::realNow(), 'updated_at' => self::realNow()]);

        self::$cached = $value;
        self::apply();
    }

    /**
     * Terapkan tanggal simulasi ke Carbon (dipanggil tiap bootstrap aplikasi).
     *
     * Saat mode uji aktif, cookie SESI juga dijadikan "session cookie" (tidak
     * membawa jam kedaluwarsa pasti). Tanpa ini, Laravel menghitung batas
     * kedaluwarsa cookie dari now() yang ikut disimulasikan — jika tanggal
     * simulasi di masa lalu/depan jauh, cookie langsung dianggap kedaluwarsa
     * sehingga pengguna terus log out (login loop).
     */
    public static function apply(): void
    {
        $date = self::date();

        Carbon::setTestNow($date);

        config(['session.expire_on_close' => $date !== null]);
    }
}
