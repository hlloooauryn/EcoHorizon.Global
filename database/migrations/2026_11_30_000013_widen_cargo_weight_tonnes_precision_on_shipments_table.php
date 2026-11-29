<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Expand cargo_weight_tonnes precision to 4 decimal places so sub-kilogram (0.1 kg = 0.0001 t)
     * entries convert cleanly from kg UI inputs without rounding to whole kilograms.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->decimal('cargo_weight_tonnes', 12, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->decimal('cargo_weight_tonnes', 10, 3)->change();
        });
    }
};
