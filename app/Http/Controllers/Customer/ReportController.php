<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CarbonEmissionFactor;
use App\Models\Shipment;
use App\Models\TransportLeg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Shipment::where('customer_user_id', $user->id)
            ->with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'items']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $allShipments = (clone $query)->get();

        $totalConsignments = $allShipments->count();
        $deliveredCount = $allShipments->where('current_status', 'DELIVERED')->count();
        $inTransitCount = $allShipments->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'OUT_FOR_DELIVERY'])->count();
        $delayedCount = $allShipments->filter(fn($s) => $s->isDelayed())->count();

        $totalCargoTonnes = (float) $allShipments->sum('cargo_weight_tonnes');
        $totalDistanceKm = (float) $allShipments->sum('total_distance_km');
        $totalCo2eKg = (float) $allShipments->sum('total_estimated_co2e_kg');

        $shipmentIds = $allShipments->pluck('id');
        $modalShare = TransportLeg::whereIn('shipment_id', $shipmentIds)
            ->select('transport_mode', DB::raw('count(*) as count'), DB::raw('sum(distance_km) as total_distance'), DB::raw('sum(leg_estimated_co2e_kg) as total_co2e'))
            ->groupBy('transport_mode')
            ->get()
            ->keyBy('transport_mode');

        $defaultFactors = CarbonEmissionFactor::where('is_default', true)
            ->get()
            ->keyBy('transport_mode');

        $shipments = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('customer.reports.index', compact(
            'shipments',
            'totalConsignments',
            'deliveredCount',
            'inTransitCount',
            'delayedCount',
            'totalCargoTonnes',
            'totalDistanceKm',
            'totalCo2eKg',
            'modalShare',
            'defaultFactors',
            'startDate',
            'endDate'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Shipment::where('customer_user_id', $user->id)
            ->with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs']);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $shipments = $query->orderBy('created_at', 'desc')->get();
        $filename = 'my-freight-carbon-statement-' . now('UTC')->format('Ymd-His') . '-utc.csv';

        return response()->streamDownload(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                __('Tracking Number'),
                __('Cargo Description'),
                __('Service Level'),
                __('Origin Terminal'),
                __('Destination Terminal'),
                __('Current Status'),
                __('Weight (Tonnes)'),
                __('Distance (km)'),
                __('GLEC CO₂e (kg)'),
                __('Estimated Delivery (ETA UTC)'),
                __('Booked Date (UTC)'),
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->tracking_number,
                    $s->cargo_description,
                    __($s->serviceLevel?->name ?? $s->serviceLevel?->code ?? 'N/A'),
                    $s->originLocation?->name ?? 'N/A',
                    $s->destinationLocation?->name ?? 'N/A',
                    __(ucwords(strtolower(str_replace('_', ' ', $s->current_status)))),
                    number_format($s->cargo_weight_tonnes, 2),
                    number_format($s->total_distance_km, 1),
                    number_format($s->total_estimated_co2e_kg, 2),
                    $s->eta ? $s->eta->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : 'N/A',
                    $s->created_at ? $s->created_at->copy()->setTimezone('UTC')->format('Y-m-d H:i') . ' UTC' : 'N/A',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
