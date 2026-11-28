<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Tracking\TrackingProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_processed_order_can_create_shipment(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $response = $this->postJson('/api/v1/shipments', $this->payload($order));
        $response->assertCreated()->assertJsonPath('data.status', 'booked');
        $this->assertDatabaseHas('shipments', ['order_id' => $order->id, 'status' => 'booked']);
        $this->assertDatabaseHas('tracking_events', ['status' => 'booked']);
    }

    public function test_unprocessed_order_cannot_create_shipment(): void
    {
        $order = Order::where('status', 'pending')->firstOrFail();
        $this->postJson('/api/v1/shipments', $this->payload($order))->assertUnprocessable()->assertJsonValidationErrors('order_id');
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_shipment_list_supports_status_filter_and_search(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $this->postJson('/api/v1/shipments', $this->payload($order))->assertCreated();
        $this->getJson('/api/v1/shipments?status=booked&search=SHP-')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_shipment_export_returns_csv_and_respects_search_filter(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $this->postJson('/api/v1/shipments', $this->payload($order))->assertCreated();
        $response = $this->get('/api/v1/shipments/export?search=TRK-TEST-1001');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('TRK-TEST-1001', $response->streamedContent());
    }

    public function test_tracking_refresh_is_idempotent_for_same_provider_event(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $created = $this->postJson('/api/v1/shipments', $this->payload($order))->assertCreated()->json('data');
        $fake = new class implements TrackingProviderInterface {
            public function fetchEvents(Shipment $shipment): array { return [['event_key'=>'same-event','status'=>'in_transit','description'=>'Moving','location'=>'Transit hub','occurred_at'=>now(),'raw_payload'=>['source'=>'test']]]; }
        };
        $this->app->instance(TrackingProviderInterface::class, $fake);
        $this->postJson('/api/v1/shipments/'.$created['id'].'/refresh')->assertOk();
        $this->postJson('/api/v1/shipments/'.$created['id'].'/refresh')->assertOk();
        $this->assertDatabaseCount('tracking_events', 2); // initial booked event + one provider event
    }


    public function test_order_item_can_be_split_across_shipments_without_over_allocating(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $item = $order->items()->firstOrFail();
        $first = $this->payload($order);
        $first['items'] = [['order_item_id' => $item->id, 'quantity' => 2]];
        $first['tracking_number'] = 'TRK-PART-1';
        $this->postJson('/api/v1/shipments', $first)->assertCreated();

        $second = $this->payload($order);
        $second['items'] = [['order_item_id' => $item->id, 'quantity' => 2]];
        $second['tracking_number'] = 'TRK-PART-2';
        $this->postJson('/api/v1/shipments', $second)->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'fulfillment_status' => 'partially_shipped', 'status' => 'processed']);
    }

    public function test_order_is_completed_only_when_all_ordered_quantities_are_allocated(): void
    {
        $order = Order::where('status', 'processed')->firstOrFail();
        $items = $order->items()->get();
        $payload = $this->payload($order);
        $payload['items'] = $items->map(fn ($item) => ['order_item_id' => $item->id, 'quantity' => $item->quantity])->all();
        $this->postJson('/api/v1/shipments', $payload)->assertCreated();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'completed', 'fulfillment_status' => 'fully_allocated']);
        $this->assertDatabaseMissing('orders', ['id' => $order->id, 'status' => 'processed']);
    }

    private function payload(Order $order): array
    {
        return ['order_id'=>$order->id, 'items'=>[['order_item_id'=>$order->items()->firstOrFail()->id, 'quantity'=>1]], 'recipient_name'=>$order->customer_name, 'recipient_email'=>$order->customer_email, 'recipient_phone'=>$order->customer_phone,
            'address_line1'=>$order->shipping_address_line1, 'address_line2'=>$order->shipping_address_line2, 'city'=>$order->shipping_city, 'state'=>$order->shipping_state,
            'postal_code'=>$order->shipping_postal_code, 'country'=>$order->shipping_country, 'package_description'=>'Demo parcel', 'weight_kg'=>1.25,
            'provider_code'=>'mock-express', 'provider_name'=>'Mock Express', 'tracking_number'=>'TRK-TEST-1001'];
    }
}
