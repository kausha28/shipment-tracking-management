<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('shipments:about', function () {
    $this->info('Shipment Tracking & Management API');
})->purpose('Display shipment module information');
