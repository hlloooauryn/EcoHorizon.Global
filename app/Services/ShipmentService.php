<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Notification;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public const HANDLING_TAG_OPTIONS = [
        'FRAGILE',
        'KEEP_DRY',
        'THIS_WAY_UP',
        'TEMPERATURE_CONTROLLED',
        'DO_NOT_STACK',
    ];

    /**
     * Normalize numeric string inputs accepting plain numbers, dots, or commas without spaces.
     */
    public static function normalizeDecimalInput(mixed $value): mixed
    {
        if (is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        if (!is_string($value)) {
            return $value;
        }

        $clean = preg_replace('/\s+/', '', $value) ?? '';
        if ($clean === '') {
            return null;
        }

        $dotCount = substr_count($clean, '.');
        $commaCount = substr_count($clean, ',');

        if ($dotCount > 0 && $commaCount > 0) {
            $lastDot = strrpos($clean, '.');
            $lastComma = strrpos($clean, ',');
            if ($lastComma > $lastDot) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($commaCount === 1) {
            $clean = str_replace(',', '.', $clean);
        } elseif ($commaCount > 1) {
            $clean = str_replace(',', '', $clean);
        } elseif ($dotCount > 1) {
            $clean = str_replace('.', '', $clean);
        }

        return $clean;
    }

    /**
     * Normalize HS code string by trimming whitespace while preserving standard dot/hyphen notation.
     */
    public static function normalizeHsCode(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = strtoupper(preg_replace('/\s+/', '', trim((string) $value)) ?? '');

        return $clean === '' ? null : $clean;
    }

    /**
     * Normalize HS code for punctuation-insensitive matching during search.
     */
    public static function normalizeHsCodeForSearch(string $value): string
    {
        return strtoupper(preg_replace('/[\s.\-]+/', '', $value) ?? '');
    }

    /**
     * Normalize request weights, volume, and sub-item rows before running Laravel validation.
     */
    public static function normalizeShipmentRequestInputs(Request $request): void
    {
        $merged = [];

        foreach (['cargo_weight_kg', 'cargo_weight_tonnes', 'cargo_volume_cbm'] as $field) {
            if ($request->has($field)) {
                $merged[$field] = self::normalizeDecimalInput($request->input($field));
            }
        }

        if ($request->has('items') && is_array($request->input('items'))) {
            $cleanedItems = [];
            foreach ($request->input('items') as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $desc = trim((string) ($row['item_description'] ?? ''));
                $qtyRaw = self::normalizeDecimalInput($row['quantity'] ?? null);
                $weightRaw = self::normalizeDecimalInput($row['weight_kg'] ?? null);
                $volumeRaw = self::normalizeDecimalInput($row['volume_cbm'] ?? null);
                $hsRaw = self::normalizeHsCode($row['hs_code'] ?? null);

                $isDefaultBlankRow = $desc === ''
                    && $weightRaw === null
                    && $volumeRaw === null
                    && $hsRaw === null
                    && ($qtyRaw === null || (string) $qtyRaw === '1');

                if ($isDefaultBlankRow) {
                    continue;
                }

                $cleanedItems[] = [
                    'item_description' => $desc,
                    'quantity' => $qtyRaw,
                    'weight_kg' => $weightRaw,
                    'volume_cbm' => $volumeRaw,
                    'package_type' => trim((string) ($row['package_type'] ?? 'Box')) ?: 'Box',
                    'hs_code' => $hsRaw,
                ];
            }

            $merged['items'] = $cleanedItems;
        }

        if (!empty($merged)) {
            $request->merge($merged);
        }
    }

    /**
     * Convert validated kg input (or legacy tonnes input) into 4-decimal metric tonnes.
     */
    public static function resolveCargoWeightTonnes(array $validated): float
    {
        if (isset($validated['cargo_weight_kg']) && $validated['cargo_weight_kg'] !== null && $validated['cargo_weight_kg'] !== '') {
            return round((float) $validated['cargo_weight_kg'] / 1000, 4);
        }

        return round((float) ($validated['cargo_weight_tonnes'] ?? 0), 4);
    }

    /**
     * Extract handling precaution tags and clean free-text notes from special_instructions.
     *
     * @return array{tags: array<int, string>, notes: string}
     */
    public static function parseHandlingInstructions(?string $raw): array
    {
        $rawText = (string) ($raw ?? '');
        $tags = [];

        if (preg_match('/\[HANDLING:\s*(.*?)\]/i', $rawText, $matches)) {
            $parts = preg_split('/[,;|]+/', $matches[1]) ?: [];
            foreach ($parts as $part) {
                $normalized = strtoupper(str_replace(' ', '_', trim($part)));
                if (in_array($normalized, self::HANDLING_TAG_OPTIONS, true)) {
                    $tags[] = $normalized;
                }
            }
        }

        $cleanNotes = trim((string) preg_replace('/\[HANDLING:.*?\]/i', '', $rawText));

        return [
            'tags' => array_values(array_unique($tags)),
            'notes' => $cleanNotes,
        ];
    }

    /**
     * Format handling precaution checkboxes and free-text notes into stored special_instructions.
     */
    public static function formatHandlingInstructions(array $tags, ?string $notes): ?string
    {
        $cleanTags = [];
        foreach ($tags as $tag) {
            $normalized = strtoupper(str_replace(' ', '_', trim((string) $tag)));
            if ($normalized !== '') {
                $cleanTags[] = $normalized;
            }
        }
        $cleanTags = array_values(array_unique($cleanTags));

        $cleanNotes = trim((string) ($notes ?? ''));
        $prefix = !empty($cleanTags) ? '[HANDLING: ' . implode(', ', $cleanTags) . ']' : '';
        $combined = trim($prefix . ' ' . $cleanNotes);

        return $combined !== '' ? $combined : null;
    }

    /**
     * Persist or replace shipment sub-item manifest rows, creating a single fallback row if empty.
     */
    public static function syncShipmentItems(
        Shipment $shipment,
        array $items,
        bool $replaceExisting = true,
        bool $createFallbackIfEmpty = true
    ): void {
        if ($replaceExisting) {
            $shipment->items()->delete();
        }

        $createdCount = 0;
        foreach ($items as $item) {
            $desc = trim((string) ($item['item_description'] ?? ''));
            if ($desc === '') {
                continue;
            }

            $shipment->items()->create([
                'item_description' => $desc,
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'weight_kg' => isset($item['weight_kg']) && $item['weight_kg'] !== '' ? (float) $item['weight_kg'] : 100.0,
                'volume_cbm' => isset($item['volume_cbm']) && $item['volume_cbm'] !== '' ? (float) $item['volume_cbm'] : null,
                'package_type' => !empty($item['package_type']) ? (string) $item['package_type'] : ($shipment->package_type ?: 'Box'),
                'hs_code' => self::normalizeHsCode($item['hs_code'] ?? null),
            ]);
            $createdCount++;
        }

        if ($createdCount === 0 && $createFallbackIfEmpty) {
            $shipment->items()->create([
                'item_description' => $shipment->cargo_description ?: 'General Freight Consignment',
                'quantity' => max(1, (int) ($shipment->package_count ?: 1)),
                'weight_kg' => round(((float) ($shipment->cargo_weight_tonnes ?: 1.0)) * 1000, 2),
                'volume_cbm' => $shipment->cargo_volume_cbm,
                'package_type' => $shipment->package_type ?: 'Box',
            ]);
        }
    }
    /**
     * Unified multimodal shipment creation across Web and REST API flows.
     * Handles weight normalization, manifest sub-items, leg routing, initial event, notification, and audit log.
     */
    public function createBookedShipment(array $validated, ?User $actor = null, bool $useMultimodalRouting = true): Shipment
    {
        return DB::transaction(function () use ($validated, $actor, $useMultimodalRouting) {
            $trackingNumber = TrackingNumberGenerator::generate();

            $specialInstructions = self::formatHandlingInstructions(
                $validated['handling_tags'] ?? [],
                $validated['special_instructions'] ?? null
            );
            $cargoWeightTonnes = self::resolveCargoWeightTonnes($validated);

            $customerAccount = !empty($validated['customer_user_id']) ? User::find($validated['customer_user_id']) : null;
            $senderBusinessName = trim((string) ($validated['sender_business_name'] ?? ''));
            $senderContactName = trim((string) ($validated['sender_contact_name'] ?? ''));
            $senderEmail = $validated['sender_email'] ?? null;

            if ($senderBusinessName === '') {
                $senderBusinessName = $customerAccount
                    ? ($customerAccount->company_name ?: $customerAccount->name)
                    : __('Guest Consignment');
            }
            if ($senderContactName === '') {
                $senderContactName = $customerAccount ? $customerAccount->name : __('Guest Shipper');
            }
            if (empty($senderEmail) && $customerAccount) {
                $senderEmail = $customerAccount->email;
            }

            $originLoc = Location::find($validated['origin_location_id']);
            $destLoc = Location::find($validated['destination_location_id']);

            $resolvedDestinationType = $validated['destination_type'] ?? null;
            if (empty($resolvedDestinationType)) {
                $serviceLevelModel = ServiceLevel::find($validated['service_level_id']);
                if ($serviceLevelModel && in_array($serviceLevelModel->code, ['DOOR_TO_PORT', 'PORT_TO_PORT'], true)) {
                    $resolvedDestinationType = $destLoc?->type === 'airport' ? 'airport_terminal' : 'seaport_terminal';
                } else {
                    $resolvedDestinationType = 'business_warehouse';
                }
            }

            $shipment = Shipment::create([
                'tracking_number' => $trackingNumber,
                'customer_user_id' => $validated['customer_user_id'] ?? null,
                'assigned_operator_id' => $validated['assigned_operator_id'] ?? $actor?->id,
                'service_level_id' => $validated['service_level_id'],
                'destination_type' => $resolvedDestinationType,
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'sender_business_name' => $senderBusinessName,
                'sender_contact_name' => $senderContactName,
                'sender_phone' => $validated['sender_phone'],
                'sender_email' => $senderEmail,
                'sender_address' => $validated['sender_address'],
                'receiver_business_name' => $validated['receiver_business_name'],
                'receiver_contact_name' => $validated['receiver_contact_name'],
                'receiver_phone' => $validated['receiver_phone'],
                'receiver_email' => $validated['receiver_email'] ?? null,
                'receiver_address' => $validated['receiver_address'],
                'cargo_description' => $validated['cargo_description'],
                'cargo_weight_tonnes' => $cargoWeightTonnes,
                'cargo_volume_cbm' => $validated['cargo_volume_cbm'] ?? null,
                'package_count' => $validated['package_count'],
                'package_type' => $validated['package_type'],
                'special_instructions' => $specialInstructions,
                'current_status' => 'BOOKED',
                'eta' => $validated['eta'] ?? null,
                'original_eta' => $validated['eta'] ?? null,
            ]);

            self::syncShipmentItems($shipment, $validated['items'] ?? [], false, true);

            $shippingTier = (string) ($validated['shipping_tier'] ?? $validated['initial_leg_mode'] ?? 'sea');
            $fallbackMode = match ($shippingTier) {
                'air', 'express_air' => 'air',
                'balanced', 'land' => 'land',
                default => 'sea',
            };
            $initialLegMode = $validated['initial_leg_mode'] ?? $fallbackMode;

            $createdLegs = [];
            if ($useMultimodalRouting) {
                $createdLegs = MultimodalRoutingService::createOptimizedLegs($shipment, $shippingTier);
            }

            $firstLeg = $createdLegs[0] ?? null;
            if (!$firstLeg) {
                $distanceKm = (float) ($validated['initial_distance_km'] ?? 0);
                if ($distanceKm <= 0 && $originLoc && $destLoc) {
                    $distanceKm = DistanceCalculationService::calculate(
                        $originLoc->latitude,
                        $originLoc->longitude,
                        $destLoc->latitude,
                        $destLoc->longitude,
                        $initialLegMode
                    );
                }

                $firstLeg = TransportLeg::create([
                    'shipment_id' => $shipment->id,
                    'sequence_number' => 1,
                    'transport_mode' => $initialLegMode,
                    'origin_location_id' => $validated['origin_location_id'],
                    'destination_location_id' => $validated['destination_location_id'],
                    'carrier_name' => !empty($validated['initial_carrier_name'])
                        ? $validated['initial_carrier_name']
                        : MultimodalRoutingService::resolveActiveCarrier($initialLegMode),
                    'transport_reference' => $validated['initial_transport_reference'] ?? null,
                    'distance_km' => $distanceKm,
                    'distance_source' => 'calculated_haversine',
                    'emission_factor_id' => $validated['initial_emission_factor_id'] ?? null,
                    'status' => 'PENDING',
                ]);

                CarbonEmissionCalculatorService::recalculateShipmentEmissions($shipment);
                $createdLegs = [$firstLeg];
            }

            $shipment->loadMissing('serviceLevel');

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'transport_leg_id' => $firstLeg->id,
                'event_type' => 'BOOKED',
                'status_after_event' => 'BOOKED',
                'event_time' => now(),
                'location_name' => $originLoc?->name ?? __('Origin Facility'),
                'latitude' => $originLoc?->latitude,
                'longitude' => $originLoc?->longitude,
                'description' => "Shipment booking confirmed with {$shipment->serviceLevel?->name}. Carrier {$firstLeg->carrier_name} assigned on initial leg.",
                'recorded_by_user_id' => $actor?->id,
            ]);

            if ($shipment->customer_user_id) {
                Notification::create([
                    'user_id' => $shipment->customer_user_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'SHIPMENT_BOOKED',
                    'title' => __('Shipment Booked: :number', ['number' => $shipment->tracking_number]),
                    'message' => __('Your shipment from :origin to :destination has been booked. Use tracking number :number to monitor progress or print your digital receipt.', [
                        'origin' => $originLoc?->city ?? $originLoc?->name ?? 'Origin',
                        'destination' => $destLoc?->city ?? $destLoc?->name ?? 'Destination',
                        'number' => $shipment->tracking_number,
                    ]),
                    'is_read' => false,
                ]);
            }

            AuditLog::log(
                'CREATE',
                $shipment,
                "Created shipment {$shipment->tracking_number} ({$shipment->serviceLevel?->name}) with " . count($createdLegs) . " multimodal legs ({$shippingTier}).",
                null,
                $shipment->toArray()
            );

            return $shipment->fresh(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'items']);
        });
    }

    /**
     * Update an existing shipment safely with lifecycle guard, weight conversion, CO2e recalc, and AuditLog diff.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            if ($shipment->isDelivered() || $shipment->isCancelled()) {
                throw ValidationException::withMessages([
                    'status' => __('Delivered or cancelled shipments cannot be modified.'),
                ]);
            }

            $old = $shipment->toArray();
            $requestedStatus = $data['current_status'] ?? null;
            $itemsData = $data['items'] ?? null;
            $syncItems = $data['sync_items'] ?? ($itemsData !== null);
            unset($data['current_status'], $data['items'], $data['sync_items']);

            if (array_key_exists('cargo_weight_kg', $data) || array_key_exists('cargo_weight_tonnes', $data)) {
                $data['cargo_weight_tonnes'] = self::resolveCargoWeightTonnes($data);
                unset($data['cargo_weight_kg']);
            }

            if (!empty($data)) {
                $shipment->update($data);
            }

            if ($syncItems) {
                self::syncShipmentItems($shipment, is_array($itemsData) ? $itemsData : [], true, true);
            }

            CarbonEmissionCalculatorService::recalculateShipmentEmissions($shipment);

            if (!empty($requestedStatus) && $requestedStatus !== $shipment->current_status) {
                ShipmentLifecycleService::transition($shipment, (string) $requestedStatus, [
                    'location_name' => $shipment->originLocation?->name ?? __('Operations Hub'),
                    'description' => "Status updated via consignment modification by " . ($actor?->name ?? 'System') . '.',
                ]);
            }

            $fresh = $shipment->fresh(['originLocation', 'destinationLocation', 'serviceLevel', 'items']);

            AuditLog::log(
                'UPDATE',
                $shipment,
                "Updated shipment details for {$shipment->tracking_number}.",
                $old,
                $fresh?->toArray() ?? $shipment->toArray()
            );

            return $fresh ?? $shipment;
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
