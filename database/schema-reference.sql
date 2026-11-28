CREATE DATABASE IF NOT EXISTS shipment_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shipment_management;
-- The Laravel migrations in backend/database/migrations are authoritative.
-- Core entities: orders (1) -> (many) shipments (1) -> (many) tracking_events.
