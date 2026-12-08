<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_wastes', function (Blueprint $table) {
            $table->id();
            $table->enum('source_type', ['sppg', 'school']);
            $table->foreignId('production_id')->nullable()->constrained('productions')->nullOnDelete();
            $table->foreignId('distribution_id')->nullable()->constrained('distributions')->nullOnDelete();
            $table->date('waste_date');
            $table->integer('wasted_portions');
            $table->decimal('wasted_weight_kg', 8, 2);
            $table->enum('cause_category', [
                'Porsi Berlebih',
                'Kurang Diminati Siswa',
                'Terlambat Distribusi',
                'Kualitas/Basi',
                'Lainnya'
            ]);
            $table->text('notes')->nullable();
            $table->string('evidence_photo')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_wastes');
    }
};
