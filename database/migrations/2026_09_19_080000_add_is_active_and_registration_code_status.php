<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dukungan alur KODE UNIK 2-LANGKAH:
     *  1. Pendaftar isi nama+email+password (+role) -> sistem OTOMATIS membuat
     *     kode unik (status: pending) dan akun dibuat non-aktif (is_active=false).
     *  2. Programmer melihat pendaftar di menu Kode Unik -> kirim kode via Gmail
     *     (status: sent). Pendaftar masukkan kode -> akun aktif -> bisa login.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(false)->after('role');
        });

        Schema::table('registration_codes', function (Blueprint $table) {
            $table->enum('status', ['pending', 'sent', 'used'])->default('pending')->after('role');
            $table->string('registrant_name')->nullable()->after('target_email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        Schema::table('registration_codes', function (Blueprint $table) {
            $table->dropColumn(['status', 'registrant_name']);
        });
    }
};
