<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CarbonEmissionFactor;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\TransportLeg;
use App\Models\User;
use App\Services\CarbonEmissionCalculatorService;
use App\Services\DistanceCalculationService;
use App\Services\MapTelemetryService;
use App\Services\MultimodalRoutingService;
use App\Services\TrackingNumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel', 'operator', 'customer']);

        // Authorization filter: Customers only see their own shipments
        if ($user->isCustomer()) {
            $query->where('customer_user_id', $user->id);
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('current_status', $request->status);
        }

        if ($request->filled('service_level_id')) {
            $query->where('service_level_id', $request->service_level_id);
        }

        if ($request->filled('destination_type')) {
            $query->where('destination_type', $request->destination_type);
        }

        if ($request->filled('exception_status') && $request->exception_status === 'active') {
            $query->whereHas('activeExceptions');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('cargo_description', 'like', "%{$search}%")
                  ->orWhere('sender_business_name', 'like', "%{$search}%")
                  ->orWhere('receiver_business_name', 'like', "%{$search}%");
            });
        }

        $shipments = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

        $serviceLevels = ServiceLevel::where('is_active', true)->get();

        return view('shipments.index', compact('shipments', 'serviceLevels'));
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);

        $serviceLevels = ServiceLevel::where('is_active', true)->get();
        $locations = Location::orderBy('name', 'asc')->get();
        $customers = User::where('role', 'customer')->orderBy('name', 'asc')->get(['id', 'name', 'company_name', 'email', 'phone']);
        $operators = User::where('role', 'operator')->orderBy('name', 'asc')->get();
        $emissionFactors = CarbonEmissionFactor::orderBy('transport_mode', 'asc')->get();

        return view('shipments.create', compact('serviceLevels', 'locations', 'customers', 'operators', 'emissionFactors'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Shipment::class);

        $validated = $request->validate([
            'shipping_tier' => ['nullable', 'string', 'in:sea,balanced,air,land'],
            'customer_user_id' => ['nullable', 'exists:users,id'],
            'assigned_operator_id' => ['nullable', 'exists:users,id'],
            'service_level_id' => ['required', 'exists:service_levels,id'],
            'destination_type' => ['nullable', 'string', 'in:seaport_terminal,airport_terminal,business_warehouse,fulfillment_center'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'sender_business_name' => ['nullable', 'string', 'max:255'],
            'sender_contact_name' => ['nullable', 'string', 'max:255'],
            'sender_phone' => ['required', 'string', 'max:50'],
            'sender_email' => ['nullable', 'email', 'max:255'],
            'sender_address' => ['required', 'string'],
            'receiver_business_name' => ['required', 'string', 'max:255'],
            'receiver_contact_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:50'],
            'receiver_email' => ['nullable', 'email', 'max:255'],
            'receiver_address' => ['required', 'string'],
            'cargo_description' => ['required', 'string', 'max:255'],
            'cargo_weight_tonnes' => ['required', 'numeric', 'min:0.001'],
            'cargo_volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'package_count' => ['required', 'integer', 'min:1'],
            'package_type' => ['required', 'string', 'max:100'],
            'special_instructions' => ['nullable', 'string'],
            'eta' => ['nullable', 'date'],

            // Initial Leg definition (optional because auto-assigned by MultimodalRoutingService)
            'initial_leg_mode' => ['nullable', 'string', 'in:sea,land,air'],
            'initial_carrier_name' => ['nullable', 'string', 'max:255'],
            'initial_transport_reference' => ['nullable', 'string', 'max:255'],
            'initial_distance_km' => ['nullable', 'numeric', 'min:0'],
            'initial_emission_factor_id' => ['nullable', 'exists:carbon_emission_factors,id'],
        ], [
            'destination_location_id.different' => __('The destination location field and origin location must be different.'),
            'origin_location_id.required' => __('Please select an origin facility or port.'),
            'destination_location_id.required' => __('Please select a destination facility or port.'),
        ]);

        $trackingNumber = TrackingNumberGenerator::generate();

        $specialInstructions = $validated['special_instructions'] ?? '';
        if ($request->has('handling_tags') && is_array($request->input('handling_tags'))) {
            $tagsText = '[HANDLING: ' . implode(', ', array_map('strtoupper', $request->input('handling_tags'))) . ']';
            $specialInstructions = trim($tagsText . ' ' . $specialInstructions);
        }

        $customerAccount = !empty($validated['customer_user_id']) ? User::find($validated['customer_user_id']) : null;
        $senderBusinessName = trim((string) ($validated['sender_business_name'] ?? ''));
        $senderContactName = trim((string) ($validated['sender_contact_name'] ?? ''));
        $senderEmail = $validated['sender_email'] ?? null;

        if ($senderBusinessName === '') {
            $senderBusinessName = $customerAccount
                ? ($customerAccount->company_name ?: $customerAccount->name)
                : __('Guest Consignment');
        }
        if ($senderContactName === '') {
            $senderContactName = $customerAccount ? $customerAccount->name : __('Guest Shipper');
        }
        if (empty($senderEmail) && $customerAccount) {
            $senderEmail = $customerAccount->email;
        }

        $resolvedDestinationType = $validated['destination_type'] ?? null;
        if (empty($resolvedDestinationType)) {
            $serviceLevelModel = ServiceLevel::find($validated['service_level_id']);
            $destLoc = Location::find($validated['destination_location_id']);
            if ($serviceLevelModel && in_array($serviceLevelModel->code, ['DOOR_TO_PORT', 'PORT_TO_PORT'], true)) {
                $resolvedDestinationType = $destLoc?->type === 'airport' ? 'airport_terminal' : 'seaport_terminal';
            } else {
                $resolvedDestinationType = 'business_warehouse';
            }
        }

        $shipment = Shipment::create([
            'tracking_number' => $trackingNumber,
            'customer_user_id' => $validated['customer_user_id'] ?? null,
            'assigned_operator_id' => $validated['assigned_operator_id'] ?? auth()->id(),
            'service_level_id' => $validated['service_level_id'],
            'destination_type' => $resolvedDestinationType,
            'origin_location_id' => $validated['origin_location_id'],
            'destination_location_id' => $validated['destination_location_id'],
            'sender_business_name' => $senderBusinessName,
            'sender_contact_name' => $senderContactName,
            'sender_phone' => $validated['sender_phone'],
            'sender_email' => $senderEmail,
            'sender_address' => $validated['sender_address'],
            'receiver_business_name' => $validated['receiver_business_name'],
            'receiver_contact_name' => $validated['receiver_contact_name'],
            'receiver_phone' => $validated['receiver_phone'],
            'receiver_email' => $validated['receiver_email'] ?? null,
            'receiver_address' => $validated['receiver_address'],
            'cargo_description' => $validated['cargo_description'],
            'cargo_weight_tonnes' => $validated['cargo_weight_tonnes'],
            'cargo_volume_cbm' => $validated['cargo_volume_cbm'] ?? null,
            'package_count' => $validated['package_count'],
            'package_type' => $validated['package_type'],
            'special_instructions' => !empty($specialInstructions) ? $specialInstructions : null,
            'current_status' => 'BOOKED',
            'eta' => $validated['eta'] ?? null,
            'original_eta' => $validated['eta'] ?? null,
        ]);

        // Populate shipment items manifest (sub-item tracking)
        if ($request->has('items') && is_array($request->input('items'))) {
            foreach ($request->input('items') as $item) {
                if (!empty($item['item_description'])) {
                    $shipment->items()->create([
                        'item_description' => $item['item_description'],
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'weight_kg' => (float) ($item['weight_kg'] ?? 100.0),
                        'volume_cbm' => !empty($item['volume_cbm']) ? (float) $item['volume_cbm'] : null,
                        'package_type' => $item['package_type'] ?? 'Box',
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }
        }

        if ($shipment->items()->count() === 0) {
            $shipment->items()->create([
                'item_description' => $shipment->cargo_description,
                'quantity' => $shipment->package_count,
                'weight_kg' => $shipment->cargo_weight_tonnes * 1000,
                'volume_cbm' => $shipment->cargo_volume_cbm,
                'package_type' => $shipment->package_type,
            ]);
        }

        $originLoc = Location::find($validated['origin_location_id']);
        $destLoc = Location::find($validated['destination_location_id']);
        $shippingTier = $request->input('shipping_tier', $validated['initial_leg_mode'] ?? 'sea');
        $fallbackMode = match ($shippingTier) {
            'air', 'express_air' => 'air',
            'balanced', 'land' => 'land',
            default => 'sea',
        };
        $initialLegMode = $validated['initial_leg_mode'] ?? $fallbackMode;

        // Generate intelligent multimodal legs based on geography, service level, and sustainability strategy
        $createdLegs = MultimodalRoutingService::createOptimizedLegs($shipment, $shippingTier);
        $firstLeg = $createdLegs[0] ?? null;

        // Fallback safety if no legs generated
        if (!$firstLeg) {
            $distanceKm = (float) ($validated['initial_distance_km'] ?? 0);
            if ($distanceKm <= 0 && $originLoc && $destLoc) {
                $distanceKm = DistanceCalculationService::calculate(
                    $originLoc->latitude,
                    $originLoc->longitude,
                    $destLoc->latitude,
                    $destLoc->longitude,
                    $initialLegMode
                );
            }

            $firstLeg = TransportLeg::create([
                'shipment_id' => $shipment->id,
                'sequence_number' => 1,
                'transport_mode' => $initialLegMode,
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'carrier_name' => $validated['initial_carrier_name'] ?: MultimodalRoutingService::resolveActiveCarrier($initialLegMode),
                'transport_reference' => $validated['initial_transport_reference'] ?? null,
                'distance_km' => $distanceKm,
                'distance_source' => 'calculated_haversine',
                'emission_factor_id' => $validated['initial_emission_factor_id'] ?? null,
                'status' => 'PENDING',
            ]);

            CarbonEmissionCalculatorService::recalculateShipmentEmissions($shipment);
            $createdLegs = [$firstLeg];
        }

        // Record initial event on Leg 1
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'transport_leg_id' => $firstLeg->id,
            'event_type' => 'BOOKED',
            'status_after_event' => 'BOOKED',
            'event_time' => now(),
            'location_name' => $originLoc->name,
            'latitude' => $originLoc->latitude,
            'longitude' => $originLoc->longitude,
            'description' => "Shipment booking confirmed with {$shipment->serviceLevel->name}. Carrier {$firstLeg->carrier_name} assigned on initial leg.",
            'recorded_by_user_id' => auth()->id(),
        ]);

        // Notify contracting customer with digital receipt / tracking number
        if ($shipment->customer_user_id) {
            Notification::create([
                'user_id' => $shipment->customer_user_id,
                'shipment_id' => $shipment->id,
                'type' => 'SHIPMENT_BOOKED',
                'title' => __('Shipment Booked: :number', ['number' => $shipment->tracking_number]),
                'message' => __('Your shipment from :origin to :destination has been booked. Use tracking number :number to monitor progress or print your digital receipt.', [
                    'origin' => $originLoc?->city ?? $originLoc?->name ?? 'Origin',
                    'destination' => $destLoc?->city ?? $destLoc?->name ?? 'Destination',
                    'number' => $shipment->tracking_number,
                ]),
                'is_read' => false,
            ]);
        }

        // Audit log
        AuditLog::log(
            'CREATE',
            $shipment,
            "Created shipment {$shipment->tracking_number} ({$shipment->serviceLevel->name}) with " . count($createdLegs) . " multimodal legs ({$shippingTier}).",
            null,
            $shipment->toArray()
        );

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', __('Shipment :number successfully registered and ready for dispatch.', ['number' => $shipment->tracking_number]));
    }

    public function show(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'operator',
            'customer',
            'transportLegs.originLocation',
            'transportLegs.destinationLocation',
            'transportLegs.emissionFactor',
            'trackingEvents.recordedBy',
            'deliveryExceptions.assignedOperator',
            'activeExceptions',
            'items',
        ]);

        $locations = Location::orderBy('name', 'asc')->get();
        $emissionFactors = CarbonEmissionFactor::all();
        $operators = User::where('role', 'operator')->orderBy('name', 'asc')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name', 'asc')->get();

        $telemetry = MapTelemetryService::buildShipmentDetailTelemetry($shipment, auth()->user()->isCustomer());
        $weatherData = $telemetry['weatherData'];
        $mapRoute = $telemetry['mapRoute'];
        $activeExceptions = $telemetry['activeExceptions'];
        $mapConfig = MapTelemetryService::frontendMapConfig();

        return view('shipments.show', compact('shipment', 'locations', 'emissionFactors', 'operators', 'carriers', 'weatherData', 'mapRoute', 'activeExceptions', 'mapConfig'));
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        if ($shipment->isDelivered() || $shipment->current_status === 'CANCELLED') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', __('Delivered or cancelled shipments cannot be edited.'));
        }

        return view('shipments.edit', compact('shipment'));
    }

    public function update(Request $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        if ($shipment->isDelivered() || $shipment->current_status === 'CANCELLED') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', __('Delivered or cancelled shipments cannot be edited.'));
        }

        $validated = $request->validate([
            'customer_user_id' => ['nullable', 'exists:users,id'],
            'assigned_operator_id' => ['nullable', 'exists:users,id'],
            'receiver_business_name' => ['required', 'string', 'max:255'],
            'receiver_contact_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:50'],
            'receiver_email' => ['nullable', 'email', 'max:255'],
            'receiver_address' => ['required', 'string'],
            'cargo_description' => ['required', 'string', 'max:255'],
            'cargo_weight_tonnes' => ['required', 'numeric', 'min:0.001'],
            'package_count' => ['required', 'integer', 'min:1'],
            'package_type' => ['required', 'string', 'max:100'],
            'special_instructions' => ['nullable', 'string'],
            'eta' => ['nullable', 'date'],
        ]);

        $old = $shipment->toArray();
        $shipment->update($validated);

        // Recalculate carbon emissions in case weight changed
        CarbonEmissionCalculatorService::recalculateShipmentEmissions($shipment);

        AuditLog::log(
            'UPDATE',
            $shipment,
            "Updated shipment details for {$shipment->tracking_number}.",
            $old,
            $shipment->toArray()
        );

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', __('Shipment :number updated successfully.', ['number' => $shipment->tracking_number]));
    }

    public function destroy(Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $tracking = $shipment->tracking_number;
        $shipment->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'DELETE',
            'auditable_type' => Shipment::class,
            'auditable_id' => $shipment->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'description' => "Soft-deleted shipment {$tracking}.",
            'created_at' => now(),
        ]);

        return redirect()->route('shipments.index')
            ->with('success', __('Shipment :number was deleted.', ['number' => $tracking]));
    }
}

