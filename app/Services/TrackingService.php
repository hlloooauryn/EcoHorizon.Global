<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    /**
     * Add a historical tracking milestone event.
     */
    public function addTrackingEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $statusAfter = $data['status'] ?? $data['status_after_event'] ?? $shipment->current_status;
            $eventType = $data['event_type'] ?? 'WAYPOINT_CHECKPOINT';

            $event = $shipment->trackingEvents()->create([
                'event_time' => $data['event_time'] ?? now(),
                'event_type' => $eventType,
                'status_after_event' => $statusAfter,
                'location_name' => $data['location_name'] ?? 'Transit Facility',
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => $data['description'] ?? 'Operational milestone verified.',
                'transport_leg_id' => $data['transport_leg_id'] ?? null,
                'recorded_by_user_id' => $actor?->id,
                'is_customer_visible' => $data['is_customer_visible'] ?? true,
            ]);

            // Update shipment current status if provided and different
            if (!empty($statusAfter) && $statusAfter !== $shipment->current_status) {
                ShipmentLifecycleService::transitionStatus(
                    $shipment,
                    $statusAfter,
                    $actor ?? User::first(),
                    $data['description'] ?? 'Status updated via tracking event.'
                );
            }

            // Create In-App Notification for customer
            if ($shipment->customer_user_id) {
                Notification::create([
                    'user_id' => $shipment->customer_user_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'STATUS_UPDATE',
                    'title' => "Milestone: {$shipment->tracking_number}",
                    'message' => "New tracking event at {$event->location_name}: {$event->description}",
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
     * Retrieve chronological milestone timeline for a shipment.
     */
    public function getChronologicalTimeline(Shipment $shipment): Collection
    {
        return $shipment->trackingEvents()->orderBy('event_time', 'asc')->get();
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
