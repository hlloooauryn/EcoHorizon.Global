<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\MapTelemetryService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Shipment::where('customer_user_id', $user->id)
            ->with(['originLocation', 'destinationLocation', 'serviceLevel', 'transportLegs', 'items', 'activeExceptions']);

        if ($request->filled('status')) {
            $query->where('current_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('cargo_description', 'like', "%{$search}%");
            });
        }

        $shipments = $query->orderBy('created_at', 'desc')->paginate(10);

        $rawMapShipments = Shipment::where('customer_user_id', $user->id)
            ->with([
                'originLocation',
                'destinationLocation',
                'serviceLevel',
                'activeExceptions' => fn($q) => $q->where('is_customer_visible', true),
                'transportLegs.originLocation',
                'transportLegs.destinationLocation',
            ])
            ->whereNotIn('current_status', ['CANCELLED'])
            ->get();

        $mapShipments = MapTelemetryService::buildFleetMapPayload($rawMapShipments, false);
        $mapFilterCounts = MapTelemetryService::computeFilterCounts($mapShipments);
        $mapConfig = MapTelemetryService::frontendMapConfig();

        $stats = [
            'total' => Shipment::where('customer_user_id', $user->id)->count(),
            'in_transit' => Shipment::where('customer_user_id', $user->id)->whereIn('current_status', ['IN_TRANSIT', 'OUT_FOR_DELIVERY', 'PICKED_UP'])->count(),
            'delivered' => Shipment::where('customer_user_id', $user->id)->where('current_status', 'DELIVERED')->count(),
            'delayed_or_exception' => Shipment::where('customer_user_id', $user->id)->whereIn('current_status', ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION'])->count(),
            'total_co2e_kg' => (float) Shipment::where('customer_user_id', $user->id)->sum('total_estimated_co2e_kg'),
            'total_distance_km' => (float) Shipment::where('customer_user_id', $user->id)->sum('total_distance_km'),
            'total_cargo_tonnes' => (float) Shipment::where('customer_user_id', $user->id)->sum('cargo_weight_tonnes'),
        ];

        $activeCustomerShipments = Shipment::where('customer_user_id', $user->id)
            ->with(['originLocation', 'destinationLocation', 'serviceLevel', 'activeExceptions'])
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->orderBy('updated_at', 'desc')
            ->take(8)
            ->get();

        $customerNotifications = Notification::where('user_id', $user->id)
            ->with('shipment')
            ->latest('created_at')
            ->take(8)
            ->get();

        if ($customerNotifications->isEmpty()) {
            $customerNotifications = TrackingEvent::whereHas('shipment', function ($sq) use ($user) {
                $sq->where('customer_user_id', $user->id);
            })->where('is_customer_visible', true)->with('shipment')->latest('event_time')->take(8)->get()->map(function ($ev) {
                return (object) [
                    'id' => $ev->id,
                    'title' => __(ucwords(strtolower(str_replace('_', ' ', $ev->event_type)))),
                    'message' => $ev->description,
                    'created_at' => $ev->event_time,
                    'shipment' => $ev->shipment,
                ];
            });
        }

        return view('customer.dashboard', compact(
            'shipments',
            'stats',
            'mapShipments',
            'activeCustomerShipments',
            'customerNotifications',
            'mapFilterCounts',
            'mapConfig'
        ));
    }
}
