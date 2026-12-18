<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sumber tagihan: 'auto' = dibuat otomatis oleh scheduler awal bulan,
     * 'manual' = dibuat owner lewat form. Unique index pada invoice_number
     * (kode unik tagihan) sudah ada sejak create_invoices_table.
     */
    public function up(): void
    {
        if (Schema::hasColumn('invoices', 'source')) {
            return;
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('source', 10)->default('manual')->after('status');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'source')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
};
