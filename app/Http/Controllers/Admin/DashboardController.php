<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarbonEmissionFactor;
use App\Models\Carrier;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Models\User;
use App\Services\MapTelemetryService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalShipments = Shipment::count();
        $inTransit = Shipment::whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'OUT_FOR_DELIVERY', 'CUSTOMS_CLEARANCE'])->count();
        $delivered = Shipment::where('current_status', 'DELIVERED')->count();
        $delayed = Shipment::where(function ($q) {
            $q->where('current_status', 'DELAYED')
              ->orWhere(function ($sub) {
                  $sub->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP'])
                      ->whereNotNull('eta')
                      ->where('eta', '<', now());
              });
        })->count();
        $openExceptions = DeliveryException::where('is_resolved', false)->count();

        $onTimeCount = max(0, $totalShipments - $delayed);
        $onTimeRate = $totalShipments > 0 ? round(($onTimeCount / $totalShipments) * 100, 1) : 100.0;

        $totalCo2eKg = (float) Shipment::sum('total_estimated_co2e_kg');
        $totalCargoTonnes = (float) Shipment::sum('cargo_weight_tonnes');
        $totalDistanceKm = (float) Shipment::sum('total_distance_km');

        // Modal Counts & Dist from DB
        $modeCounts = TransportLeg::select(
            'transport_mode',
            DB::raw('count(*) as count'),
            DB::raw('sum(distance_km) as total_distance'),
            DB::raw('sum(leg_estimated_co2e_kg) as total_co2e')
        )
            ->groupBy('transport_mode')
            ->get()
            ->keyBy('transport_mode');

        $seaLegs = (int) ($modeCounts->get('sea')?->count ?? 0);
        $airLegs = (int) ($modeCounts->get('air')?->count ?? 0);
        $landLegs = (int) ($modeCounts->get('land')?->count ?? 0);

        $seaKm = (float) ($modeCounts->get('sea')?->total_distance ?? 0);
        $airKm = (float) ($modeCounts->get('air')?->total_distance ?? 0);
        $landKm = (float) ($modeCounts->get('land')?->total_distance ?? 0);
        $totalModalLegs = $seaLegs + $airLegs + $landLegs;

        $modalDistribution = [
            'sea' => [
                'count' => $seaLegs,
                'distance_km' => round($seaKm),
                'percentage' => $totalModalLegs > 0 ? round(($seaLegs / $totalModalLegs) * 100, 1) : 0,
                'label' => 'Sea Freight',
                'color' => '#0284C7',
                'hover_color' => '#38BDF8',
            ],
            'air' => [
                'count' => $airLegs,
                'distance_km' => round($airKm),
                'percentage' => $totalModalLegs > 0 ? round(($airLegs / $totalModalLegs) * 100, 1) : 0,
                'label' => 'Air Cargo',
                'color' => '#6366F1',
                'hover_color' => '#818CF8',
            ],
            'land' => [
                'count' => $landLegs,
                'distance_km' => round($landKm),
                'percentage' => $totalModalLegs > 0 ? round(($landLegs / $totalModalLegs) * 100, 1) : 0,
                'label' => 'Land Transport',
                'color' => '#10B981',
                'hover_color' => '#34D399',
            ],
        ];

        $seaCo2e = (float) ($modeCounts->get('sea')?->total_co2e ?? 0);
        $airCo2e = (float) ($modeCounts->get('air')?->total_co2e ?? 0);
        $landCo2e = (float) ($modeCounts->get('land')?->total_co2e ?? 0);

        $stats = [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
            'on_time_rate' => $onTimeRate,
            'total_co2e_kg' => $totalCo2eKg,
            'total_co2e_tonnes' => round($totalCo2eKg / 1000, 2),
            'total_cargo_tonnes' => round($totalCargoTonnes, 1),
            'total_distance_km' => round($totalDistanceKm, 0),
            'total_users' => User::count(),
            'total_carriers' => Carrier::where('is_active', true)->count(),
            'total_locations' => Location::count(),
            'total_factors' => CarbonEmissionFactor::count(),
            'sea_legs' => $seaLegs,
            'air_legs' => $airLegs,
            'land_legs' => $landLegs,
            'sea_co2e' => round($seaCo2e / 1000, 1),
            'air_co2e' => round($airCo2e / 1000, 1),
            'land_co2e' => round($landCo2e / 1000, 1),
        ];

        $statusCounts = [
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
        ];

        // Carrier SLA Performance computed directly from database leg & shipment statuses
        $allLegsForCarrier = TransportLeg::with('shipment:id,current_status,eta')->get();
        $paletteColors = ['#0284C7', '#10B981', '#14B8A6', '#F59E0B', '#6366F1', '#EC4899'];
        $carrierStats = $allLegsForCarrier
            ->groupBy('carrier_name')
            ->map(function ($group, $carrierName) {
                $total = $group->count();
                $delayedCount = $group->filter(fn($leg) => $leg->shipment && $leg->shipment->isDelayed())->count();
                $onTimePct = $total > 0 ? round((($total - $delayedCount) / $total) * 100, 1) : 100.0;

                return [
                    'name' => $carrierName ?: 'Unassigned Carrier',
                    'count' => $total,
                    'sla' => $onTimePct,
                    'delayed_count' => $delayedCount,
                ];
            })
            ->sortByDesc('count')
            ->take(6)
            ->values()
            ->map(function ($row, $idx) use ($paletteColors) {
                $row['color'] = $paletteColors[$idx % count($paletteColors)];
                $row['tier'] = $row['sla'] >= 95.0 ? 'High SLA Adherence' : 'Monitoring Required';
                return $row;
            });

        // Trade Corridors calculated purely from active & historical DB shipments
        $allNonCancelled = Shipment::with(['originLocation', 'destinationLocation', 'activeExceptions'])
            ->whereNotIn('current_status', ['CANCELLED'])
            ->get();

        $corridors = $allNonCancelled
            ->filter(fn($s) => $s->originLocation && $s->destinationLocation)
            ->groupBy(fn($s) => $s->originLocation->city . ' → ' . $s->destinationLocation->city)
            ->map(function ($group, $corridorName) {
                $first = $group->first();
                $total = $group->count();
                $delayedCount = $group->filter(fn($s) => $s->isDelayed())->count();
                $hasException = $group->contains(fn($s) => $s->hasActiveException());
                $onTimePct = $total > 0 ? round((($total - $delayedCount) / $total) * 100, 1) : 100.0;

                $statusLabel = $hasException ? 'Exception Logged' : ($delayedCount > 0 ? 'Schedule Delay' : 'Optimal Flow');
                $statusColor = $hasException ? 'red' : ($delayedCount > 0 ? 'amber' : 'emerald');

                return [
                    'name' => $corridorName,
                    'origin' => $first->originLocation->city . ', ' . $first->originLocation->country_code,
                    'destination' => $first->destinationLocation->city . ', ' . $first->destinationLocation->country_code,
                    'active_shipments' => $total,
                    'status' => $statusLabel,
                    'status_color' => $statusColor,
                    'on_time_pct' => $onTimePct,
                    'total_co2e_kg' => round((float) $group->sum('total_estimated_co2e_kg'), 1),
                ];
            })
            ->sortByDesc('active_shipments')
            ->take(5)
            ->values();

        // Map shipments payload from centralized MapTelemetryService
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

        $recentTelemetry = TrackingEvent::with(['shipment.originLocation', 'shipment.destinationLocation'])
            ->orderBy('event_time', 'desc')
            ->take(6)
            ->get();

        $recentShipments = Shipment::with([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'transportLegs.originLocation',
            'transportLegs.destinationLocation',
            'customer',
            'activeExceptions',
        ])->orderBy('created_at', 'desc')->take(5)->get();

        return view('admin.dashboard', compact(
            'stats',
            'statusCounts',
            'carrierStats',
            'corridors',
            'mapShipments',
            'mapFilterCounts',
            'mapConfig',
            'recentTelemetry',
            'recentShipments',
            'modalDistribution',
            'totalModalLegs'
        ));
    }
}
