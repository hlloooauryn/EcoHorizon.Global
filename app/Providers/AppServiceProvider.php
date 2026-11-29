<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('services.portal.force_https')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                $userId = $user->id;
                $notifQuery = Notification::where('user_id', $userId)
                    ->with('shipment:id,tracking_number,current_status,customer_user_id');

                if ($user->isCustomer()) {
                    $notifQuery->where(function ($q) use ($userId) {
                        $q->whereNull('shipment_id')
                          ->orWhereHas('shipment', fn($sq) => $sq->where('customer_user_id', $userId));
                    });
                }

                $notifications = (clone $notifQuery)
                    ->latest('created_at')
                    ->take(6)
                    ->get();
                $unreadCount = (clone $notifQuery)
                    ->where('is_read', false)
                    ->count();

                $view->with('headerNotifications', $notifications)
                     ->with('headerUnreadCount', $unreadCount);
            } else {
                $view->with('headerNotifications', collect())
                     ->with('headerUnreadCount', 0);
            }
        });
    }
}
