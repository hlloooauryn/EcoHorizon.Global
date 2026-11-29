<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\MapTelemetryService;
use Illuminate\Http\Request;

class PublicTrackingController extends Controller
{
    public function search(Request $request)
    {
        $request->validate([
            'tracking_number' => ['required', 'string', 'max:50'],
        ]);

        $trackingNumber = strtoupper(trim((string) $request->input('tracking_number')));

        $shipment = Shipment::where('tracking_number', $trackingNumber)
            ->orWhereHas('items', function ($query) use ($trackingNumber) {
                $query->where('item_description', 'like', "%{$trackingNumber}%")
                      ->orWhere('hs_code', $trackingNumber);
            })
            ->first();

        if (!$shipment) {
            return back()
                ->with('error', __('No shipment found matching tracking reference \':code\'. Please verify your code and try again.', ['code' => $trackingNumber]))
                ->withInput();
        }

        return redirect()->route('track.show', $shipment->tracking_number);
    }

    public function show(string $tracking_number)
    {
        $shipment = Shipment::where('tracking_number', strtoupper(trim($tracking_number)))
            ->with([
                'originLocation',
                'destinationLocation',
                'serviceLevel',
                'transportLegs' => fn($query) => $query->orderBy('sequence_number', 'asc')->with(['originLocation', 'destinationLocation', 'emissionFactor']),
                'trackingEvents' => fn($query) => $query->where('is_customer_visible', true)->orderBy('event_time', 'desc'),
                'deliveryExceptions' => fn($query) => $query->where('is_customer_visible', true)->orderBy('created_at', 'desc'),
                'items',
            ])
            ->firstOrFail();

        $telemetry = MapTelemetryService::buildShipmentDetailTelemetry($shipment, true);
        $weatherData = $telemetry['weatherData'];
        $mapRoute = $telemetry['mapRoute'];
        $activeExceptions = $telemetry['activeExceptions'];
        $mapConfig = MapTelemetryService::frontendMapConfig();

        return view('tracking.show', compact('shipment', 'weatherData', 'mapRoute', 'activeExceptions', 'mapConfig'));
    }
}
