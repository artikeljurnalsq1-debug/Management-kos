<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'rooms',
            'tenants',
            'rentals',
            'invoices',
            'payments',
            'incomes',
            'expenses',
            'payment_accounts',
        ] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->foreignId('kos_id')->nullable()->after('id')->constrained('kos')->nullOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('kos_id')->nullable()->after('role')
                ->constrained('kos')->nullOnDelete();
            $t->index(['kos_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'rooms',
            'tenants',
            'rentals',
            'invoices',
            'payments',
            'incomes',
            'expenses',
            'payment_accounts',
        ] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('kos_id');
            });
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('kos_id');
        });
    }
};