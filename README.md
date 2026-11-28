# Shipment Tracking & Management

A full-stack assessment implementation for DigitalRakshak using Laravel, Next.js, React, TypeScript, Tailwind CSS and MySQL.

## Architecture

- `backend/`: Laravel JSON API, domain services, migrations, factories/seeders and PHPUnit tests.
- `frontend/`: Next.js App Router admin UI with TypeScript and Tailwind CSS.
- `database/schema-reference.sql`: human-readable database reference; Laravel migrations are authoritative.

The mock carrier adapter is deliberately isolated behind `TrackingProviderInterface`, so a real carrier can be added without changing controllers or shipment workflows.

## Requirements

- PHP 8.2+, Composer 2
- Node.js 20.9+, npm
- MySQL 8.0+
- Git

## 1. Configure the database

Create a database and user in MySQL:

```sql
CREATE DATABASE shipment_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'shipment_user'@'localhost' IDENTIFIED BY 'change-this-local-password';
GRANT ALL PRIVILEGES ON shipment_management.* TO 'shipment_user'@'localhost';
FLUSH PRIVILEGES;
```

## 2. Start Laravel API

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Update `backend/.env` with your local MySQL credentials and set:

```dotenv
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://localhost:3000
```

Then run (for an existing local database, this applies only the new migrations and adds any missing sample order lines):

```bash
php artisan migrate --seed
php artisan serve
```

API base URL: `http://127.0.0.1:8000/api/v1`

Seeded demo login is not required: this assessment build exposes the admin API locally without authentication. Before production use, add Laravel Sanctum authentication, authorization policies and rate limits. Do not expose this API publicly as-is.

## 3. Start Next.js admin UI

In a second terminal:

```bash
cd frontend
npm install
cp .env.local.example .env.local
npm run dev
```

Open `http://localhost:3000`.

## 4. Useful commands

```bash
# Backend
cd backend
php artisan migrate:fresh --seed
php artisan test

# Frontend
cd frontend
npm run lint
npm run build
```

## API overview

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/dashboard` | Dynamic shipment KPIs and recent shipments |
| GET | `/api/orders` | Searchable/paginated orders |
| GET | `/api/orders/eligible` | Processed orders available for shipment creation |
| GET | `/api/shipments` | Search/filter/paginate shipments |
| GET | `/api/shipments/export` | Export all matching shipments as CSV (respects search/status filters) |
| POST | `/api/shipments` | Create shipment against processed order |
| GET | `/api/shipments/{id}` | Shipment, order and tracking timeline |
| POST | `/api/shipments/{id}/refresh` | Fetch mock carrier events and persist new events |

Shipment status values: `booked`, `dispatched`, `in_transit`, `out_for_delivery`, `delivered`, `delivery_failed`, `returned`.
Order statuses include `pending`, `processed`, `cancelled`, `completed`. Fulfillment status is tracked separately as `unfulfilled`, `partially_shipped` or `fully_allocated`.

## Business rules and implementation notes

- Only orders with `processed` status can receive a shipment.
- One order can have multiple shipments, and each shipment stores the selected order items and quantities.
- Order item quantities can be split across shipments; backend transactions lock order/order-item rows and reject allocations above the remaining quantity.
- Orders track fulfillment separately using `unfulfilled`, `partially_shipped` and `fully_allocated`. The order status changes to `completed` only when all ordered units have been allocated to shipments; this is allocation completion, not proof of delivery.
- The create-shipment form asks whether to create another shipment and can reopen the order with its remaining quantities. A shipment created before the item-allocation migrations has no historical item allocation; for a disposable demo database, use `php artisan migrate:fresh --seed` to rebuild all sample data (this deletes existing database records). Remaining items are not discarded when the user chooses to finish for now.
- Shipment status is independent of order status.
- Shipment references are generated server-side (`SHP-YYYYMMDD-XXXXXXXX`).
- Tracking events have a unique provider event key per shipment. Repeated refreshes are idempotent.
- Shipment creation uses a DB transaction and locks the order row while checking eligibility.
- Listing search, status filtering and pagination execute on the backend. CSV export uses the same search/status filters and exports all matching records, not only the current page.
- Dashboard counts are database aggregates, not hardcoded UI values.
- Tracking provider integration is mock-only. No external carrier API is called.

## Git setup

This project is initialized as a local Git repository. To connect your own remote:

```bash
git remote add origin https://github.com/YOUR-USERNAME/shipment-tracking-management.git
git push -u origin main
```

Never commit `.env`, `.env.local`, credentials, customer data or production secrets.

## Known limitations / next production steps

- Admin authentication and role-based access control are not enabled in this interview/demo build.
- Mock tracking advances through a deterministic event sequence; replace `MockTrackingProvider` with a carrier adapter when credentials and provider contract are available.
- Add queue workers and scheduled sync for automatic tracking updates at scale.
- Add audit logging, request throttling, observability and deployment-specific CORS/HTTPS configuration before production.
- The frontend expects the API at `NEXT_PUBLIC_API_URL` and currently uses a simple admin experience rather than a full enterprise design system.

## Testing

The Laravel feature tests cover eligible/ineligible order shipment creation, item quantity allocation across shipments, over-allocation prevention, automatic order completion after full allocation, shipment CSV export, shipment listing and tracking refresh idempotency. Run with a test database configured in `phpunit.xml` or use SQLite in-memory if the PDO SQLite extension is installed.
