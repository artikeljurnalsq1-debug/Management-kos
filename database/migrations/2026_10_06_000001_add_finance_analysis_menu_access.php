<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Beri akses menu "Analisis Keuangan" kepada owner yang daftar menu-nya
     * sudah disimpan eksplisit di user_menu_access (owner tanpa baris sama
     * sekali diizinkan semua menu, jadi tidak perlu disentuh).
     */
    public function up(): void
    {
        $ownerIds = DB::table('users')->where('role', 'owner')->pluck('id');

        foreach ($ownerIds as $userId) {
            $hasExplicit = DB::table('user_menu_access')->where('user_id', $userId)->exists();

            if ($hasExplicit) {
                DB::table('user_menu_access')->insertOrIgnore([
                    'user_id' => $userId,
                    'menu' => 'finance-analysis',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('user_menu_access')
            ->join('users', 'users.id', '=', 'user_menu_access.user_id')
            ->where('users.role', 'owner')
            ->where('menu', 'finance-analysis')
            ->delete();
    }
};
