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

    private function payload(Order $order): array
    {
        return ['order_id'=>$order->id, 'recipient_name'=>$order->customer_name, 'recipient_email'=>$order->customer_email, 'recipient_phone'=>$order->customer_phone,
            'address_line1'=>$order->shipping_address_line1, 'address_line2'=>$order->shipping_address_line2, 'city'=>$order->shipping_city, 'state'=>$order->shipping_state,
            'postal_code'=>$order->shipping_postal_code, 'country'=>$order->shipping_country, 'package_description'=>'Demo parcel', 'weight_kg'=>1.25,
            'provider_code'=>'mock-express', 'provider_name'=>'Mock Express', 'tracking_number'=>'TRK-TEST-1001'];
    }
}
