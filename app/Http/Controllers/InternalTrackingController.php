<?php

namespace App\Http\Controllers;

use App\Models\DeliveryException;
use App\Models\Shipment;
use App\Services\MapTelemetryService;
use App\Services\TrackingService;
use Illuminate\Http\Request;

class InternalTrackingController extends Controller
{
    /**
     * Display the internal interactive freight tracking console scoped per user role.
     */
    public function index(Request $request, ?string $tracking_number = null)
    {
        $user = auth()->user();

        $isCustomer = $user->isCustomer();

        $query = Shipment::query()->with([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'customer',
            'transportLegs' => fn($q) => $q->orderBy('sequence_number', 'asc')->with(['originLocation', 'destinationLocation', 'emissionFactor']),
            'trackingEvents' => function ($q) use ($isCustomer) {
                if ($isCustomer) {
                    $q->where('is_customer_visible', true);
                }
                $q->orderBy('event_time', 'asc')->orderBy('id', 'asc')->with('recordedBy:id,name');
            },
            'deliveryExceptions' => function ($q) use ($isCustomer) {
                if ($isCustomer) {
                    $q->where('is_customer_visible', true);
                }
                $q->orderBy('created_at', 'desc');
            },
            'activeExceptions' => function ($q) use ($isCustomer) {
                if ($isCustomer) {
                    $q->where('is_customer_visible', true);
                }
            },
            'items',
        ]);

        if ($isCustomer) {
            $query->where('customer_user_id', $user->id);
        }

        // 1. Hot / Disruption Shipments (using official constants & active status parity)
        $hotQuery = Shipment::query()->with([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'activeExceptions' => function ($eq) use ($isCustomer) {
                if ($isCustomer) {
                    $eq->where('is_customer_visible', true);
                }
            },
        ]);
        if ($user->isCustomer()) {
            $hotQuery->where('customer_user_id', $user->id);
        }
        $hotShipments = $hotQuery->where(function ($hq) {
            $hq->whereIn('current_status', ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'])
               ->orWhereHas('deliveryExceptions', function ($eq) {
                   $eq->where('is_resolved', false)
                      ->orWhereIn('status', [DeliveryException::STATUS_OPEN, DeliveryException::STATUS_INVESTIGATING]);
               });
        })->latest('updated_at')->take(10)->get();

        // 2. Recent Active Shipments
        $activeQuery = Shipment::query()->with(['originLocation', 'destinationLocation', 'serviceLevel']);
        if ($user->isCustomer()) {
            $activeQuery->where('customer_user_id', $user->id);
        }
        $recentActiveShipments = $activeQuery->whereIn('current_status', [
            'IN_TRANSIT', 'OUT_FOR_DELIVERY', 'PICKED_UP', 'CUSTOMS_CLEARANCE', 'BOOKED', 'AWAITING_CUSTOMER_PICKUP',
        ])->whereNotIn('id', $hotShipments->pluck('id'))
          ->latest('updated_at')->take(12)->get();

        $recentShipments = $hotShipments->concat($recentActiveShipments)->take(15);

        $searchCode = $tracking_number ?: $request->input('tracking_number');
        $searchQuery = trim((string) ($searchCode ?? ''));
        $shipment = null;
        $matchingShipments = collect();

        if ($searchQuery !== '') {
            $cleanCode = strtoupper($searchQuery);
            $resolved = TrackingService::resolveSearchMatches($query, $searchQuery, 15);

            if ($resolved['exact']) {
                $shipment = $resolved['exact'];
            } elseif ($resolved['matches']->isNotEmpty()) {
                $matchingShipments = $resolved['matches'];
            } else {
                if ($user->isCustomer() && Shipment::where('tracking_number', $cleanCode)->exists()) {
                    abort(403, __('Unauthorized access to this consignment record.'));
                }

                return redirect()->route('tracking.index')
                    ->with('error', __('No consignment found matching tracking reference \':code\'.', ['code' => $cleanCode]));
            }
        }

        $telemetry = $shipment
            ? MapTelemetryService::buildShipmentDetailTelemetry($shipment, $isCustomer)
            : ['mapRoute' => [], 'trackingPoints' => [], 'weatherData' => null, 'activeExceptions' => []];

        $weatherData = $telemetry['weatherData'];
        $mapRoute = $telemetry['mapRoute'];
        $trackingPoints = $telemetry['trackingPoints'];
        $activeExceptions = $telemetry['activeExceptions'];
        $mapConfig = MapTelemetryService::frontendMapConfig();

        return view('tracking.index', compact(
            'shipment',
            'matchingShipments',
            'searchQuery',
            'recentShipments',
            'hotShipments',
            'recentActiveShipments',
            'weatherData',
            'mapRoute',
            'trackingPoints',
            'activeExceptions',
            'mapConfig'
        ));
    }
}
