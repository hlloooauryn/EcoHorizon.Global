<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\TransportLeg;
use App\Services\ShipmentLifecycleService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TrackingEventController extends Controller
{
    public function store(Request $request, Shipment $shipment)
    {
        Gate::authorize('recordEvent', $shipment);

        $request->merge([
            'latitude' => ShipmentService::normalizeDecimalInput($request->input('latitude')),
            'longitude' => ShipmentService::normalizeDecimalInput($request->input('longitude')),
        ]);

        $validated = $request->validate([
            'event_type' => ['required', 'string'],
            'new_status' => ['required', 'string'],
            'transport_leg_id' => [
                'nullable',
                Rule::exists('transport_legs', 'id')->where(fn ($q) => $q->where('shipment_id', $shipment->id)),
            ],
            'event_time' => ['required', 'date'],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string'],
            'is_customer_visible' => ['nullable', 'boolean'],
            'proof_notes' => ['nullable', 'string'],
            'receiver_name' => ['nullable', 'string', 'max:255'],
        ]);

        $coords = TrackingService::resolveEventCoordinates(
            $shipment,
            $validated['latitude'] ?? null,
            $validated['longitude'] ?? null,
            $validated['transport_leg_id'] ?? null,
            $validated['event_type'],
            $validated['new_status']
        );

        $eventData = [
            'transport_leg_id' => $validated['transport_leg_id'] ?? null,
            'event_type' => $validated['event_type'],
            'event_time' => $validated['event_time'],
            'location_name' => $validated['location_name'],
            'latitude' => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'description' => $validated['description'],
            'is_customer_visible' => $request->boolean('is_customer_visible', true),
            'proof_notes' => $validated['proof_notes'] ?? null,
            'receiver_name' => $validated['receiver_name'] ?? null,
        ];

        try {
            ShipmentLifecycleService::transition(
                $shipment,
                $validated['new_status'],
                $eventData
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errorMessage = implode(' ', array_map(fn($err) => implode(', ', (array) $err), $e->errors()));
            return back()->with('error', $errorMessage)->withInput();
        }

        // Synchronize TransportLeg status automatically if transport_leg_id is provided
        if (!empty($validated['transport_leg_id'])) {
            $leg = TransportLeg::where('shipment_id', $shipment->id)->find($validated['transport_leg_id']);
            if ($leg) {
                $completeEvents = ['ARRIVED_HUB', 'HUB_ARRIVAL', 'ARRIVED_TERMINAL', 'CUSTOMS_CLEARED', 'HANDOVER'];
                if (in_array($validated['event_type'], $completeEvents, true) || in_array($validated['new_status'], ['ARRIVED_AT_TRANSIT_HUB', 'ARRIVED_AT_DESTINATION_TERMINAL'], true)) {
                    $leg->status = 'COMPLETED';
                    $leg->actual_arrival = $leg->actual_arrival ?? now();
                    $leg->save();
                } elseif (in_array($validated['event_type'], ['DEPARTURE', 'PICKUP', 'OUT_FOR_DELIVERY'], true) || in_array($validated['new_status'], ['PICKED_UP', 'IN_TRANSIT', 'OUT_FOR_DELIVERY'], true)) {
                    if ($leg->status === 'PENDING') {
                        $leg->status = 'IN_TRANSIT';
                        $leg->actual_departure = $leg->actual_departure ?? now();
                        $leg->save();
                    }
                }
            }
        }

        return back()->with('success', __('Tracking event recorded. Status updated to :status.', ['status' => $validated['new_status']]));
    }
}

