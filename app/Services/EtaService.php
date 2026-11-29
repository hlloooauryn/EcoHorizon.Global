<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;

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
            return (int) ceil($expectedArrival->diffInHours($shipment->eta, true));
        }

        if (now()->gt($shipment->eta) && !in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
            return (int) ceil($shipment->eta->diffInHours(now(), true));
        }

        return 0;
    }

    /**
     * Check if shipment is considered delayed according to configured delay grace period.
     */
    public function isDelayed(Shipment $shipment): bool
    {
        if ($shipment->current_status === 'DELAYED') {
            return true;
        }

        if (!$shipment->eta || in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
            return false;
        }

        $graceHours = (int) (SystemSetting::delayThresholds()['delay_grace_hours'] ?? 0);

        return $this->calculateDelayHours($shipment) > $graceHours;
    }

    /**
     * Classify delay severity based on configured delay duration thresholds.
     */
    public function classifySeverity(int $delayHours): string
    {
        $thresholds = SystemSetting::delayThresholds();

        return match (true) {
            $delayHours <= $thresholds['delay_low_max_hours'] => 'LOW',
            $delayHours <= $thresholds['delay_medium_max_hours'] => 'MEDIUM',
            $delayHours <= $thresholds['delay_high_max_hours'] => 'HIGH',
            default => 'CRITICAL',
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
