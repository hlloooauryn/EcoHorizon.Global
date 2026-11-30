<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DeliveryException;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    protected const ALLOWED_STATUS_TRANSITIONS = [
        DeliveryException::STATUS_OPEN => [DeliveryException::STATUS_INVESTIGATING],
        DeliveryException::STATUS_INVESTIGATING => [DeliveryException::STATUS_RESOLVED],
        DeliveryException::STATUS_RESOLVED => [],
    ];

    /**
     * Log a new operational delivery exception consistently across Web and API flows.
     */
    public function raiseException(Shipment $shipment, array $data, ?User $actor = null): DeliveryException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $impactHours = (int) ($data['impact_on_eta_hours'] ?? 0);
            $rawSeverity = $data['severity'] ?? null;
            $severity = !empty($rawSeverity)
                ? strtolower((string) $rawSeverity)
                : DeliveryException::calculateSeverityFromHours($impactHours);

            $rawCategory = $data['category'] ?? $data['exception_type'] ?? DeliveryException::TYPE_WEATHER_DELAY;
            $normalizedCategory = DeliveryException::normalizeCategory((string) $rawCategory);

            $status = strtoupper((string) ($data['status'] ?? DeliveryException::STATUS_OPEN));
            if (!in_array($status, [DeliveryException::STATUS_OPEN, DeliveryException::STATUS_INVESTIGATING, DeliveryException::STATUS_RESOLVED], true)) {
                $status = DeliveryException::STATUS_OPEN;
            }

            $isCustomerVisible = (bool) ($data['is_customer_visible'] ?? true);

            $exception = $shipment->deliveryExceptions()->create([
                'transport_leg_id' => $data['transport_leg_id'] ?? null,
                'category' => $normalizedCategory,
                'status' => $status,
                'detected_at' => $data['detected_at'] ?? now(),
                'severity' => $severity,
                'description' => $data['description'] ?? __('Operational transport disruption recorded.'),
                'action_taken' => $data['action_taken'] ?? null,
                'assigned_operator_id' => $data['assigned_operator_id'] ?? $actor?->id,
                'is_resolved' => $status === DeliveryException::STATUS_RESOLVED,
                'impact_on_eta_hours' => $impactHours,
                'is_customer_visible' => $isCustomerVisible,
            ]);

            // Update ETA and determine shipment status atomically
            if ($impactHours > 0) {
                (new EtaService())->applyExceptionDelay($shipment, $impactHours);
                $shipment->refresh();
            }

            $oldStatus = $shipment->current_status;
            $newStatus = ($normalizedCategory === DeliveryException::TYPE_PORT_CONGESTION || $rawCategory === 'transport_delay' || $impactHours > 0)
                ? 'DELAYED'
                : 'DELIVERY_EXCEPTION';

            if (!in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
                $shipment->current_status = $newStatus;
                $shipment->save();
            } else {
                $newStatus = $shipment->current_status;
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'transport_leg_id' => $exception->transport_leg_id,
                'event_type' => 'EXCEPTION_LOGGED',
                'status_after_event' => $newStatus,
                'event_time' => now(),
                'location_name' => $shipment->originLocation?->name ?? __('Operations Hub'),
                'description' => '[' . strtoupper($severity) . '] ' . __($exception->humanCategoryLabel()) . ': ' . $exception->description,
                'recorded_by_user_id' => $actor?->id,
                'is_customer_visible' => $isCustomerVisible,
            ]);

            if ($shipment->customer_user_id && $isCustomerVisible) {
                Notification::create([
                    'user_id' => $shipment->customer_user_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'EXCEPTION_RAISED',
                    'title' => __('Exception Alert: :number', ['number' => $shipment->tracking_number]),
                    'message' => __($exception->humanCategoryLabel()) . ': ' . $exception->description,
                ]);
            }

            if ($actor) {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'action' => 'EXCEPTION_LOGGED',
                    'auditable_type' => Shipment::class,
                    'auditable_id' => $shipment->id,
                    'old_values' => ['status' => $oldStatus],
                    'new_values' => ['status' => $newStatus, 'exception_id' => $exception->id, 'category' => $normalizedCategory],
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'description' => "Logged {$severity} exception ({$normalizedCategory}) on shipment {$shipment->tracking_number}.",
                    'created_at' => now(),
                ]);
            }

            return $exception;
        });
    }

    /**
     * Resolve an existing exception and optionally resume shipment operational status.
     */
    /**
     * Resolve an exception (requires INVESTIGATING status first) and resume shipment state.
     */
    public function resolveException(
        DeliveryException $exception,
        ?string $notes = null,
        ?User $actor = null,
        ?string $resumeStatus = null
    ): DeliveryException {
        $currentStatus = strtoupper((string) ($exception->status ?: DeliveryException::STATUS_OPEN));
        if ($exception->is_resolved || $currentStatus === DeliveryException::STATUS_RESOLVED) {
            throw ValidationException::withMessages([
                'status' => __('This delivery exception is already resolved.'),
            ]);
        }

        if ($currentStatus !== DeliveryException::STATUS_INVESTIGATING) {
            throw ValidationException::withMessages([
                'status' => __('Exception must pass through INVESTIGATING before it can be resolved.'),
            ]);
        }

        return DB::transaction(function () use ($exception, $notes, $actor, $resumeStatus) {
            $resolvedNotes = $notes ?? $exception->resolution_notes ?? __('Issue resolved by operations team.');

            $exception->update([
                'is_resolved' => true,
                'status' => DeliveryException::STATUS_RESOLVED,
                'resolved_at' => now(),
                'resolution_notes' => $resolvedNotes,
            ]);

            $shipment = $exception->shipment;
            if ($shipment) {
                $oldStatus = $shipment->current_status;
                $targetStatus = $resumeStatus ?: (($shipment->current_status === 'DELAYED' || $shipment->current_status === 'DELIVERY_EXCEPTION') ? 'IN_TRANSIT' : null);

                if ($targetStatus && $shipment->activeExceptions()->count() === 0 && !in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
                    $shipment->update(['current_status' => $targetStatus]);

                    TrackingEvent::create([
                        'shipment_id' => $shipment->id,
                        'transport_leg_id' => $exception->transport_leg_id,
                        'event_type' => 'EXCEPTION_RESOLVED',
                        'status_after_event' => $targetStatus,
                        'event_time' => now(),
                        'location_name' => __('Operations Hub'),
                        'description' => __('Exception resolved: :notes. Operations resumed.', ['notes' => $resolvedNotes]),
                        'recorded_by_user_id' => $actor?->id,
                        'is_customer_visible' => true,
                    ]);
                }

                if ($shipment->customer_user_id && $exception->is_customer_visible) {
                    Notification::create([
                        'user_id' => $shipment->customer_user_id,
                        'shipment_id' => $shipment->id,
                        'type' => 'EXCEPTION_RESOLVED',
                        'title' => __('Exception Resolved: :number', ['number' => $shipment->tracking_number]),
                        'message' => __('Disruption resolved: :notes', ['notes' => $resolvedNotes]),
                    ]);
                }

                if ($actor) {
                    AuditLog::create([
                        'user_id' => $actor->id,
                        'action' => 'EXCEPTION_RESOLVED',
                        'auditable_type' => Shipment::class,
                        'auditable_id' => $shipment->id,
                        'old_values' => ['status' => $oldStatus],
                        'new_values' => ['status' => $shipment->current_status, 'exception_id' => $exception->id, 'resolved_notes' => $resolvedNotes],
                        'ip_address' => request()?->ip(),
                        'user_agent' => request()?->userAgent(),
                        'description' => "Resolved exception #{$exception->id} on shipment {$shipment->tracking_number}. Notes: {$resolvedNotes}",
                        'created_at' => now(),
                    ]);
                }
            }

            return $exception->fresh();
        });
    }

    /**
     * Update exception status sequentially (OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(DeliveryException $exception, string $status, ?User $actor = null, ?string $notes = null): DeliveryException
    {
        $target = strtoupper(trim($status));
        $current = strtoupper((string) ($exception->status ?: DeliveryException::STATUS_OPEN));

        if ($exception->is_resolved && $current !== DeliveryException::STATUS_RESOLVED) {
            $current = DeliveryException::STATUS_RESOLVED;
        }

        if ($target === $current) {
            return $exception;
        }

        $allowed = self::ALLOWED_STATUS_TRANSITIONS[$current] ?? [];
        if (!in_array($target, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => __('Invalid exception status transition from :from to :to. Sequential flow OPEN -> INVESTIGATING -> RESOLVED is required.', [
                    'from' => $current,
                    'to' => $target,
                ]),
            ]);
        }

        if ($target === DeliveryException::STATUS_RESOLVED) {
            return $this->resolveException($exception, $notes, $actor);
        }

        $exception->update([
            'status' => $target,
            'is_resolved' => false,
        ]);

        if ($actor) {
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'UPDATE_EXCEPTION_STATUS',
                'auditable_type' => DeliveryException::class,
                'auditable_id' => $exception->id,
                'old_values' => ['status' => $current],
                'new_values' => ['status' => $target],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'description' => "Updated exception #{$exception->id} status from {$current} to {$target}",
                'created_at' => now(),
            ]);
        }

        return $exception->fresh();
    }
}
