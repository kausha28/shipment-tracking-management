<?php

namespace App\Services\Tracking;

use App\Models\Shipment;
use Carbon\CarbonImmutable;

class MockTrackingProvider implements TrackingProviderInterface
{
    public function fetchEvents(Shipment $shipment): array
    {
        $stages = [
            ['dispatched', 'Shipment picked up by carrier', 'Ahmedabad Sorting Centre'],
            ['in_transit', 'Shipment is moving through the carrier network', 'Vadodara Transit Hub'],
            ['out_for_delivery', 'Shipment is out for delivery', $shipment->city],
            ['delivered', 'Shipment delivered successfully', $shipment->city],
        ];
        $existing = $shipment->trackingEvents()->count();
        $next = min(max($existing - 1, 0), count($stages) - 1);
        if ($existing >= count($stages) + 1) return [];
        [$status, $description, $location] = $stages[$next];
        $occurredAt = CarbonImmutable::now()->subMinutes((count($stages) - $next) * 18);
        $eventKey = hash('sha256', $shipment->tracking_number.'|'.$status);
        return [[
            'event_key' => $eventKey, 'status' => $status, 'description' => $description,
            'location' => $location, 'occurred_at' => $occurredAt,
            'raw_payload' => ['source' => 'mock', 'tracking_number' => $shipment->tracking_number, 'stage' => $status],
        ]];
    }
}
