<?php

namespace App\Services\Tracking;

use App\Models\Shipment;

interface TrackingProviderInterface
{
    /** @return array<int, array{event_key:string,status:string,description:string,location:?string,occurred_at:\DateTimeInterface,raw_payload?:array}> */
    public function fetchEvents(Shipment $shipment): array;
}
