<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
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
