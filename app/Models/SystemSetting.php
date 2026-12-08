<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSetting extends Model
{
    use HasFactory;

    public const DEFAULT_DELAY_THRESHOLDS = [
        'delay_grace_hours' => 0,
        'delay_low_max_hours' => 6,
        'delay_medium_max_hours' => 24,
        'delay_high_max_hours' => 72,
    ];

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'updated_by',
    ];

    protected static ?array $cachedDelayThresholds = null;

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Clear in-process configuration cache after updates.
     */
    public static function flushCache(): void
    {
        self::$cachedDelayThresholds = null;
    }

    /**
     * Retrieve global delay threshold rules with safe fallback defaults.
     *
     * @return array{delay_grace_hours: int, delay_low_max_hours: int, delay_medium_max_hours: int, delay_high_max_hours: int}
     */
    public static function delayThresholds(): array
    {
        if (self::$cachedDelayThresholds !== null) {
            return self::$cachedDelayThresholds;
        }

        $defaults = self::DEFAULT_DELAY_THRESHOLDS;

        try {
            if (!Schema::hasTable('system_settings')) {
                return $defaults;
            }

            $stored = self::query()
                ->whereIn('key', array_keys($defaults))
                ->pluck('value', 'key');

            foreach ($defaults as $key => $fallback) {
                if ($stored->has($key) && is_numeric($stored->get($key))) {
                    $defaults[$key] = max(0, (int) $stored->get($key));
                }
            }

            // Guarantee monotonic severity brackets even if edited manually in DB
            $defaults['delay_low_max_hours'] = max(1, $defaults['delay_low_max_hours']);
            $defaults['delay_medium_max_hours'] = max($defaults['delay_low_max_hours'] + 1, $defaults['delay_medium_max_hours']);
            $defaults['delay_high_max_hours'] = max($defaults['delay_medium_max_hours'] + 1, $defaults['delay_high_max_hours']);

            self::$cachedDelayThresholds = $defaults;
        } catch (Throwable) {
            return self::DEFAULT_DELAY_THRESHOLDS;
        }

        return $defaults;
    }

    /**
     * Persist updated delay threshold settings and return old vs new maps for auditing.
     *
     * @param  array<string, int|string>  $values
     * @return array{old: array<string, int>, new: array<string, int>, primary: self}
     */
    public static function updateDelayThresholds(array $values, ?int $actorId = null): array
    {
        if (!Schema::hasTable('system_settings')) {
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
        }

        $old = self::delayThresholds();
        $meta = [
            'delay_grace_hours' => [
                'label' => 'Delay Grace Period (Hours)',
                'description' => 'Tolerance window in hours past ETA before a shipment is flagged as delayed.',
            ],
            'delay_low_max_hours' => [
                'label' => 'Low Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as LOW severity.',
            ],
            'delay_medium_max_hours' => [
                'label' => 'Medium Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as MEDIUM severity.',
            ],
            'delay_high_max_hours' => [
                'label' => 'High Severity Max Delay (Hours)',
                'description' => 'Maximum delay duration in hours classified as HIGH severity; longer delays escalate to CRITICAL.',
            ],
        ];

        $primary = null;
        foreach (self::DEFAULT_DELAY_THRESHOLDS as $key => $defaultValue) {
            $intVal = max(0, (int) ($values[$key] ?? $old[$key] ?? $defaultValue));
            $record = self::updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $intVal,
                    'type' => 'integer',
                    'group' => 'delay_thresholds',
                    'label' => $meta[$key]['label'],
                    'description' => $meta[$key]['description'],
                    'updated_by' => $actorId,
                ]
            );
            $primary ??= $record;
        }

        self::flushCache();
        $new = self::delayThresholds();

        return [
            'old' => $old,
            'new' => $new,
            'primary' => $primary,
        ];
    }
}
