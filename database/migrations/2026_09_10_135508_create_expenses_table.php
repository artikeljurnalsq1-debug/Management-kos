<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['electricity', 'water', 'internet', 'cleaning', 'maintenance', 'salary', 'security', 'tax', 'equipment', 'other'])->default('other');
            $table->date('date');
            $table->decimal('amount', 12, 2);
            $table->string('description')->nullable();
            $table->string('vendor')->nullable();
            $table->string('receipt')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('date');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};