# Partial shipments and CSV export

## What changed

- Orders now have product lines in `order_items`.
- Each shipment records selected products and quantities in `shipment_items`.
- An order line can be split across shipments, but the API locks the order and order line and rejects quantities above the remaining amount.
- `fulfillment_status` is separate from shipment tracking status and can be `unfulfilled`, `partially_shipped` or `fully_allocated`.
- The order's main `status` changes from `processed` to `completed` only after every ordered unit has been allocated to a shipment. This does not mean the parcels have been delivered.
- The create form asks whether to create another shipment. If yes and quantities remain, it opens another form for the same order with the remaining quantities. If no, the user returns to the shipment detail; remaining quantities remain eligible for later.
- Shipment listing has an Export CSV action. It exports every row matching the current search and status filter, not only the current pagination page.

## Apply the update to an existing local database

From `backend`:

```bash
php artisan migrate
php artisan db:seed
php artisan optimize:clear
```

The seeder uses `firstOrCreate`, so it adds missing sample order lines without duplicating existing sample lines.

**Existing shipments created before this update have no item-allocation records**, because the application did not previously capture which products were in those parcels. They will remain in the shipment list, but they do not reduce an order line's remaining quantity. For a disposable demo database where you want a clean, internally consistent sample dataset, use:

```bash
php artisan migrate:fresh --seed
```

This command permanently deletes and recreates all tables and records in the configured database. Do not run it if you need to preserve data.

## API changes

- `GET /api/v1/orders/eligible` now returns order lines with `quantity`, `allocated_quantity` and `remaining_quantity`.
- `POST /api/v1/shipments` now requires `items: [{ order_item_id, quantity }]`.
- `GET /api/v1/shipments/export` returns CSV and accepts the same `search` and `status` filters as the shipment listing.
