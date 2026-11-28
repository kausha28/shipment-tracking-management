# Architecture and design decisions

## Components

1. Next.js admin application: presentation, client-side navigation and API consumption.
2. Laravel API: validation, transaction boundaries, query filtering, domain services and provider abstraction.
3. MySQL: durable order, shipment and event records.
4. Tracking provider adapter: mock implementation now; carrier-specific implementation later.

## Relationship model

- `orders.id` 1-to-many `shipments.order_id`.
- `shipments.id` 1-to-many `tracking_events.shipment_id`.
- Shipment status is stored separately from order status.
- `tracking_events(shipment_id, provider_event_key)` is unique to make provider refresh idempotent.

## Tracking consistency

Refresh work is performed inside a transaction and locks the shipment row. Events are inserted with `firstOrCreate`, backed by a unique database constraint. The shipment's current status is derived from its latest stored tracking event. The mock adapter returns deterministic event keys, so retrying the same provider stage cannot create duplicates.

## Security boundary

This is an interview assignment scaffold. Add Sanctum authentication, policies/roles, throttling, HTTPS, strict production CORS and audit logging before deployment. Secrets belong in ignored environment files.
