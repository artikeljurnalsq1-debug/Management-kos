<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah role "programmer" (akun teknis pengembang) ke enum users.role.
     *
     * Role programmer MELIHAT menu "Kode Unik Registrasi" — kode untuk
     * calon owner/admin/tenant — namun TIDAK punya akses data operasional
     * kos (dipastikan dengan CheckRole middleware + scoping controller).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('owner','admin','tenant','programmer') NOT NULL DEFAULT 'tenant'");
    }

    /**
     * Kembalikan ke enum asli; data ber-role programmer (jika ada) tidak
     * bisa dipetakan — beri prioritas: lepas relasi lalu jadikan tenant.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('role', 'programmer')
            ->update(['role' => 'tenant']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('owner','admin','tenant') NOT NULL DEFAULT 'tenant'");
    }
};
