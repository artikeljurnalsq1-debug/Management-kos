<?php

namespace App\Models\Concerns;

use App\Models\Kos;
use App\Support\KosContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relasi kos() + kolom kos_id untuk model yang menempel pada satu kos.
 *
 * Memberlakukan GLOBAL SCOPE "kos aktif" agar setiap query otomatis
 * terisolasi ke kos aktif user — sehingga controller/modul lain langsung
 * aman tanpa harus menyebutkan where(kos_id) satu per satu.
 *
 * Ketika dijalankan dari console (seeder/tinker) scope tidak aktif,
 * karena di situ belum ada user login.
 */
trait BelongsToKos
{
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /** Scope manual ke satu kos tertentu. */
    public function scopeForKos(Builder $query, ?int $kosId): Builder
    {
        return $query->where('kos_id', $kosId);
    }

    /** Scope ke kos aktif user. */
    public function scopeForActiveKos(Builder $query): Builder
    {
        return $query->where('kos_id', KosContext::id());
    }

    protected static function bootBelongsToKos(): void
    {
        static::addGlobalScope('belongs_to_kos', function (Builder $builder) {
            // Jangan isolasi query saat tidak ada user login
            // (cron/console/seeder/tools).
            if (!auth()->check()) {
                return;
            }

            $user = auth()->user();

            // Programmer (peran teknis) boleh melihat data lintas kos.
            if ($user->role === 'programmer') {
                return;
            }

            $kosId = KosContext::id();
            if ($kosId !== null) {
                $builder->where('kos_id', $kosId);

                return;
            }

            // owner/admin/tenant tanpa kos aktif -> tampilkan kosong, agar
            // data satu kos tidak bocor ke pengguna kos lain.
            $builder->whereRaw('1 = 0');
        });

        // Isi kos_id secara otomatis saat membuat record (bila belum diisi).
        static::creating(function (Model $model) {
            $kh = $model->getAttribute('kos_id');
            if ($kh === null || $kh === '') {
                $ctx = KosContext::id();
                if ($ctx !== null) {
                    $model->setAttribute('kos_id', $ctx);
                }
            }
        });
    }
}
