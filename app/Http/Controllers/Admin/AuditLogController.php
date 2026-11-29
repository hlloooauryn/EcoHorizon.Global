<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('description', 'like', "%{$search}%");
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        $actions = AuditLog::select('action')->distinct()->pluck('action');

        $stats = [
            'total_shipments' => \App\Models\Shipment::count(),
            'total_items' => \App\Models\ShipmentItem::count(),
            'total_carriers' => \App\Models\Carrier::count(),
            'total_locations' => \App\Models\Location::count(),
            'total_events' => \App\Models\TrackingEvent::count(),
            'total_exceptions' => \App\Models\DeliveryException::count(),
            'total_users' => \App\Models\User::count(),
            'total_audit_logs' => AuditLog::count(),
        ];

        return view('admin.audit-logs.index', compact('logs', 'actions', 'stats'));
    }
}

