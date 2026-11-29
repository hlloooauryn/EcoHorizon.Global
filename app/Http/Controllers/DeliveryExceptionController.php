<?php

namespace App\Http\Controllers;

use App\Models\DeliveryException;
use App\Models\Shipment;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeliveryExceptionController extends Controller
{
    public function store(Request $request, Shipment $shipment, ExceptionService $exceptionService)
    {
        Gate::authorize('manageExceptions', $shipment);

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:weather_disruption,transport_delay,damaged_cargo,missing_documentation,customs_clearance_issue,failed_delivery_attempt,other_operational_issue,CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE,OPERATIONAL_ISSUE'],
            'severity' => ['required', 'string', 'in:low,medium,high,critical'],
            'description' => ['required', 'string'],
            'action_taken' => ['nullable', 'string'],
            'assigned_operator_id' => ['nullable', 'exists:users,id'],
            'impact_on_eta_hours' => ['nullable', 'integer', 'min:0'],
            'is_customer_visible' => ['nullable', 'boolean'],
            'transport_leg_id' => ['nullable', 'exists:transport_legs,id'],
        ]);

        $validated['is_customer_visible'] = $request->boolean('is_customer_visible', true);
        $exceptionService->raiseException($shipment, $validated, auth()->user());
        $shipment->refresh();

        return back()->with('success', __('Delivery exception recorded. Status updated to :status.', ['status' => $shipment->current_status]));
    }

    public function resolve(Request $request, DeliveryException $exception, ExceptionService $exceptionService)
    {
        Gate::authorize('manageExceptions', $exception->shipment);

        $validated = $request->validate([
            'resolution_notes' => ['required', 'string'],
            'resume_status' => ['required', 'string', 'in:IN_TRANSIT,CUSTOMS_CLEARANCE,AWAITING_CUSTOMER_PICKUP,OUT_FOR_DELIVERY'],
        ]);

        $exceptionService->resolveException(
            $exception,
            $validated['resolution_notes'],
            auth()->user(),
            $validated['resume_status']
        );

        return back()->with('success', __('Exception resolved successfully.'));
    }
}
