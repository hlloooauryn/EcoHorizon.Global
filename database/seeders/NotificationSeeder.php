<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $operator = User::where('role', 'operator')->first();
        $customer = User::where('role', 'customer')->first();

        $customerDelayed = Shipment::where('customer_user_id', $customer?->id)
            ->where(fn($q) => $q->where('current_status', 'DELAYED')->orWhereHas('deliveryExceptions'))
            ->first() ?? Shipment::where('customer_user_id', $customer?->id)->first();
        $shipmentDelayed = Shipment::where('current_status', 'DELAYED')->orWhereHas('deliveryExceptions')->first();
        $shipmentDelivered = Shipment::where('customer_user_id', $customer?->id)->where('current_status', 'DELIVERED')->first()
            ?? Shipment::where('current_status', 'DELIVERED')->first();
        $shipmentInTransit = Shipment::where('current_status', 'IN_TRANSIT')->first();

        $notifications = [
            [
                'user_id' => $customer?->id ?? 1,
                'shipment_id' => $customerDelayed?->id,
                'type' => 'STATUS_UPDATE',
                'title' => 'Multimodal Dispatch Update: ' . ($customerDelayed?->tracking_number ?? 'Consignment'),
                'message' => 'Your multimodal consignment leg schedule and customs telemetry have been updated.',
                'is_read' => false,
                'created_at' => now()->subHours(2),
            ],
            [
                'user_id' => $shipmentDelayed?->customer_user_id ?? ($customer?->id ?? 1),
                'shipment_id' => $shipmentDelayed?->id,
                'type' => 'EXCEPTION_RAISED',
                'title' => 'Transit Exception Alert: ' . ($shipmentDelayed?->tracking_number ?? 'Consignment'),
                'message' => 'Active operational delay logged due to adverse maritime weather. Estimated arrival revised.',
                'is_read' => false,
                'created_at' => now()->subHours(2),
            ],
            [
                'user_id' => $customer?->id ?? 1,
                'shipment_id' => $shipmentDelivered?->id,
                'type' => 'DELIVERY_COMPLETED',
                'title' => 'Delivery Handover Confirmed: ' . ($shipmentDelivered?->tracking_number ?? 'Consignment'),
                'message' => 'Consignment successfully delivered to destination receiving dock. Proof of delivery verified.',
                'is_read' => true,
                'read_at' => now()->subDay(),
                'created_at' => now()->subDays(2),
            ],
            [
                'user_id' => $operator?->id ?? 2,
                'shipment_id' => $shipmentInTransit?->id,
                'type' => 'STATUS_UPDATE',
                'title' => 'Corridor Telemetry Recorded: ' . ($shipmentInTransit?->tracking_number ?? 'Consignment'),
                'message' => 'Vessel departed international transshipment terminal on scheduled maritime lane.',
                'is_read' => false,
                'created_at' => now()->subHours(5),
            ],
            [
                'user_id' => $admin?->id ?? 1,
                'shipment_id' => $shipmentDelayed?->id,
                'type' => 'DELAY_ALERT',
                'title' => 'High-Severity Exception Escalated',
                'message' => 'Shipment ' . ($shipmentDelayed?->tracking_number ?? 'EHG') . ' exceeded 24h delay SLA threshold.',
                'is_read' => false,
                'created_at' => now()->subHours(1),
            ],
        ];

        foreach ($notifications as $data) {
            Notification::create($data);
        }
    }
}
