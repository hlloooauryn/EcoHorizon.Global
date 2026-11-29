<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\MapTelemetryService;
use App\Services\PortalHostService;
use Illuminate\Http\Request;

class PublicTrackingController extends Controller
{
    public function search(Request $request)
    {
        if (PortalHostService::isInternalPortalHost($request->getHost())) {
            $rawCode = strtoupper(trim((string) $request->input('tracking_number', '')));

            if (auth()->check()) {
                return redirect()->route('tracking.index', $rawCode !== '' ? ['tracking_number' => $rawCode] : []);
            }

            return redirect()->away(PortalHostService::publicLandingUrl($request) . '#track-bar');
        }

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

    public function show(Request $request, string $tracking_number)
    {
        $cleanTracking = strtoupper(trim($tracking_number));

        if (PortalHostService::isInternalPortalHost($request->getHost())) {
            if (auth()->check()) {
                return redirect()->route('tracking.index', ['tracking_number' => $cleanTracking]);
            }

            return redirect()->away(
                rtrim(PortalHostService::publicLandingUrl($request), '/') . '/track/' . urlencode($cleanTracking)
            );
        }

        $shipment = Shipment::where('tracking_number', $cleanTracking)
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
