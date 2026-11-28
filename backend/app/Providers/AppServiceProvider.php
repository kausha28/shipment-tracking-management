<?php

namespace App\Providers;

use App\Services\Tracking\MockTrackingProvider;
use App\Services\Tracking\TrackingProviderInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TrackingProviderInterface::class, MockTrackingProvider::class);
    }

    public function boot(): void {}
}
