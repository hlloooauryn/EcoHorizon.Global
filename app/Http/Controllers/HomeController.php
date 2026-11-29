<?php

namespace App\Http\Controllers;

use App\Models\CarbonEmissionFactor;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TransportLeg;
use App\Services\PortalHostService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $portalRole = PortalHostService::resolvePortalRoleForHost($request->getHost());

        if ($portalRole === 'admin') {
            return auth()->check() && auth()->user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('login');
        }

        if ($portalRole === 'operator') {
            return auth()->check() && auth()->user()->isOperator()
                ? redirect()->route('operator.dashboard')
                : redirect()->route('login');
        }

        $stats = [
            'total_shipments' => Shipment::count(),
            'total_distance_km' => (float) Shipment::sum('total_distance_km'),
            'total_co2e_kg' => (float) Shipment::sum('total_estimated_co2e_kg'),
            'active_legs' => TransportLeg::whereIn('status', ['IN_TRANSIT', 'PENDING'])->count(),
            'global_hubs' => Location::count(),
        ];

        $serviceLevels = ServiceLevel::where('is_active', true)->get();

        // Real carbon emission factors directly from DB master table
        $allFactors = CarbonEmissionFactor::orderBy('transport_mode')->orderByDesc('is_default')->get();
        $defaultFactors = $allFactors->where('is_default', true)->keyBy('transport_mode');

        $modeStats = [];
        foreach (['sea', 'land', 'air'] as $mode) {
            $factorsForMode = $allFactors->where('transport_mode', $mode);
            $defaultFactor = $defaultFactors->get($mode) ?? $factorsForMode->first();
            $minFactor = $factorsForMode->min('factor_g_per_tonne_km') ?? 0;
            $maxFactor = $factorsForMode->max('factor_g_per_tonne_km') ?? 0;

            $modeStats[$mode] = [
                'default_factor' => $defaultFactor ? (float) $defaultFactor->factor_g_per_tonne_km : 0.0,
                'min_factor' => round((float) $minFactor, 1),
                'max_factor' => round((float) $maxFactor, 1),
                'source_reference' => $defaultFactor?->source_reference ?? config('services.glec.factor_source', 'GLEC Framework v3.0'),
                'leg_count' => TransportLeg::where('transport_mode', $mode)->count(),
            ];
        }

        // Pull live featured shipments for transparent non-fabricated hero status preview
        $liveShipments = Shipment::with(['originLocation:id,city,country_code', 'destinationLocation:id,city,country_code'])
            ->whereNotIn('current_status', ['CANCELLED'])
            ->latest('updated_at')
            ->take(3)
            ->get();

        $sampleTrackingNumber = $liveShipments->first()?->tracking_number ?? 'EHG-YYYYMMDD-XXXXXX';

        return view('welcome', compact(
            'stats',
            'serviceLevels',
            'modeStats',
            'liveShipments',
            'sampleTrackingNumber'
        ));
    }
}
