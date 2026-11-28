<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Services\Tracking\TrackingProviderInterface;
use Illuminate\Support\Arr;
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
                throw ValidationException::withMessages(['order_id' => 'Only processed orders with remaining items are eligible for shipment creation.']);
            }

            $requestedItems = $data['items'] ?? [];
            if (count($requestedItems) === 0) {
                throw ValidationException::withMessages(['items' => 'Select at least one order item for this shipment.']);
            }

            $shipment = Shipment::create([
                ...Arr::except($data, ['items', 'create_another_shipment']),
                'shipment_reference' => 'SHP-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'booked_at' => now(),
                'status' => 'booked',
            ]);

            foreach ($requestedItems as $requested) {
                /** @var OrderItem $orderItem */
                $orderItem = $order->items()->lockForUpdate()->find($requested['order_item_id']);
                if (!$orderItem) {
                    throw ValidationException::withMessages(['items' => 'A selected product does not belong to this order.']);
                }
                $alreadyAllocated = (int) ShipmentItem::query()
                    ->where('order_item_id', $orderItem->id)
                    ->sum('quantity');
                $remaining = $orderItem->quantity - $alreadyAllocated;
                $quantity = (int) $requested['quantity'];

                if ($quantity > $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$remaining} unit(s) of {$orderItem->product_name} remain available to ship.",
                    ]);
                }

                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'order_item_id' => $orderItem->id,
                    'quantity' => $quantity,
                ]);
            }

            $orderItems = $order->items()->get();
            $totalQuantity = (int) $orderItems->sum('quantity');
            $allocatedQuantity = (int) ShipmentItem::query()
                ->whereIn('order_item_id', $orderItems->pluck('id'))
                ->sum('quantity');

            if ($allocatedQuantity >= $totalQuantity) {
                $order->fulfillment_status = 'fully_allocated';
                // Complete the order only after every ordered unit has been assigned to a shipment.
                $order->status = 'completed';
            } elseif ($allocatedQuantity > 0) {
                $order->fulfillment_status = 'partially_shipped';
            } else {
                $order->fulfillment_status = 'unfulfilled';
            }
            $order->save();

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'provider_event_key' => hash('sha256', $shipment->tracking_number.'|booked'),
                'status' => 'booked',
                'description' => 'Shipment booking created',
                'location' => $shipment->city,
                'occurred_at' => now(),
                'raw_payload' => ['source' => 'system'],
            ]);

            return $shipment->load(['order', 'items.orderItem', 'trackingEvents']);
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
            return $locked->fresh(['order', 'items.orderItem', 'trackingEvents']);
        });
    }
}
