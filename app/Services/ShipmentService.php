<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    /**
     * Create a new shipment with itemization, distance calculation, and audit logging.
     */
    public function createShipment(array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            if (empty($data['tracking_number'])) {
                $data['tracking_number'] = TrackingNumberGenerator::generate();
            }

            $itemsData = $data['items'] ?? [];
            unset($data['items']);

            $shipment = Shipment::create($data);

            // Populate shipment items if provided
            if (!empty($itemsData)) {
                foreach ($itemsData as $item) {
                    $shipment->items()->create([
                        'item_description' => $item['item_description'] ?? 'Cargo Package',
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? 100.0,
                        'volume_cbm' => $item['volume_cbm'] ?? null,
                        'package_type' => $item['package_type'] ?? 'Box',
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            } else {
                $shipment->items()->create([
                    'item_description' => $shipment->cargo_description ?: 'General Freight Consignment',
                    'quantity' => $shipment->package_count ?: 1,
                    'weight_kg' => ($shipment->cargo_weight_tonnes ?: 1.0) * 1000,
                    'volume_cbm' => $shipment->cargo_volume_cbm ?: 2.5,
                    'package_type' => $shipment->package_type ?: 'Pallets',
                ]);
            }

            // Create initial CREATED tracking event
            $shipment->trackingEvents()->create([
                'event_time' => now(),
                'event_type' => 'CREATED',
                'status_after_event' => 'CREATED',
                'location_name' => $shipment->originLocation?->name ?? 'Origin Facility',
                'latitude' => $shipment->originLocation?->latitude,
                'longitude' => $shipment->originLocation?->longitude,
                'description' => 'Consignment record generated in EcoHorizon Global registry.',
                'recorded_by_user_id' => $actor?->id,
                'is_customer_visible' => true,
            ]);

            // Audit log
            if ($actor) {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'action' => 'CREATE_SHIPMENT',
                    'auditable_type' => Shipment::class,
                    'auditable_id' => $shipment->id,
                    'description' => "Created shipment {$shipment->tracking_number}",
                    'created_at' => now(),
                ]);
            }

            return $shipment->fresh(['originLocation', 'destinationLocation', 'serviceLevel', 'items']);
        });
    }

    /**
     * Update an existing shipment.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $itemsData = $data['items'] ?? null;
            unset($data['items']);

            $shipment->update($data);

            if ($itemsData !== null) {
                $shipment->items()->delete();
                foreach ($itemsData as $item) {
                    $shipment->items()->create([
                        'item_description' => $item['item_description'] ?? 'Cargo Package',
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? 100.0,
                        'volume_cbm' => $item['volume_cbm'] ?? null,
                        'package_type' => $item['package_type'] ?? 'Box',
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }

            if ($actor) {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'action' => 'UPDATE_SHIPMENT',
                    'auditable_type' => Shipment::class,
                    'auditable_id' => $shipment->id,
                    'description' => "Updated shipment {$shipment->tracking_number}",
                    'created_at' => now(),
                ]);
            }

            return $shipment->fresh(['originLocation', 'destinationLocation', 'serviceLevel', 'items']);
        });
    }

    /**
     * Delete / Soft delete shipment.
     */
    public function deleteShipment(Shipment $shipment, ?User $actor = null): bool
    {
        if (in_array($shipment->current_status, ['IN_TRANSIT', 'OUT_FOR_DELIVERY'], true)) {
            throw ValidationException::withMessages([
                'status' => [__('Cannot delete a shipment that is currently in transit.')],
            ]);
        }

        if ($actor) {
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'DELETE_SHIPMENT',
                'auditable_type' => Shipment::class,
                'auditable_id' => $shipment->id,
                'description' => "Deleted shipment {$shipment->tracking_number}",
                'created_at' => now(),
            ]);
        }

        return $shipment->delete();
    }
}
