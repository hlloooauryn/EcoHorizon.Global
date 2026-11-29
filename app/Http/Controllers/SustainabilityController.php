<?php

namespace App\Http\Controllers;

use App\Models\CarbonEmissionFactor;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\TransportLeg;
use Illuminate\Support\Facades\DB;

class SustainabilityController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isCustomerScope = $user->isCustomer();

        $shipmentBase = Shipment::query();
        if ($isCustomerScope) {
            $shipmentBase->where('customer_user_id', $user->id);
        }

        $totalEmissionsKg = (float) (clone $shipmentBase)->sum('total_estimated_co2e_kg');
        $totalDistanceKm = (float) (clone $shipmentBase)->sum('total_distance_km');
        $totalCargoTonnes = (float) (clone $shipmentBase)->sum('cargo_weight_tonnes');

        // Mode breakdown scoped strictly to permitted shipments
        $legBase = TransportLeg::query();
        if ($isCustomerScope) {
            $legBase->whereHas('shipment', fn($q) => $q->where('customer_user_id', $user->id));
        }

        $modeEmissions = $legBase
            ->select(
                'transport_mode',
                DB::raw('sum(leg_estimated_co2e_kg) as total_co2e'),
                DB::raw('sum(distance_km) as total_km'),
                DB::raw('count(*) as leg_count')
            )
            ->groupBy('transport_mode')
            ->get()
            ->keyBy('transport_mode');

        $activeFactors = CarbonEmissionFactor::orderBy('transport_mode', 'asc')->get();

        // Internal carrier partners directory is visible to Admin & Operator only
        $carriers = $isCustomerScope
            ? collect()
            : Carrier::where('is_active', true)->orderBy('transport_mode')->orderBy('name')->get();

        $shipments = (clone $shipmentBase)
            ->with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs.emissionFactor'])
            ->orderBy('total_estimated_co2e_kg', 'desc')
            ->paginate(10);

        $modeChartData = [
            'labels' => [__('Maritime Shipping'), __('Overland Road Freight'), __('Intercontinental Airfreight')],
            'co2e_kg' => [
                round((float) ($modeEmissions->get('sea')?->total_co2e ?? 0), 2),
                round((float) ($modeEmissions->get('land')?->total_co2e ?? 0), 2),
                round((float) ($modeEmissions->get('air')?->total_co2e ?? 0), 2),
            ],
            'distance_km' => [
                round((float) ($modeEmissions->get('sea')?->total_km ?? 0), 1),
                round((float) ($modeEmissions->get('land')?->total_km ?? 0), 1),
                round((float) ($modeEmissions->get('air')?->total_km ?? 0), 1),
            ],
        ];

        return view('sustainability.index', compact(
            'isCustomerScope',
            'totalEmissionsKg',
            'totalDistanceKm',
            'totalCargoTonnes',
            'modeEmissions',
            'modeChartData',
            'activeFactors',
            'carriers',
            'shipments'
        ));
    }
}
