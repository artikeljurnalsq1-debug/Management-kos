<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cakupan sewa yang sudah dibayar di muka (format Y-m, mis. "2026-12").
     * Tagihan sewa untuk periode sampai bulan ini TIDAK akan dikeluarkan.
     */
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->string('paid_through', 7)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn('paid_through');
        });
    }
};