-- ============================================================================
-- Upgrade an existing installation to the active-seat booking model.
-- Run once against an existing database (phpMyAdmin on InfinityFree, or
-- `mysql < database/migrations/2026-12-09_seat_lock_key.sql`).
--
-- Fresh installations should import database/docker/schema.sql or
-- database/infinityfree/schema.sql instead; those files already contain the
-- final schema and do not need this migration.
-- ============================================================================

ALTER TABLE reservations
    ADD COLUMN seat_lock_key VARCHAR(120) DEFAULT NULL AFTER transaction_id;

-- Backfill active reservations so the new unique key reflects current data.
UPDATE reservations
SET seat_lock_key = CONCAT(bus_id, '|', DATE_FORMAT(booking_date, '%Y-%m-%d'), '|', seat_number)
WHERE status <> 'cancelled';

-- The old key prevented rebooking any cancelled seat.
ALTER TABLE reservations
    DROP INDEX unique_reservation;

ALTER TABLE reservations
    ADD UNIQUE KEY unique_active_reservation (seat_lock_key);
