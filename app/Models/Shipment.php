<?php

namespace App\Models;

use App\Services\ShipmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tracking_number',
        'customer_user_id',
        'assigned_operator_id',
        'service_level_id',
        'destination_type',
        'origin_location_id',
        'destination_location_id',
        'sender_business_name',
        'sender_contact_name',
        'sender_phone',
        'sender_email',
        'sender_address',
        'receiver_business_name',
        'receiver_contact_name',
        'receiver_phone',
        'receiver_email',
        'receiver_address',
        'cargo_description',
        'cargo_weight_tonnes',
        'cargo_volume_cbm',
        'package_count',
        'package_type',
        'special_instructions',
        'current_status',
        'eta',
        'original_eta',
        'actual_delivery_date',
        'total_distance_km',
        'total_estimated_co2e_kg',
        'carbon_calculation_notes',
        'proof_of_delivery_receiver_name',
        'proof_of_delivery_notes',
        'proof_of_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'cargo_weight_tonnes' => 'float',
            'cargo_volume_cbm' => 'float',
            'package_count' => 'integer',
            'eta' => 'datetime',
            'original_eta' => 'datetime',
            'actual_delivery_date' => 'datetime',
            'total_distance_km' => 'float',
            'total_estimated_co2e_kg' => 'float',
            'proof_of_delivery_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_operator_id');
    }

    public function serviceLevel(): BelongsTo
    {
        return $this->belongsTo(ServiceLevel::class);
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function transportLegs(): HasMany
    {
        return $this->hasMany(TransportLeg::class)->orderBy('sequence_number', 'asc');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc');
    }

    public function recentTrackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'desc');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function deliveryExceptions(): HasMany
    {
        return $this->hasMany(DeliveryException::class)->orderBy('created_at', 'desc');
    }

    public function activeExceptions(): HasMany
    {
        return $this->hasMany(DeliveryException::class)->where('is_resolved', false);
    }

    public function hasActiveException(): bool
    {
        if ($this->relationLoaded('activeExceptions')) {
            return $this->activeExceptions->isNotEmpty();
        }

        if ($this->relationLoaded('deliveryExceptions')) {
            return $this->deliveryExceptions->contains(fn($e) => $e->isActive());
        }

        return $this->activeExceptions()->exists();
    }

    public function hasCriticalException(): bool
    {
        if ($this->relationLoaded('activeExceptions')) {
            return $this->activeExceptions->contains('severity', 'critical');
        }

        if ($this->relationLoaded('deliveryExceptions')) {
            return $this->deliveryExceptions->contains(fn($e) => $e->isActive() && $e->severity === 'critical');
        }

        return $this->activeExceptions()->where('severity', 'critical')->exists();
    }

    public function isDelayed(): bool
    {
        return (new \App\Services\EtaService())->isDelayed($this);
    }

    /**
     * Scope query to shipments considered delayed per global threshold settings.
     */
    public function scopeWhereDelayed(Builder $query): Builder
    {
        $graceHours = (int) (SystemSetting::delayThresholds()['delay_grace_hours'] ?? 0);
        $cutoff = now()->subHours($graceHours);

        return $query->where(function (Builder $q) use ($cutoff) {
            $q->where('current_status', 'DELAYED')
                ->orWhere(function (Builder $sub) use ($cutoff) {
                    $sub->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
                        ->whereNotNull('eta')
                        ->where('eta', '<', $cutoff);
                });
        });
    }

    /**
     * Apply shared search, filters, and safe server-side sorting across registries & portals.
     */
    public function scopeApplyRegistryFilters(Builder $query, Request $request): Builder
    {
        if ($request->filled('status')) {
            $statusFilter = strtoupper(trim($request->string('status')->toString()));
            if ($statusFilter === 'DELAYED') {
                $query->whereDelayed();
            } else {
                $query->where('current_status', $statusFilter);
            }
        }

        if ($request->filled('service_level_id')) {
            $query->where('service_level_id', $request->input('service_level_id'));
        }

        if ($request->filled('destination_type')) {
            $query->where('destination_type', $request->string('destination_type')->toString());
        }

        if ($request->filled('exception_status') && $request->input('exception_status') === 'active') {
            $query->whereHas('activeExceptions');
        }

        if ($request->filled('carrier')) {
            $carrier = trim((string) $request->input('carrier'));
            $query->whereHas('transportLegs', fn (Builder $lq) => $lq->where('carrier_name', $carrier));
        }

        if ($request->filled('origin_location_id')) {
            $query->where('origin_location_id', $request->input('origin_location_id'));
        }

        if ($request->filled('destination_location_id')) {
            $query->where('destination_location_id', $request->input('destination_location_id'));
        }

        if ($request->filled('start_date')) {
            try {
                $startDate = Carbon::parse((string) $request->input('start_date'))->startOfDay();
                $query->where('created_at', '>=', $startDate);
            } catch (\Throwable) {
                // Ignore invalid date input safely
            }
        }

        if ($request->filled('end_date')) {
            try {
                $endDate = Carbon::parse((string) $request->input('end_date'))->endOfDay();
                $query->where('created_at', '<=', $endDate);
            } catch (\Throwable) {
                // Ignore invalid date input safely
            }
        }

        if ($request->filled('delayed')) {
            $delayedFlag = strtolower(trim((string) $request->input('delayed')));
            if (in_array($delayedFlag, ['1', 'true', 'yes', 'delayed'], true)) {
                $query->whereDelayed();
            } elseif (in_array($delayedFlag, ['0', 'false', 'no', 'on_time'], true)) {
                $graceHours = (int) (SystemSetting::delayThresholds()['delay_grace_hours'] ?? 0);
                $cutoff = now()->subHours($graceHours);
                $query->where('current_status', '!=', 'DELAYED')
                    ->where(function (Builder $sub) use ($cutoff) {
                        $sub->whereIn('current_status', ['DELIVERED', 'CANCELLED'])
                            ->orWhereNull('eta')
                            ->orWhere('eta', '>=', $cutoff);
                    });
            }
        }

        if ($request->filled('search')) {
            $query->searchByReferenceOrManifest((string) $request->input('search'), true);
        }

        $sort = (string) $request->input('sort', 'newest');

        return match ($sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'eta_asc' => $query->orderByRaw('CASE WHEN eta IS NULL THEN 1 ELSE 0 END, eta ASC'),
            'eta_desc' => $query->orderByRaw('CASE WHEN eta IS NULL THEN 1 ELSE 0 END, eta DESC'),
            'weight_desc' => $query->orderBy('cargo_weight_tonnes', 'desc'),
            'status' => $query->orderBy('current_status', 'asc')->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    /**
     * Build a clear human-readable delay explanation for customer and operator panels.
     */
    public function delayReasonSummary(bool $customerVisibleOnly = false): ?string
    {
        if (!$this->isDelayed()) {
            return null;
        }

        $exceptions = $this->relationLoaded('activeExceptions')
            ? $this->activeExceptions
            : $this->activeExceptions()->get();

        if ($customerVisibleOnly) {
            $exceptions = $exceptions->where('is_customer_visible', true);
        }

        if ($exceptions->isNotEmpty()) {
            $first = $exceptions->first();
            $impact = (int) ($first->impact_on_eta_hours ?? 0);
            $impactNote = $impact > 0 ? " (+{$impact}h)" : '';

            return __($first->humanCategoryLabel()) . ': ' . $first->description . $impactNote;
        }

        $delayHours = (new \App\Services\EtaService())->calculateDelayHours($this);
        if ($this->original_eta && $this->eta && $this->eta->gt($this->original_eta)) {
            $shift = (int) ceil($this->original_eta->diffInHours($this->eta, true));
            return __('Schedule shifted +:hours hours past the original target ETA.', ['hours' => max(1, $shift)]);
        }

        if ($delayHours > 0) {
            return __('Shipment is currently :hours hour(s) past scheduled ETA.', ['hours' => $delayHours]);
        }

        return __('Schedule delayed due to operational corridor adjustments.');
    }

    /**
     * Build structured delay metadata including hours delayed, severity tier, and active threshold rule.
     *
     * @return array{is_delayed: bool, delay_hours: int, severity: ?string, threshold_rule: string, reason: ?string}
     */
    public function delayMeta(bool $customerVisibleOnly = false): array
    {
        $thresholds = SystemSetting::delayThresholds();
        $grace = (int) ($thresholds['delay_grace_hours'] ?? 0);
        $lowMax = (int) ($thresholds['delay_low_max_hours'] ?? 6);
        $medMax = (int) ($thresholds['delay_medium_max_hours'] ?? 24);
        $highMax = (int) ($thresholds['delay_high_max_hours'] ?? 72);

        $thresholdRule = __('Grace: :graceh • 0–:lowh LOW • >:lowh–:medh MEDIUM • >:medh–:highh HIGH • >:highh CRITICAL', [
            'grace' => $grace,
            'low' => $lowMax,
            'med' => $medMax,
            'high' => $highMax,
        ]);

        $etaService = new \App\Services\EtaService();
        $isDelayed = $etaService->isDelayed($this);

        if (!$isDelayed) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'severity' => null,
                'threshold_rule' => $thresholdRule,
                'reason' => null,
            ];
        }

        $delayHours = $etaService->calculateDelayHours($this);
        if ($delayHours <= 0) {
            $exceptions = $this->relationLoaded('activeExceptions')
                ? $this->activeExceptions
                : $this->activeExceptions()->get();
            if ($customerVisibleOnly) {
                $exceptions = $exceptions->where('is_customer_visible', true);
            }
            $delayHours = (int) $exceptions->sum('impact_on_eta_hours');
        }

        $severity = $etaService->classifySeverity($delayHours);

        return [
            'is_delayed' => true,
            'delay_hours' => $delayHours,
            'severity' => $severity,
            'threshold_rule' => $thresholdRule,
            'reason' => $this->delayReasonSummary($customerVisibleOnly),
        ];
    }

    /**
     * Mask sensitive business or signatory names on unauthenticated public endpoints.
     */
    public static function maskPartyLabel(?string $raw): string
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return __('Authorized Enterprise Party');
        }

        $parts = preg_split('/\s+/', $clean) ?: [];
        $masked = array_map(function (string $word): string {
            $len = mb_strlen($word);
            if ($len <= 2) {
                return $word;
            }
            $prefix = mb_substr($word, 0, min(2, $len));

            return $prefix . str_repeat('*', min(4, max(2, $len - 2)));
        }, $parts);

        return implode(' ', $masked);
    }

    public function isDelivered(): bool
    {
        return $this->current_status === 'DELIVERED';
    }

    public function isCancelled(): bool
    {
        return $this->current_status === 'CANCELLED';
    }

    public function getStatusColorClass(): string
    {
        return match ($this->current_status) {
            'DELIVERED' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'OUT_FOR_DELIVERY', 'IN_TRANSIT', 'PICKED_UP' => 'bg-sky-100 text-sky-800 border-sky-200',
            'ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL', 'CUSTOMS_CLEARANCE', 'AWAITING_CUSTOMER_PICKUP' => 'bg-teal-100 text-teal-800 border-teal-200',
            'DELAYED' => 'bg-amber-100 text-amber-800 border-amber-200',
            'DELIVERY_EXCEPTION' => 'bg-red-100 text-red-800 border-red-200',
            'CANCELLED' => 'bg-slate-100 text-slate-700 border-slate-200',
            default => 'bg-blue-50 text-blue-700 border-blue-200',
        };
    }

    /**
     * Scope query to match tracking number, optional party/cargo fields, or manifest sub-items & HS codes.
     */
    public function scopeSearchByReferenceOrManifest(Builder $query, string $rawTerm, bool $includePartyAndCargo = false): Builder
    {
        $term = trim($rawTerm);
        if ($term === '') {
            return $query;
        }

        $cleanUpper = strtoupper($term);
        $escapedLower = addcslashes(mb_strtolower($term), '%_\\');
        $normalizedHs = ShipmentService::normalizeHsCodeForSearch($term);

        return $query->where(function (Builder $sub) use ($cleanUpper, $escapedLower, $normalizedHs, $includePartyAndCargo) {
            if ($includePartyAndCargo) {
                $sub->whereRaw('LOWER(tracking_number) LIKE ?', ["%{$escapedLower}%"])
                    ->orWhereRaw('LOWER(cargo_description) LIKE ?', ["%{$escapedLower}%"])
                    ->orWhereRaw('LOWER(sender_business_name) LIKE ?', ["%{$escapedLower}%"])
                    ->orWhereRaw('LOWER(receiver_business_name) LIKE ?', ["%{$escapedLower}%"]);
            } else {
                $sub->whereRaw('UPPER(tracking_number) = ?', [$cleanUpper]);
            }

            $sub->orWhereHas('items', function (Builder $iq) use ($escapedLower, $normalizedHs, $includePartyAndCargo) {
                $iq->whereRaw('LOWER(item_description) LIKE ?', ["%{$escapedLower}%"]);
                if ($normalizedHs !== '') {
                    $normalizedExpr = "REPLACE(REPLACE(REPLACE(UPPER(COALESCE(hs_code, '')), '.', ''), ' ', ''), '-', '')";
                    if ($includePartyAndCargo) {
                        $iq->orWhereRaw("{$normalizedExpr} LIKE ?", ["%{$normalizedHs}%"]);
                    } else {
                        $iq->orWhereRaw("{$normalizedExpr} = ?", [$normalizedHs]);
                    }
                }
            });
        });
    }

    /**
     * Format cargo weight clearly in kilograms with metric tonne equivalent.
     */
    public function formattedWeightSummary(): string
    {
        $tonnes = (float) $this->cargo_weight_tonnes;
        $kg = round($tonnes * 1000, 1);
        $kgDecimals = abs($kg - round($kg)) < 0.05 ? 0 : 1;
        $kgFormatted = number_format($kg, $kgDecimals);
        $tonnesDecimals = $tonnes < 1 ? 4 : 2;
        $tonnesFormatted = rtrim(rtrim(number_format($tonnes, $tonnesDecimals), '0'), '.');

        return "{$kgFormatted} kg ({$tonnesFormatted} t)";
    }

    /**
     * Build unified filter dropdown options scoped appropriately by user role.
     *
     * @return array{serviceLevels: \Illuminate\Support\Collection, carriers: \Illuminate\Support\Collection, locations: \Illuminate\Support\Collection}
     */
    public static function registryFilterOptions(?User $user = null): array
    {
        $legBase = TransportLeg::query();
        $shipmentScope = self::query();

        if ($user && $user->isCustomer()) {
            $shipmentScope->where('customer_user_id', $user->id);
            $legBase->whereHas('shipment', fn (Builder $q) => $q->where('customer_user_id', $user->id));
        }

        $carriers = $legBase->whereNotNull('carrier_name')
            ->where('carrier_name', '!=', '')
            ->distinct()
            ->orderBy('carrier_name')
            ->pluck('carrier_name');

        if ($user && $user->isCustomer()) {
            $locIds = (clone $shipmentScope)->pluck('origin_location_id')
                ->merge((clone $shipmentScope)->pluck('destination_location_id'))
                ->filter()
                ->unique();
            $locations = Location::whereIn('id', $locIds)->orderBy('city')->orderBy('name')->get(['id', 'name', 'city', 'country_code']);
        } else {
            $locations = Location::orderBy('city')->orderBy('name')->get(['id', 'name', 'city', 'country_code']);
        }

        $serviceLevels = ServiceLevel::where('is_active', true)->get();

        return compact('serviceLevels', 'carriers', 'locations');
    }
}

