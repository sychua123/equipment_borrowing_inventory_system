<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Patterns\Observer\LostOrDisposedAlertObserver;
use App\Patterns\Observer\StatusHistoryObserver;
use App\Models\User;
use App\Patterns\Observer\UserActivityNotificationObserver;
use App\Patterns\Observer\UserDeactivationObserver;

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
        Equipment::attachStatusObserver(new StatusHistoryObserver());
        Equipment::attachStatusObserver(new LostOrDisposedAlertObserver());
        User::attachUserObserver(new UserDeactivationObserver());
        User::attachUserObserver(new UserActivityNotificationObserver());
    }
}
