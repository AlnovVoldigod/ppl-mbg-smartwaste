<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('category', ['Makanan Utama', 'Lauk & Sayur', 'Buah & Susu'])->default('Makanan Utama');
            $table->enum('packaging_type', ['Wadah Guna Ulang', 'Kemasan Sekali Pakai'])->default('Wadah Guna Ulang');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
