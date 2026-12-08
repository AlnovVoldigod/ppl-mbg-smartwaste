<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->index(['production_date', 'sppg_id'], 'idx_productions_date_sppg');
        });

        Schema::table('distributions', function (Blueprint $table) {
            $table->index(['status', 'school_id', 'production_id'], 'idx_distributions_status_school_prod');
        });

        Schema::table('food_wastes', function (Blueprint $table) {
            $table->index(['waste_date', 'source_type', 'cause_category'], 'idx_food_wastes_date_source_cause');
        });

        Schema::table('packaging_wastes', function (Blueprint $table) {
            $table->index('recorded_date', 'idx_packaging_wastes_recorded_date');
        });
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->dropIndex('idx_productions_date_sppg');
        });

        Schema::table('distributions', function (Blueprint $table) {
            $table->dropIndex('idx_distributions_status_school_prod');
        });

        Schema::table('food_wastes', function (Blueprint $table) {
            $table->dropIndex('idx_food_wastes_date_source_cause');
        });

        Schema::table('packaging_wastes', function (Blueprint $table) {
            $table->dropIndex('idx_packaging_wastes_recorded_date');
        });
    }
};
