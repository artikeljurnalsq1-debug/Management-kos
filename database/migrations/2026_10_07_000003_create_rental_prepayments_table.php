<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan pembayaran sewa di muka (beberapa bulan sekaligus).
     * Merupakan "journal" pembayaran: memperluas rentals.paid_through dan
     * menandai tagihan periode terbayar sebagai lunas.
     */
    public function up(): void
    {
        Schema::create('rental_prepayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->unsignedTinyInteger('months');
            $table->decimal('amount', 12, 2);
            $table->string('period_from', 7);      // Y-m pertama tercakup
            $table->string('period_through', 7);   // Y-m terakhir tercakup
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_prepayments');
    }
};