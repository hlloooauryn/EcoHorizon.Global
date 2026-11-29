<?php

namespace App\Services;

use App\Models\Shipment;

class EtaService
{
    /**
     * Compare estimated arrival with expected arrival and calculate delay hours.
     */
    public function calculateDelayHours(Shipment $shipment): int
    {
        if (!$shipment->eta) {
            return 0;
        }

        $expectedArrival = $shipment->original_eta ?? $shipment->eta;

        if ($shipment->eta->gt($expectedArrival)) {
            return (int) ceil($shipment->eta->diffInHours($expectedArrival));
        }

        if (now()->gt($shipment->eta) && !in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
            return (int) ceil(now()->diffInHours($shipment->eta));
        }

        return 0;
    }

    /**
     * Check if shipment is considered delayed according to business rules.
     */
    public function isDelayed(Shipment $shipment): bool
    {
        return $this->calculateDelayHours($shipment) > 0 || $shipment->current_status === 'DELAYED';
    }

    /**
     * Classify delay severity based on delay duration threshold:
     * 0-6 hours: LOW, >6-24 hours: MEDIUM, >24 hours: HIGH
     */
    public function classifySeverity(int $delayHours): string
    {
        return match (true) {
            $delayHours <= 6 => 'LOW',
            $delayHours <= 24 => 'MEDIUM',
            default => 'HIGH',
        };
    }

    /**
     * Recompute and adjust ETA when an exception impact is recorded.
     */
    public function applyExceptionDelay(Shipment $shipment, int $impactHours): void
    {
        if ($impactHours > 0) {
            $currentEta = $shipment->eta ?? now();
            $shipment->update([
                'eta' => $currentEta->copy()->addHours($impactHours),
                'current_status' => $shipment->current_status === 'DELIVERED' ? 'DELIVERED' : 'DELAYED',
            ]);
        }
    }
}
