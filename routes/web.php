<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CarrierController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DelayThresholdController;
use App\Http\Controllers\Admin\EmissionFactorController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\ReportController as CustomerReportController;
use App\Http\Controllers\DeliveryConfirmationController;
use App\Http\Controllers\DeliveryExceptionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InternalTrackingController;
use App\Http\Controllers\LocationSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\ReportController as OperatorReportController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SustainabilityController;
use App\Http\Controllers\TrackingEventController;
use App\Http\Controllers\TransportLegController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =============================================================================
// PUBLIC GUEST & LOCALIZATION ROUTES
// =============================================================================
Route::get('/lang/{locale}', function (string $locale, Request $request) {
    if (in_array($locale, ['en', 'id'], true)) {
        session(['locale' => $locale]);
        session()->save();
        cookie()->queue(cookie('locale', $locale, 60 * 24 * 365, null, null, false, false));
        app()->setLocale($locale);
    }

    $referer = $request->header('referer');
    if ($referer && !str_contains($referer, '/lang/')) {
        return redirect()->to($referer);
    }

    return redirect()->back();
})->name('lang.switch');

Route::get('/csrf-refresh', function () {
    return response()->json(['token' => csrf_token()]);
})->name('csrf.refresh');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/track/{tracking_number}', [PublicTrackingController::class, 'show'])->name('track.show');
Route::get('/track-search', [PublicTrackingController::class, 'search'])
    ->middleware('throttle:40,1')
    ->name('track.search');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
Route::get('/portal-handoff', [AuthController::class, 'portalHandoff'])->name('portal.handoff');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// =============================================================================
// AUTHENTICATED PORTAL ROUTES
// =============================================================================
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', function () {
        $user = auth()->user();
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'operator', 'staff' => redirect()->route('operator.dashboard'),
            'customer', 'user' => redirect()->route('customer.dashboard'),
            default => redirect()->route('home'),
        };
    })->name('dashboard');

    // In-App Notifications
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Live Locations Search & Maps Resolution (Geoapify / Master Hubs)
    Route::get('/locations/search', [LocationSearchController::class, 'search'])
        ->middleware('throttle:30,1')
        ->name('locations.search');
    Route::post('/locations/resolve', [LocationSearchController::class, 'resolve'])
        ->middleware('throttle:30,1')
        ->name('locations.resolve');

    // Freight Registry & Consignment Operations
    Route::resource('shipments', ShipmentController::class);
    Route::post('/shipments/{shipment}/legs', [TransportLegController::class, 'store'])->name('transport-legs.store');
    Route::patch('/transport-legs/{leg}', [TransportLegController::class, 'update'])->name('transport-legs.update');
    Route::post('/shipments/{shipment}/events', [TrackingEventController::class, 'store'])->name('tracking-events.store');
    Route::post('/shipments/{shipment}/exceptions', [DeliveryExceptionController::class, 'store'])->name('exceptions.store');
    Route::post('/delivery-exceptions/{exception}/investigate', [DeliveryExceptionController::class, 'investigate'])->name('exceptions.investigate');
    Route::post('/delivery-exceptions/{exception}/resolve', [DeliveryExceptionController::class, 'resolve'])->name('exceptions.resolve');
    Route::post('/shipments/{shipment}/confirm-delivery', [DeliveryConfirmationController::class, 'confirm'])->name('delivery.confirm');

    // Role-Scoped Sustainability Analytics (Global/Carriers for Admin & Operator; My ESG for Customer)
    Route::get('/sustainability', [SustainabilityController::class, 'index'])->name('sustainability.index');

    // Freight Tracking Console (Scoped per Role)
    Route::get('/tracking/{tracking_number?}', [InternalTrackingController::class, 'index'])->name('tracking.index');

    // -------------------------------------------------------------------------
    // ADMINISTRATOR CONTROL TOWER
    // -------------------------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('carriers', CarrierController::class)->except(['show']);
        Route::resource('locations', LocationController::class)->except(['show']);
        Route::resource('emission-factors', EmissionFactorController::class)->only(['index', 'edit', 'update']);
        Route::get('/delay-thresholds', [DelayThresholdController::class, 'edit'])->name('delay-thresholds.edit');
        Route::put('/delay-thresholds', [DelayThresholdController::class, 'update'])->name('delay-thresholds.update');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // -------------------------------------------------------------------------
    // LOGISTICS OPERATOR DISPATCH DESK
    // -------------------------------------------------------------------------
    Route::middleware('role:operator,admin')->prefix('operator')->name('operator.')->group(function () {
        Route::get('/dashboard', [OperatorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', [OperatorReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [OperatorReportController::class, 'exportCsv'])->name('reports.export-csv');
    });

    // -------------------------------------------------------------------------
    // CUSTOMER FREIGHT RADAR PORTAL
    // -------------------------------------------------------------------------
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/reports', [CustomerReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [CustomerReportController::class, 'exportCsv'])->name('reports.export-csv');
    });
});
