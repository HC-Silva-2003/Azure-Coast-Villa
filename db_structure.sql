-- Azure Coast Villa
-- IT1208 Web Technologies - Continuous Assessment 2
-- Database structure and sample room records
-- Database name confirmed from MySQL Workbench screenshot: coastal_villa_db

CREATE DATABASE IF NOT EXISTS coastal_villa_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE coastal_villa_db;

-- 1. Users table
CREATE TABLE IF NOT EXISTS users (
    user_id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('guest', 'admin') DEFAULT 'guest',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY unique_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

-- 2. Rooms table
CREATE TABLE IF NOT EXISTS rooms (
    room_id INT NOT NULL AUTO_INCREMENT,
    room_name VARCHAR(100) NOT NULL,
    room_type VARCHAR(100) NOT NULL,
    description TEXT,
    price_per_night DECIMAL(10,2) NOT NULL,
    max_guests INT NOT NULL,
    room_status ENUM('Available', 'Unavailable') DEFAULT 'Available',
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (room_id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

-- 3. Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    booking_status ENUM('Pending', 'Confirmed', 'Cancelled', 'Completed')
        DEFAULT 'Pending',
    booking_date TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (booking_id),
    KEY fk_booking_user (user_id),
    KEY fk_booking_room (room_id),
    CONSTRAINT fk_booking_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_booking_room
        FOREIGN KEY (room_id) REFERENCES rooms (room_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_0900_ai_ci;

-- Sample room records.
-- These INSERT statements avoid adding a duplicate room name.
INSERT INTO rooms
    (room_name, room_type, description, price_per_night, max_guests, room_status, image)
SELECT
    'Deluxe Ocean View Room',
    'Deluxe Room',
    'Comfortable room with a beautiful ocean view.',
    25000.00,
    2,
    'Available',
    'deluxe-room.jpg'
WHERE NOT EXISTS (
    SELECT 1 FROM rooms WHERE room_name = 'Deluxe Ocean View Room'
);

INSERT INTO rooms
    (room_name, room_type, description, price_per_night, max_guests, room_status, image)
SELECT
    'Luxury Family Suite',
    'Family Suite',
    'Spacious suite suitable for families.',
    50000.00,
    4,
    'Available',
    'family-suite.jpg'
WHERE NOT EXISTS (
    SELECT 1 FROM rooms WHERE room_name = 'Luxury Family Suite'
);

INSERT INTO rooms
    (room_name, room_type, description, price_per_night, max_guests, room_status, image)
SELECT
    'Premium Beach Villa',
    'Premium Villa',
    'Premium villa with private coastal accommodation.',
    35000.00,
    3,
    'Available',
    'premium-villa.jpg'
WHERE NOT EXISTS (
    SELECT 1 FROM rooms WHERE room_name = 'Premium Beach Villa'
);

-- Note:
-- Existing users and booking records are not inserted or overwritten.
-- Guest/admin passwords must be created through the application's registration
-- or secure admin setup process using PHP password_hash().
