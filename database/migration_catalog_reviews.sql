-- Migration: bus catalog/info + reviews
-- Run against existing bus_reservation database.

USE bus_reservation;

ALTER TABLE buses
  ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER image_string,
  ADD COLUMN IF NOT EXISTS bus_model VARCHAR(100) NULL AFTER description,
  ADD COLUMN IF NOT EXISTS bus_made_year SMALLINT NULL AFTER bus_model,
  ADD COLUMN IF NOT EXISTS company_name VARCHAR(100) NULL AFTER bus_made_year,
  ADD COLUMN IF NOT EXISTS driver_name VARCHAR(100) NULL AFTER company_name,
  ADD COLUMN IF NOT EXISTS driver_contact VARCHAR(30) NULL AFTER driver_name,
  ADD COLUMN IF NOT EXISTS conductor_name VARCHAR(100) NULL AFTER driver_contact,
  ADD COLUMN IF NOT EXISTS conductor_contact VARCHAR(30) NULL AFTER conductor_name,
  ADD COLUMN IF NOT EXISTS route_stops TEXT NULL AFTER conductor_contact,
  ADD COLUMN IF NOT EXISTS break_stops TEXT NULL AFTER route_stops,
  ADD COLUMN IF NOT EXISTS journey_attractions TEXT NULL AFTER break_stops;

CREATE TABLE IF NOT EXISTS bus_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    user_id INT NOT NULL,
    bus_id INT NOT NULL,
    rating TINYINT NOT NULL,
    review_text TEXT NOT NULL,
    journey_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review_reservation (reservation_id),
    INDEX idx_review_bus (bus_id),
    INDEX idx_review_user (user_id),
    INDEX idx_review_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Helpful index for recommendation/place lookups
CREATE INDEX IF NOT EXISTS idx_buses_route ON buses(route_from, route_to);
