<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\DeliveryException;
use App\Models\Shipment;
use App\Models\TransportLeg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$startDate, $endDate, $isAllTime] = $this->resolveDateWindow($request);

        $query = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'customer']);
        $this->applyDateWindow($query, $startDate, $endDate);

        $allShipments = (clone $query)->get();

        $totalDispatches = $allShipments->count();
        $deliveredCount = $allShipments->where('current_status', 'DELIVERED')->count();
        $inTransitCount = $allShipments->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'OUT_FOR_DELIVERY'])->count();
        $delayedCount = $allShipments->filter(fn($s) => $s->isDelayed())->count();

        $onTimeCount = max(0, $totalDispatches - $delayedCount);
        $onTimeRate = $totalDispatches > 0 ? round(($onTimeCount / $totalDispatches) * 100, 1) : 100.0;

        $totalCargoTonnes = (float) $allShipments->sum('cargo_weight_tonnes');
        $totalDistanceKm = (float) $allShipments->sum('total_distance_km');
        $totalCo2eKg = (float) $allShipments->sum('total_estimated_co2e_kg');

        $shipments = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Exceptions Root-Cause Breakdown using canonical DB column `category`
        $exceptionsQuery = DeliveryException::query();
        $this->applyDateWindow($exceptionsQuery, $startDate, $endDate);

        $totalExceptions = $exceptionsQuery->count();
        $resolvedExceptions = (clone $exceptionsQuery)->where('is_resolved', true)->count();
        $openExceptions = $totalExceptions - $resolvedExceptions;
        $resolutionRate = $totalExceptions > 0 ? round(($resolvedExceptions / $totalExceptions) * 100, 1) : 100.0;

        $rootCauses = (clone $exceptionsQuery)
            ->select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->orderByDesc('count')
            ->get()
            ->map(function ($row) {
                $normalized = DeliveryException::normalizeCategory($row->category);
                $label = DeliveryException::CATEGORY_LABELS[$row->category]
                    ?? DeliveryException::CATEGORY_LABELS[$normalized]
                    ?? ucwords(strtolower(str_replace('_', ' ', (string) $row->category)));
                $row->label = __($label);
                return $row;
            });

        $legsQuery = TransportLeg::query();
        if ($startDate) {
            $legsQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $legsQuery->whereDate('created_at', '<=', $endDate);
        }

        $carrierStats = $legsQuery
            ->select('carrier_name', DB::raw('count(*) as total_legs'), DB::raw('sum(distance_km) as total_distance'))
            ->groupBy('carrier_name')
            ->orderByDesc('total_legs')
            ->get();

        return view('operator.reports.index', compact(
            'shipments',
            'totalDispatches',
            'deliveredCount',
            'inTransitCount',
            'delayedCount',
            'onTimeRate',
            'totalCargoTonnes',
            'totalDistanceKm',
            'totalCo2eKg',
            'totalExceptions',
            'resolvedExceptions',
            'openExceptions',
            'resolutionRate',
            'rootCauses',
            'carrierStats',
            'startDate',
            'endDate',
            'isAllTime'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateWindow($request);

        $query = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'customer']);
        $this->applyDateWindow($query, $startDate, $endDate);

        $shipments = $query->orderBy('created_at', 'desc')->get();
        $filename = 'operator-dispatch-sla-report-' . now('UTC')->format('Ymd-His') . '-utc.csv';

        return response()->streamDownload(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                __('Tracking Number'),
                __('Client / Consignee'),
                __('Cargo Description'),
                __('Service Level'),
                __('Origin Terminal'),
                __('Destination Terminal'),
                __('Current Status'),
                __('Weight (Tonnes)'),
                __('Distance (km)'),
                __('Estimated CO₂e (kg)'),
                __('Primary Carrier'),
                __('Estimated Delivery (ETA UTC)'),
                __('Dispatched Date (UTC)'),
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->tracking_number,
                    $s->customer?->company_name ?? $s->customer?->name ?? __('Unassigned Client'),
                    $s->cargo_description,
                    __($s->serviceLevel?->name ?? $s->serviceLevel?->code ?? 'N/A'),
                    $s->originLocation?->name ?? 'N/A',
                    $s->destinationLocation?->name ?? 'N/A',
                    __(ucwords(strtolower(str_replace('_', ' ', $s->current_status)))),
                    number_format($s->cargo_weight_tonnes, 2),
                    number_format($s->total_distance_km, 1),
                    number_format($s->total_estimated_co2e_kg, 2),
                    $s->transportLegs->first()?->carrier_name ?? 'EcoHorizon Global',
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

    /**
     * Resolve consistent date window across UI inputs, KPI SQL queries, and CSV export.
     *
     * @return array{0: ?string, 1: ?string, 2: bool}
     */
    protected function resolveDateWindow(Request $request): array
    {
        if ($request->boolean('all_time')) {
            return [null, null, true];
        }

        $startDate = $request->filled('start_date')
            ? (string) $request->input('start_date')
            : now('UTC')->subDays(30)->toDateString();

        $endDate = $request->filled('end_date')
            ? (string) $request->input('end_date')
            : now('UTC')->toDateString();

        return [$startDate, $endDate, false];
    }

    protected function applyDateWindow($query, ?string $startDate, ?string $endDate): void
    {
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
    }
}
