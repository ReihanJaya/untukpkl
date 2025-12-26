<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // 'keluar' atau 'masuk'
            $table->string('category');
            $table->date('date');
            $table->string('name')->nullable(); // Untuk keluar
            $table->integer('volume');
            $table->string('subdit')->nullable(); // Untuk keluar
            $table->decimal('price', 10, 2)->nullable(); // Untuk masuk
            $table->decimal('total_price', 10, 2)->nullable(); // Untuk masuk
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('transactions');
    }
};