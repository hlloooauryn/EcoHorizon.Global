<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\MapTelemetryService;
use App\Services\PortalHostService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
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

        $rawTerm = trim((string) $request->input('tracking_number'));
        $trackingNumber = strtoupper($rawTerm);

        $baseQuery = Shipment::with([
            'originLocation:id,name,city,country',
            'destinationLocation:id,name,city,country',
            'serviceLevel:id,name,code',
            'items',
        ]);

        $resolved = TrackingService::resolveSearchMatches($baseQuery, $rawTerm, 10);

        if ($resolved['matches']->isEmpty()) {
            return back()
                ->with('error', __('No shipment found matching tracking reference \':code\'. Please verify your code and try again.', ['code' => $trackingNumber]))
                ->withInput();
        }

        if ($resolved['exact']) {
            return redirect()->route('track.show', $resolved['exact']->tracking_number);
        }

        $lowerTerm = mb_strtolower($rawTerm);
        $normalizedHs = ShipmentService::normalizeHsCodeForSearch($rawTerm);

        $trackMatches = $resolved['matches']->map(function (Shipment $s) use ($lowerTerm, $normalizedHs) {
            $matchedItems = $s->items->filter(function ($item) use ($lowerTerm, $normalizedHs) {
                $descHit = str_contains(mb_strtolower((string) $item->item_description), $lowerTerm);
                $hsHit = $normalizedHs !== '' && ShipmentService::normalizeHsCodeForSearch((string) ($item->hs_code ?? '')) === $normalizedHs;

                return $descHit || $hsHit;
            })->map(fn ($item) => [
                'description' => $item->item_description,
                'hs_code' => $item->hs_code,
            ])->values()->all();

            return [
                'tracking_number' => $s->tracking_number,
                'current_status' => $s->current_status,
                'cargo_description' => $s->cargo_description,
                'origin' => $s->originLocation?->city ?? $s->originLocation?->name ?? 'Origin',
                'destination' => $s->destinationLocation?->city ?? $s->destinationLocation?->name ?? 'Destination',
                'matched_items' => $matchedItems,
            ];
        })->values()->all();

        return redirect(route('home') . '#track-bar')
            ->with('track_matches', $trackMatches)
            ->with('track_query', $rawTerm)
            ->withInput();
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
                'trackingEvents' => fn($query) => $query->where('is_customer_visible', true)->orderBy('event_time', 'asc')->orderBy('id', 'asc'),
                'deliveryExceptions' => fn($query) => $query->where('is_customer_visible', true)->orderBy('created_at', 'desc'),
                'activeExceptions' => fn($query) => $query->where('is_customer_visible', true)->orderBy('created_at', 'desc'),
                'items',
            ])
            ->first();

        if (!$shipment) {
            return redirect(route('home') . '#track-bar')
                ->with('error', __('No shipment found matching tracking reference \':code\'. Please verify your code and try again.', ['code' => $cleanTracking]))
                ->withInput(['tracking_number' => $cleanTracking]);
        }

        $telemetry = MapTelemetryService::buildShipmentDetailTelemetry($shipment, true);
        $weatherData = $telemetry['weatherData'];
        $mapRoute = $telemetry['mapRoute'];
        $trackingPoints = $telemetry['trackingPoints'];
        $activeExceptions = $telemetry['activeExceptions'];
        $mapConfig = MapTelemetryService::frontendMapConfig();

        return view('tracking.show', compact('shipment', 'weatherData', 'mapRoute', 'trackingPoints', 'activeExceptions', 'mapConfig'));
    }
}
