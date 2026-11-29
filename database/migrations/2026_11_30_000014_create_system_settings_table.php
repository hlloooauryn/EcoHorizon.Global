<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 30)->default('integer');
            $table->string('group', 60)->default('delay_thresholds')->index();
            $table->string('label', 150);
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('system_settings')->insert([
            [
                'key' => 'delay_grace_hours',
                'value' => '0',
                'type' => 'integer',
                'group' => 'delay_thresholds',
                'label' => 'Delay Grace Period (Hours)',
                'description' => 'Tolerance window in hours past ETA before a shipment is flagged as delayed.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'delay_low_max_hours',
                'value' => '6',
                'type' => 'integer',
                'group' => 'delay_thresholds',
                'label' => 'Low Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as LOW severity.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'delay_medium_max_hours',
                'value' => '24',
                'type' => 'integer',
                'group' => 'delay_thresholds',
                'label' => 'Medium Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as MEDIUM severity.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'delay_high_max_hours',
                'value' => '72',
                'type' => 'integer',
                'group' => 'delay_thresholds',
                'label' => 'High Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as HIGH severity; longer delays escalate to CRITICAL.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
