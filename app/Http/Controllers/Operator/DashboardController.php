<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\DeliveryException;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Services\MapTelemetryService;

class DashboardController extends Controller
{
    public function index()
    {
        $upcomingArrivals = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel'])
            ->whereIn('current_status', ['IN_TRANSIT', 'OUT_FOR_DELIVERY'])
            ->whereNotNull('eta')
            ->where('eta', '<=', now()->addHours(48))
            ->orderBy('eta', 'asc')
            ->get();

        $delayedShipments = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel'])
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->where(function ($q) {
                $q->whereIn('current_status', ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'])
                  ->orWhere(function ($sub) {
                      $sub->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP'])
                          ->whereNotNull('eta')
                          ->where('eta', '<', now());
                  });
            })
            ->get();

        $awaitingPickup = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel'])
            ->whereIn('current_status', ['AWAITING_CUSTOMER_PICKUP', 'ARRIVED_AT_DESTINATION_TERMINAL'])
            ->get();

        $openExceptionsCount = DeliveryException::where('is_resolved', false)->count();
        $activeExceptions = DeliveryException::with(['shipment', 'transportLeg'])
            ->where('is_resolved', false)
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->take(8)
            ->get();

        $recentEvents = TrackingEvent::with(['shipment', 'recordedBy'])
            ->orderBy('event_time', 'desc')
            ->take(10)
            ->get();

        $activeShipments = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel'])
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->orderBy('updated_at', 'desc')
            ->paginate(10);

        $totalShipments = Shipment::count();
        $inTransit = Shipment::whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'OUT_FOR_DELIVERY'])->count();
        $delivered = Shipment::where('current_status', 'DELIVERED')->count();
        $delayedCount = $delayedShipments->count();
        $onTimeCount = max(0, $totalShipments - $delayedCount);
        $onTimeRate = $totalShipments > 0 ? round(($onTimeCount / $totalShipments) * 100, 1) : 100.0;

        $stats = [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayedCount,
            'critical_exceptions' => $openExceptionsCount,
            'open_exceptions' => $openExceptionsCount,
            'on_time_rate' => $onTimeRate,
            'total_cargo_tonnes' => (float) Shipment::sum('cargo_weight_tonnes'),
            'total_distance_km' => (float) Shipment::sum('total_distance_km'),
            'total_co2e_tonnes' => round((float) Shipment::sum('total_estimated_co2e_kg') / 1000, 2),
        ];

        // Real carrier disruption/delay rates derived dynamically from DB legs
        $colors = ['#0284C7', '#14B8A6', '#F59E0B', '#6366F1', '#10B981'];
        $carrierStats = TransportLeg::with('shipment:id,current_status,eta')
            ->get()
            ->groupBy('carrier_name')
            ->map(function ($legs, $carrierName) {
                $total = $legs->count();
                $delayedLegs = $legs->filter(fn($leg) => $leg->shipment && $leg->shipment->isDelayed())->count();
                $delayRate = $total > 0 ? round(($delayedLegs / $total) * 100, 1) : 0.0;

                return [
                    'name' => $carrierName ?: 'Unassigned Carrier',
                    'total_legs' => $total,
                    'delayed_legs' => $delayedLegs,
                    'rate' => $delayRate,
                ];
            })
            ->sortByDesc('total_legs')
            ->take(5)
            ->values()
            ->map(function ($row, $idx) use ($colors) {
                $row['color'] = $colors[$idx % count($colors)];
                return $row;
            });

        $rawMapShipments = Shipment::with([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'activeExceptions',
            'transportLegs.originLocation',
            'transportLegs.destinationLocation',
        ])->whereNotIn('current_status', ['CANCELLED'])->get();

        $mapShipments = MapTelemetryService::buildFleetMapPayload($rawMapShipments, false);
        $mapFilterCounts = MapTelemetryService::computeFilterCounts($mapShipments);
        $mapConfig = MapTelemetryService::frontendMapConfig();

        $recentShipments = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'customer', 'activeExceptions'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('operator.dashboard', compact(
            'upcomingArrivals',
            'delayedShipments',
            'awaitingPickup',
            'activeExceptions',
            'recentEvents',
            'activeShipments',
            'stats',
            'carrierStats',
            'mapShipments',
            'recentShipments',
            'mapFilterCounts',
            'mapConfig'
        ));
    }
}
