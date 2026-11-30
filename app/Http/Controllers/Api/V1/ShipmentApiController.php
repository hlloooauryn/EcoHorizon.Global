<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CarbonEmissionFactor;
use App\Models\DeliveryException;
use App\Models\Location;
use App\Models\ServiceLevel;
use App\Models\Shipment;
use App\Services\ShipmentLifecycleService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShipmentApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::with(['originLocation', 'destinationLocation', 'serviceLevel']);

        if ($user->isCustomer()) {
            $query->where('customer_user_id', $user->id);
        }

        $query->applyRegistryFilters($request);

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $shipments = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $shipments,
        ]);
    }

    public function show(Request $request, string $tracking_number): JsonResponse
    {
        $shipment = $this->resolveShipment($tracking_number);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $user = $request->user();
        if (!Gate::forUser($user)->allows('view', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to view this shipment.',
            ], 403);
        }

        $isCustomer = $user->isCustomer();
        $shipment->load([
            'originLocation',
            'destinationLocation',
            'serviceLevel',
            'transportLegs.originLocation',
            'transportLegs.destinationLocation',
            'transportLegs.emissionFactor',
            'trackingEvents' => function ($q) use ($isCustomer) {
                if ($isCustomer) {
                    $q->where('is_customer_visible', true);
                }
                $q->orderBy('event_time', 'asc')->orderBy('id', 'asc');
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

        $payload = $shipment->toArray();
        $payload['delay_meta'] = $shipment->delayMeta($isCustomer);

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->canManageShipments()) {
            return response()->json([
                'success' => false,
                'message' => 'Only logistics operators or administrators can dispatch shipments.',
            ], 403);
        }

        ShipmentService::normalizeShipmentRequestInputs($request);

        $validated = $request->validate([
            'shipping_tier' => ['nullable', 'string', 'in:sea,balanced,air,land'],
            'customer_user_id' => ['nullable', 'exists:users,id'],
            'assigned_operator_id' => ['nullable', 'exists:users,id'],
            'service_level_id' => ['required', 'exists:service_levels,id'],
            'destination_type' => ['required', 'string', 'in:seaport_terminal,airport_terminal,business_warehouse,fulfillment_center'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'sender_business_name' => ['required', 'string', 'max:255'],
            'sender_contact_name' => ['required', 'string', 'max:255'],
            'sender_phone' => ['required', 'string', 'max:50'],
            'sender_email' => ['nullable', 'email', 'max:255'],
            'sender_address' => ['required', 'string'],
            'receiver_business_name' => ['required', 'string', 'max:255'],
            'receiver_contact_name' => ['required', 'string', 'max:255'],
            'receiver_phone' => ['required', 'string', 'max:50'],
            'receiver_email' => ['nullable', 'email', 'max:255'],
            'receiver_address' => ['required', 'string'],
            'cargo_description' => ['required', 'string', 'max:255'],
            'cargo_weight_kg' => ['required_without:cargo_weight_tonnes', 'nullable', 'numeric', 'min:0.1', 'max:10000000'],
            'cargo_weight_tonnes' => ['required_without:cargo_weight_kg', 'nullable', 'numeric', 'min:0.0001', 'max:10000'],
            'cargo_volume_cbm' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'package_count' => ['required', 'integer', 'min:1'],
            'package_type' => ['required', 'string', 'max:100'],
            'eta' => ['nullable', 'date'],
            'initial_leg_mode' => ['nullable', 'string', 'in:sea,land,air'],
            'initial_carrier_name' => ['nullable', 'string', 'max:255'],
            'initial_distance_km' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.weight_kg' => ['required', 'numeric', 'min:0.1', 'max:1000000'],
            'items.*.hs_code' => ['nullable', 'string', 'min:4', 'max:20', 'regex:/^[0-9.\-]+$/'],
        ]);

        $useAutoRouting = !$request->filled('initial_carrier_name');
        $shipment = (new ShipmentService())->createBookedShipment($validated, $user, $useAutoRouting);

        return response()->json([
            'success' => true,
            'message' => 'Shipment successfully created.',
            'data' => $shipment->load(['originLocation', 'destinationLocation', 'transportLegs', 'items']),
        ], 201);
    }

    public function events(Request $request, string $tracking_number): JsonResponse
    {
        return $this->tracking($request, $tracking_number);
    }

    public function recordEvent(Request $request, string $tracking_number): JsonResponse
    {
        $user = $request->user();

        if (!$user->canManageShipments()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $shipment = $this->resolveShipment($tracking_number);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string'],
            'new_status' => ['required', 'string'],
            'location_name' => ['required', 'string'],
            'description' => ['required', 'string'],
            'receiver_name' => ['nullable', 'string'],
            'proof_notes' => ['nullable', 'string'],
            'transport_leg_id' => [
                'nullable',
                Rule::exists('transport_legs', 'id')->where(fn ($q) => $q->where('shipment_id', $shipment->id)),
            ],
        ]);

        $updated = ShipmentLifecycleService::transition(
            $shipment,
            $validated['new_status'],
            [
                'transport_leg_id' => $validated['transport_leg_id'] ?? null,
                'event_type' => $validated['event_type'],
                'event_time' => now(),
                'location_name' => $validated['location_name'],
                'description' => $validated['description'],
                'receiver_name' => $validated['receiver_name'] ?? null,
                'proof_notes' => $validated['proof_notes'] ?? null,
                'is_customer_visible' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Event recorded successfully.',
            'data' => $updated,
        ], 200);
    }

    public function exceptions(Request $request, string $tracking_number): JsonResponse
    {
        return $this->getExceptions($request, $tracking_number);
    }

    public function emissions(Request $request, string $tracking_number): JsonResponse
    {
        $shipment = $this->resolveShipment($tracking_number);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!Gate::forUser($request->user())->allows('view', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $shipment->load(['transportLegs.emissionFactor']);

        return response()->json([
            'success' => true,
            'data' => [
                'tracking_number' => $shipment->tracking_number,
                'cargo_weight_tonnes' => $shipment->cargo_weight_tonnes,
                'total_distance_km' => $shipment->total_distance_km,
                'total_estimated_co2e_kg' => $shipment->total_estimated_co2e_kg,
                'methodology' => 'GLEC Framework v3.0 / IMO MEPC.308',
                'formula' => 'Estimated CO2e (kg) = Weight (t) * Distance (km) * Factor (g/t-km) / 1000',
                'legs' => $shipment->transportLegs->map(fn($leg) => [
                    'sequence' => $leg->sequence_number,
                    'mode' => $leg->transport_mode,
                    'carrier' => $leg->carrier_name,
                    'distance_km' => $leg->distance_km,
                    'factor_g_per_tonne_km' => $leg->emissionFactor?->factor_g_per_tonne_km ?? 0,
                    'leg_co2e_kg' => $leg->leg_estimated_co2e_kg,
                ]),
            ],
        ]);
    }

    public function serviceLevels(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ServiceLevel::where('is_active', true)->get(),
        ]);
    }

    public function locations(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Location::all(),
        ]);
    }

    public function factors(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => CarbonEmissionFactor::all(),
        ]);
    }

    protected function resolveShipment(string|int $identifier): ?Shipment
    {
        if (is_numeric($identifier)) {
            return Shipment::find($identifier);
        }
        return Shipment::where('tracking_number', strtoupper(trim((string) $identifier)))->first();
    }

    public function update(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!Gate::forUser($request->user())->allows('update', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to update this shipment.'], 403);
        }

        ShipmentService::normalizeShipmentRequestInputs($request);

        $validated = $request->validate([
            'cargo_description' => ['sometimes', 'string', 'max:255'],
            'cargo_weight_kg' => ['sometimes', 'numeric', 'min:0.1', 'max:10000000'],
            'cargo_weight_tonnes' => ['sometimes', 'numeric', 'min:0.0001', 'max:10000'],
            'cargo_volume_cbm' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'package_count' => ['sometimes', 'integer', 'min:1'],
            'package_type' => ['sometimes', 'string', 'max:100'],
            'special_instructions' => ['nullable', 'string', 'max:5000'],
            'eta' => ['nullable', 'date'],
            'current_status' => ['sometimes', 'string'],
        ]);

        $updated = (new ShipmentService())->updateShipment($shipment, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!Gate::forUser($request->user())->allows('delete', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to delete this shipment.'], 403);
        }

        (new \App\Services\ShipmentService())->deleteShipment($shipment, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }

    public function tracking(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!Gate::forUser($request->user())->allows('view', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $isCustomer = $request->user()->isCustomer();

        return response()->json([
            'success' => true,
            'data' => (new \App\Services\TrackingService())->getChronologicalTimeline($shipment, $isCustomer),
        ]);
    }

    public function addTracking(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!$request->user()->canManageShipments()) {
            return response()->json(['success' => false, 'message' => 'Only logistics operators or admins can record tracking events.'], 403);
        }

        $validated = $request->validate([
            'event_time' => ['nullable', 'date'],
            'status' => ['nullable', 'string'],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'description' => ['required', 'string'],
            'transport_leg_id' => [
                'nullable',
                Rule::exists('transport_legs', 'id')->where(fn ($q) => $q->where('shipment_id', $shipment->id)),
            ],
        ]);

        $event = (new \App\Services\TrackingService())->addTrackingEvent($shipment, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event recorded successfully.',
            'data' => $event,
        ], 201);
    }

    public function getExceptions(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!Gate::forUser($request->user())->allows('view', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $exceptions = $shipment->deliveryExceptions()
            ->when($request->user()->isCustomer(), fn ($q) => $q->where('is_customer_visible', true))
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $exceptions,
        ]);
    }

    public function addException(Request $request, string|int $id): JsonResponse
    {
        $shipment = $this->resolveShipment($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!$request->user()->canManageShipments()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to log exceptions.'], 403);
        }

        $validated = $request->validate([
            'category' => ['nullable', 'string'],
            'exception_type' => ['nullable', 'string'],
            'description' => ['required', 'string'],
            'impact_on_eta_hours' => ['nullable', 'integer', 'min:0'],
            'severity' => ['nullable', 'string', 'in:low,medium,high,critical,LOW,MEDIUM,HIGH,CRITICAL'],
            'status' => ['nullable', 'string', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'action_taken' => ['nullable', 'string'],
            'is_customer_visible' => ['nullable', 'boolean'],
            'transport_leg_id' => [
                'nullable',
                Rule::exists('transport_legs', 'id')->where(fn($q) => $q->where('shipment_id', $shipment->id)),
            ],
        ]);

        $exception = (new \App\Services\ExceptionService())->raiseException($shipment, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Exception logged successfully.',
            'data' => $exception,
        ], 201);
    }

    public function patchException(Request $request, int $id): JsonResponse
    {
        $exception = DeliveryException::with('shipment')->find($id);
        if (!$exception) {
            return response()->json(['success' => false, 'message' => 'Exception not found.'], 404);
        }

        if (!$exception->shipment || !Gate::forUser($request->user())->allows('manageExceptions', $exception->shipment)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to update exceptions.'], 403);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:OPEN,INVESTIGATING,RESOLVED,open,investigating,resolved'],
            'resolution_notes' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
        ]);

        $statusTarget = !empty($validated['status']) ? strtoupper(trim((string) $validated['status'])) : null;

        if ($statusTarget) {
            $exception = (new \App\Services\ExceptionService())->updateStatus(
                $exception,
                $statusTarget,
                $request->user(),
                $validated['resolution_notes'] ?? null
            );
        }

        $extraFields = [];
        if (array_key_exists('action_taken', $validated) && $validated['action_taken'] !== null) {
            $extraFields['action_taken'] = $validated['action_taken'];
        }
        if ($statusTarget !== DeliveryException::STATUS_RESOLVED && !empty($validated['resolution_notes'])) {
            $extraFields['resolution_notes'] = $validated['resolution_notes'];
        }

        if (!empty($extraFields)) {
            $exception->update($extraFields);
        }

        return response()->json([
            'success' => true,
            'message' => 'Exception updated successfully.',
            'data' => $exception->fresh(),
        ], 200);
    }

    public function carriers(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => \App\Models\Carrier::all(),
        ]);
    }

    public function storeCarrier(Request $request): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Only administrators can create carriers.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:carriers,code'],
            'transport_mode' => ['required', 'string', 'in:sea,air,land,multimodal'],
            'contact_email' => ['nullable', 'email'],
            'contact_phone' => ['nullable', 'string'],
            'website' => ['nullable', 'string'],
        ]);

        $carrier = \App\Models\Carrier::create($validated);

        AuditLog::log('CREATE_CARRIER', $carrier, "Created carrier {$carrier->name} ({$carrier->code}) via API.", null, $carrier->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }

    public function storeLocation(Request $request): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Only administrators can create locations.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:locations,code'],
            'type' => ['required', 'string', 'in:seaport,airport,warehouse,inland_hub,distribution_center'],
            'city' => ['required', 'string'],
            'country' => ['required', 'string'],
            'country_code' => ['required', 'string', 'size:3'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['required', 'string'],
        ]);

        $location = Location::create($validated);

        AuditLog::log('CREATE_LOCATION', $location, "Created location {$location->name} ({$location->code}) via API.", null, $location->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function publicTrack(string $tracking_number): JsonResponse
    {
        $shipment = Shipment::where('tracking_number', strtoupper(trim($tracking_number)))
            ->with([
                'originLocation',
                'destinationLocation',
                'serviceLevel',
                'transportLegs.originLocation',
                'transportLegs.destinationLocation',
                'trackingEvents' => fn($q) => $q->where('is_customer_visible', true)->orderBy('event_time', 'asc')->orderBy('id', 'asc'),
                'deliveryExceptions' => fn($q) => $q->where('is_customer_visible', true)->orderBy('created_at', 'desc'),
                'activeExceptions' => fn($q) => $q->where('is_customer_visible', true),
            ])
            ->first();

        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        $delayMeta = $shipment->delayMeta(true);

        return response()->json([
            'success' => true,
            'data' => [
                'tracking_number' => $shipment->tracking_number,
                'status' => $shipment->current_status,
                'service_level' => $shipment->serviceLevel?->name,
                'destination_type' => $shipment->destination_type,
                'origin' => $shipment->originLocation?->name,
                'destination' => $shipment->destinationLocation?->name,
                'sender_label' => Shipment::maskPartyLabel($shipment->sender_business_name),
                'receiver_label' => Shipment::maskPartyLabel($shipment->receiver_business_name),
                'proof_of_delivery_receiver_label' => $shipment->proof_of_delivery_receiver_name
                    ? Shipment::maskPartyLabel($shipment->proof_of_delivery_receiver_name)
                    : null,
                'eta' => $shipment->eta,
                'is_delayed' => $delayMeta['is_delayed'],
                'delay_hours' => $delayMeta['delay_hours'],
                'delay_severity' => $delayMeta['severity'],
                'delay_threshold_rule' => $delayMeta['threshold_rule'],
                'delay_reason' => $delayMeta['reason'],
                'cargo_weight_kg' => round((float) $shipment->cargo_weight_tonnes * 1000, 1),
                'cargo_weight_tonnes' => $shipment->cargo_weight_tonnes,
                'total_distance_km' => $shipment->total_distance_km,
                'total_co2e_kg' => $shipment->total_estimated_co2e_kg,
                'legs' => $shipment->transportLegs->map(fn($leg) => [
                    'sequence_number' => $leg->sequence_number,
                    'transport_mode' => $leg->transport_mode,
                    'carrier_name' => $leg->carrier_name,
                    'origin' => $leg->originLocation?->name,
                    'origin_city' => $leg->originLocation?->city,
                    'destination' => $leg->destinationLocation?->name,
                    'destination_city' => $leg->destinationLocation?->city,
                    'distance_km' => $leg->distance_km,
                    'status' => $leg->status,
                    'planned_departure' => $leg->planned_departure,
                    'estimated_arrival' => $leg->estimated_arrival,
                ])->values(),
                'timeline' => $shipment->trackingEvents->map(fn($ev) => [
                    'event_type' => $ev->event_type,
                    'status_after_event' => $ev->status_after_event,
                    'event_time' => $ev->event_time,
                    'location_name' => $ev->location_name,
                    'latitude' => $ev->latitude,
                    'longitude' => $ev->longitude,
                    'description' => $ev->description,
                ])->values(),
                'exceptions' => $shipment->deliveryExceptions->map(fn($ex) => [
                    'category' => $ex->category,
                    'status' => $ex->status,
                    'severity' => $ex->severity,
                    'description' => $ex->description,
                    'action_taken' => $ex->action_taken,
                    'is_resolved' => (bool) $ex->is_resolved,
                    'impact_on_eta_hours' => (int) $ex->impact_on_eta_hours,
                    'detected_at' => $ex->detected_at,
                    'resolved_at' => $ex->resolved_at,
                ])->values(),
            ],
        ]);
    }
}

