<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\Tracking\TrackingProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class ShipmentService
{
    public function create(array $data): Shipment
    {
        return DB::transaction(function () use ($data): Shipment {
            $order = Order::query()->lockForUpdate()->findOrFail($data['order_id']);
            if ($order->status !== 'processed') {
                throw ValidationException::withMessages(['order_id' => 'Only processed orders are eligible for shipment creation.']);
            }
            $shipment = Shipment::create([
                ...$data,
                'shipment_reference' => 'SHP-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'booked_at' => now(), 'status' => 'booked',
            ]);
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'provider_event_key' => hash('sha256', $shipment->tracking_number.'|booked'),
                'status' => 'booked', 'description' => 'Shipment booking created',
                'location' => $shipment->city, 'occurred_at' => now(),
                'raw_payload' => ['source' => 'system'],
            ]);
            return $shipment->load(['order', 'trackingEvents']);
        });
    }

    public function refresh(Shipment $shipment, TrackingProviderInterface $provider): Shipment
    {
        return DB::transaction(function () use ($shipment, $provider): Shipment {
            $locked = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $events = $provider->fetchEvents($locked);
            foreach ($events as $event) {
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $locked->id, 'provider_event_key' => $event['event_key']],
                    ['status' => $event['status'], 'description' => $event['description'], 'location' => $event['location'], 'occurred_at' => $event['occurred_at'], 'raw_payload' => $event['raw_payload'] ?? null]
                );
            }
            $latest = $locked->trackingEvents()->orderByDesc('occurred_at')->first();
            if ($latest && (!$locked->last_tracking_at || $latest->occurred_at->greaterThanOrEqualTo($locked->last_tracking_at))) {
                $locked->status = $latest->status;
                $locked->last_tracking_at = $latest->occurred_at;
                $locked->save();
            }
            return $locked->fresh(['order', 'trackingEvents']);
        });
    }
}
