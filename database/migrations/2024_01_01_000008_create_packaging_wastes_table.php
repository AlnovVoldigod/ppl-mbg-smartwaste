<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packaging_wastes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')->constrained('distributions')->cascadeOnDelete();
            $table->date('recorded_date');
            $table->integer('single_use_waste_count')->default(0);
            $table->decimal('single_use_waste_kg', 8, 2)->default(0.00);
            $table->integer('reusable_containers_sent')->default(0);
            $table->integer('reusable_containers_returned')->default(0);
            $table->enum('return_status', [
                'Belum Dikembalikan',
                'Dikembalikan Sebagian',
                'Lengkap'
            ])->default('Belum Dikembalikan');
            $table->boolean('verified_by_sppg')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packaging_wastes');
    }
};
