<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // e.g., pensil, pulpen, penghapus
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique('category'); // Pastikan kategori unik
        });
    }
    public function down(): void {
        Schema::dropIfExists('inventories');
    }
};