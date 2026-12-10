-- ============================================================================
-- InfinityFree / shared-hosting schema
-- ----------------------------------------------------------------------------
-- Import this file through phpMyAdmin into the database created in the
-- InfinityFree control panel. Do NOT include CREATE DATABASE or USE statements;
-- the control panel creates and selects the database.
--
-- This schema intentionally contains NO:
--   * CREATE VIEW
--   * CREATE TRIGGER
--   * CREATE PROCEDURE / FUNCTION
--   * DELIMITER blocks
--
-- Booking/cancellation correctness is handled by PHP transactions and
-- seat-lock keys in the application layer.
-- ============================================================================

SET NAMES utf8mb4;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Buses Table
CREATE TABLE buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_number VARCHAR(50) UNIQUE NOT NULL,
    bus_name VARCHAR(100) NOT NULL,
    route_from VARCHAR(100) NOT NULL,
    route_to VARCHAR(100) NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    total_seats INT NOT NULL,
    available_seats INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    image_string VARCHAR(255) DEFAULT NULL,
    description TEXT NULL,
    bus_model VARCHAR(100) NULL,
    bus_made_year SMALLINT NULL,
    company_name VARCHAR(100) NULL,
    driver_name VARCHAR(100) NULL,
    driver_contact VARCHAR(30) NULL,
    conductor_name VARCHAR(100) NULL,
    conductor_contact VARCHAR(30) NULL,
    route_stops TEXT NULL,
    break_stops TEXT NULL,
    journey_attractions TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_route (route_from, route_to),
    INDEX idx_bus_number (bus_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reservations Table
-- seat_lock_key is populated by PHP for active (pending/confirmed) rows and
-- set to NULL when cancelled. The unique index therefore prevents duplicate
-- active seat reservations while still allowing a cancelled seat to be rebooked.
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bus_id INT NOT NULL,
    seat_number INT NOT NULL,
    booking_date DATE NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(15) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cash', 'esewa') DEFAULT 'cash',
    transaction_id VARCHAR(100) DEFAULT NULL,
    seat_lock_key VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_bus_id (bus_id),
    INDEX idx_booking_date (booking_date),
    INDEX idx_status (status),
    UNIQUE KEY unique_active_reservation (seat_lock_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bus Reviews Table
CREATE TABLE bus_reviews (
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

-- Default Admin User
-- Email: admin@bus.com
-- Password: Password@123
INSERT INTO users (name, email, password, role) VALUES
('Admin', 'admin@bus.com', '$2y$12$EChfFGTbi1YIWAse0DibuessFKS494f.B3fY9GaR2j07wnYAJlcsa', 'admin');
