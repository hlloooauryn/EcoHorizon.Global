<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    /**
     * Resolve exact tracking hit or multiple cross-item / HS code matches cleanly.
     *
     * @return array{exact: ?Shipment, matches: \Illuminate\Support\Collection<int, Shipment>}
     */
    public static function resolveSearchMatches(Builder $baseQuery, string $rawTerm, int $limit = 15): array
    {
        $term = trim($rawTerm);
        if ($term === '') {
            return ['exact' => null, 'matches' => collect()];
        }

        $cleanUpper = strtoupper($term);
        $matches = (clone $baseQuery)
            ->searchByReferenceOrManifest($term, false)
            ->latest('updated_at')
            ->take($limit)
            ->get();

        $exactTrackingMatch = $matches->first(
            fn (Shipment $s) => strtoupper($s->tracking_number) === $cleanUpper
        );

        if ($exactTrackingMatch) {
            return ['exact' => $exactTrackingMatch, 'matches' => collect([$exactTrackingMatch])];
        }

        if ($matches->count() === 1) {
            return ['exact' => $matches->first(), 'matches' => $matches];
        }

        return ['exact' => null, 'matches' => $matches];
    }
    /**
     * Add a historical tracking milestone event.
     */
    public function addTrackingEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $statusAfter = $data['status'] ?? $data['status_after_event'] ?? $shipment->current_status;
            $eventType = $data['event_type'] ?? 'WAYPOINT_CHECKPOINT';
            $eventTime = !empty($data['event_time']) ? Carbon::parse($data['event_time']) : now();

            $latestEvent = $shipment->trackingEvents()->reorder('event_time', 'desc')->orderBy('id', 'desc')->first();
            if ($latestEvent && $latestEvent->event_time && $eventTime->lt($latestEvent->event_time)) {
                throw ValidationException::withMessages([
                    'event_time' => __('Tracking event timestamp (:given) cannot be earlier than the latest recorded event (:latest UTC).', [
                        'given' => $eventTime->copy()->setTimezone('UTC')->format('Y-m-d H:i'),
                        'latest' => $latestEvent->event_time->copy()->setTimezone('UTC')->format('Y-m-d H:i'),
                    ]),
                ]);
            }

            $isCustomerVisible = (bool) ($data['is_customer_visible'] ?? true);
            $resolvedCoords = self::resolveEventCoordinates(
                $shipment,
                $data['latitude'] ?? null,
                $data['longitude'] ?? null,
                $data['transport_leg_id'] ?? null,
                $eventType,
                $statusAfter
            );

            // Transition shipment status safely first when status changes
            if (!empty($statusAfter) && $statusAfter !== $shipment->current_status) {
                ShipmentLifecycleService::transition($shipment, $statusAfter, [
                    'skip_tracking_event' => true,
                    'skip_notification' => true,
                    'event_type' => $eventType,
                    'event_time' => $eventTime,
                    'location_name' => $data['location_name'] ?? 'Transit Facility',
                    'description' => $data['description'] ?? 'Status updated via tracking event.',
                    'is_customer_visible' => $isCustomerVisible,
                    'proof_notes' => $data['proof_notes'] ?? null,
                    'receiver_name' => $data['receiver_name'] ?? null,
                ]);
            }

            $event = $shipment->trackingEvents()->create([
                'event_time' => $eventTime,
                'event_type' => $eventType,
                'status_after_event' => $statusAfter,
                'location_name' => $data['location_name'] ?? 'Transit Facility',
                'latitude' => $resolvedCoords['latitude'],
                'longitude' => $resolvedCoords['longitude'],
                'description' => $data['description'] ?? 'Operational milestone verified.',
                'transport_leg_id' => $data['transport_leg_id'] ?? null,
                'recorded_by_user_id' => $actor?->id,
                'is_customer_visible' => $isCustomerVisible,
            ]);

            // Create In-App Notification for customer if event is customer-visible
            if ($shipment->customer_user_id && $isCustomerVisible) {
                Notification::create([
                    'user_id' => $shipment->customer_user_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'STATUS_UPDATE',
                    'title' => __('Milestone: :number', ['number' => $shipment->tracking_number]),
                    'message' => __('New tracking event at :location: :description', [
                        'location' => $event->location_name,
                        'description' => $event->description,
                    ]),
                ]);
            }

            if ($actor) {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'action' => 'ADD_TRACKING_EVENT',
                    'auditable_type' => Shipment::class,
                    'auditable_id' => $shipment->id,
                    'description' => "Logged milestone for {$shipment->tracking_number}: {$event->description}",
                    'created_at' => now(),
                ]);
            }

            return $event;
        });
    }

    /**
     * Resolve event coordinates from explicit inputs or linked leg/shipment hubs.
     *
     * @return array{latitude: ?float, longitude: ?float}
     */
    public static function resolveEventCoordinates(
        Shipment $shipment,
        mixed $lat,
        mixed $lon,
        mixed $transportLegId = null,
        ?string $eventType = null,
        ?string $statusAfter = null
    ): array {
        if ($lat !== null && $lat !== '' && $lon !== null && $lon !== '') {
            return ['latitude' => (float) $lat, 'longitude' => (float) $lon];
        }

        $leg = $transportLegId
            ? $shipment->transportLegs()->with(['originLocation', 'destinationLocation'])->find($transportLegId)
            : null;

        $useDest = in_array(strtoupper((string) $eventType), ['ARRIVED_HUB', 'HUB_ARRIVAL', 'ARRIVED_TERMINAL', 'CUSTOMS_CLEARED', 'DELIVERED', 'DELIVERY_CONFIRMATION', 'HANDOVER'], true)
            || in_array(strtoupper((string) $statusAfter), ['ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL', 'AWAITING_CUSTOMER_PICKUP', 'DELIVERED'], true);

        $loc = $leg
            ? ($useDest ? $leg->destinationLocation : $leg->originLocation)
            : ($useDest ? $shipment->destinationLocation : $shipment->originLocation);

        if ($loc && $loc->latitude !== null && $loc->longitude !== null) {
            return ['latitude' => (float) $loc->latitude, 'longitude' => (float) $loc->longitude];
        }

        return ['latitude' => null, 'longitude' => null];
    }

    /**
     * Retrieve chronological milestone timeline for a shipment.
     */
    public function getChronologicalTimeline(Shipment $shipment, bool $customerVisibleOnly = false): Collection
    {
        $query = $shipment->trackingEvents();
        if ($customerVisibleOnly) {
            $query->where('is_customer_visible', true);
        }

        return $query->orderBy('event_time', 'asc')->orderBy('id', 'asc')->get();
    }

    /**
     * Get current valid location from latest tracking event.
     */
    public function getLatestValidLocation(Shipment $shipment): ?array
    {
        $latest = $shipment->trackingEvents()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('event_time', 'desc')
            ->first();

        if ($latest) {
            return [
                'location_name' => $latest->location_name,
                'latitude' => (float) $latest->latitude,
                'longitude' => (float) $latest->longitude,
                'updated_at' => $latest->event_time->toIso8601String(),
            ];
        }

        if ($shipment->originLocation && $shipment->originLocation->latitude !== null) {
            return [
                'location_name' => $shipment->originLocation->name,
                'latitude' => (float) $shipment->originLocation->latitude,
                'longitude' => (float) $shipment->originLocation->longitude,
                'updated_at' => $shipment->created_at->toIso8601String(),
            ];
        }

        return null;
    }
}
