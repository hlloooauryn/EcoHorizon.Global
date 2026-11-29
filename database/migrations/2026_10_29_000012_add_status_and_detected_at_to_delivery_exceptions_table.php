<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_exceptions', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_exceptions', 'status')) {
                $table->string('status')->default('OPEN')->index()->after('category');
            }
            if (!Schema::hasColumn('delivery_exceptions', 'detected_at')) {
                $table->dateTime('detected_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('delivery_exceptions', function (Blueprint $table) {
            $table->dropColumn(['status', 'detected_at']);
        });
    }
};
