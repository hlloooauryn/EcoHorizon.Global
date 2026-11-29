<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryException extends Model
{
    use HasFactory;

    // Canonical exception categories
    public const TYPE_CUSTOMS_HOLD = 'CUSTOMS_HOLD';
    public const TYPE_WEATHER_DELAY = 'WEATHER_DELAY';
    public const TYPE_PORT_CONGESTION = 'PORT_CONGESTION';
    public const TYPE_DAMAGED = 'DAMAGED';
    public const TYPE_MISROUTED = 'MISROUTED';
    public const TYPE_DOCUMENTATION_ISSUE = 'DOCUMENTATION_ISSUE';
    public const TYPE_OPERATIONAL_ISSUE = 'OPERATIONAL_ISSUE';

    // Canonical exception statuses
    public const STATUS_OPEN = 'OPEN';
    public const STATUS_INVESTIGATING = 'INVESTIGATING';
    public const STATUS_RESOLVED = 'RESOLVED';

    public const CATEGORY_LABELS = [
        'CUSTOMS_HOLD' => 'Customs Clearance Hold',
        'customs_clearance_issue' => 'Customs Clearance Hold',
        'WEATHER_DELAY' => 'Adverse Weather Disruption',
        'weather_disruption' => 'Adverse Weather Disruption',
        'PORT_CONGESTION' => 'Port & Terminal Congestion',
        'transport_delay' => 'Schedule & Transit Delay',
        'DAMAGED' => 'Cargo Damage Alert',
        'damaged_cargo' => 'Cargo Damage Alert',
        'MISROUTED' => 'Corridor Diversion / Reroute',
        'DOCUMENTATION_ISSUE' => 'Missing / Discrepant Documentation',
        'missing_documentation' => 'Missing / Discrepant Documentation',
        'failed_delivery_attempt' => 'Failed Delivery Handover',
        'OPERATIONAL_ISSUE' => 'General Operational Issue',
        'other_operational_issue' => 'General Operational Issue',
    ];

    protected $fillable = [
        'shipment_id',
        'transport_leg_id',
        'category',
        'status',
        'detected_at',
        'severity',
        'description',
        'action_taken',
        'assigned_operator_id',
        'is_resolved',
        'resolved_at',
        'resolution_notes',
        'impact_on_eta_hours',
        'is_customer_visible',
    ];

    protected function casts(): array
    {
        return [
            'is_resolved' => 'boolean',
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
            'impact_on_eta_hours' => 'integer',
            'is_customer_visible' => 'boolean',
        ];
    }

    /**
     * Normalize legacy or web snake_case categories into standard upper-case tokens.
     */
    public static function normalizeCategory(?string $category): string
    {
        return match (strtolower(trim((string) $category))) {
            'weather_disruption', 'weather_delay' => self::TYPE_WEATHER_DELAY,
            'customs_clearance_issue', 'customs_hold' => self::TYPE_CUSTOMS_HOLD,
            'port_congestion', 'transport_delay' => self::TYPE_PORT_CONGESTION,
            'damaged_cargo', 'damaged' => self::TYPE_DAMAGED,
            'missing_documentation', 'documentation_issue' => self::TYPE_DOCUMENTATION_ISSUE,
            'misrouted' => self::TYPE_MISROUTED,
            'failed_delivery_attempt', 'other_operational_issue', 'operational_issue' => self::TYPE_OPERATIONAL_ISSUE,
            default => strtoupper(trim((string) ($category ?: self::TYPE_OPERATIONAL_ISSUE))),
        };
    }

    /**
     * Return a concise human-readable English title key ready for __() translation.
     */
    public function humanCategoryLabel(): string
    {
        $raw = (string) $this->category;
        if (isset(self::CATEGORY_LABELS[$raw])) {
            return self::CATEGORY_LABELS[$raw];
        }

        $normalized = self::normalizeCategory($raw);
        return self::CATEGORY_LABELS[$normalized] ?? ucwords(strtolower(str_replace('_', ' ', $raw)));
    }

    /**
     * Determine whether this exception remains unresolved/active.
     */
    public function isActive(): bool
    {
        return !$this->is_resolved && strtoupper((string) $this->status) !== self::STATUS_RESOLVED;
    }

    /**
     * Determine severity level deterministically based on delay hours.
     * 0-6 hrs: low, >6-24 hrs: medium, >24 hrs: high
     */
    public static function calculateSeverityFromHours(int $hours): string
    {
        return match (true) {
            $hours <= 6 => 'low',
            $hours <= 24 => 'medium',
            default => 'high',
        };
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function transportLeg(): BelongsTo
    {
        return $this->belongsTo(TransportLeg::class);
    }

    public function assignedOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_operator_id');
    }

    public function getSeverityBadgeClass(): string
    {
        return match ($this->severity) {
            'critical' => 'bg-red-100 text-red-800 border-red-300 font-semibold',
            'high' => 'bg-amber-100 text-amber-800 border-amber-300 font-medium',
            'medium' => 'bg-yellow-50 text-yellow-800 border-yellow-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
