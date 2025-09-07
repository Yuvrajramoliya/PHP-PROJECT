-- Movie Ticket Booking System - MySQL Schema and Seed Data
-- Engine: InnoDB, Charset: utf8mb4

-- Create database (adjust name as needed)
CREATE DATABASE IF NOT EXISTS movie_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE movie_booking;

-- Ensure deterministic SQL mode
SET sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';

-- Drop tables in reverse dependency order for clean re-runs
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS shows;
DROP TABLE IF EXISTS theaters;
DROP TABLE IF EXISTS movies;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Users table
CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin','super_admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_username (username),
  UNIQUE KEY uk_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Movies table
CREATE TABLE movies (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  duration_minutes INT UNSIGNED NOT NULL,
  genre VARCHAR(100) NOT NULL,
  rating DECIMAL(3,1) NULL, -- e.g., 8.7
  poster VARCHAR(255) NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('coming_soon','now_showing','archived') NOT NULL DEFAULT 'coming_soon',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_movies_status (status),
  KEY idx_movies_genre (genre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Theaters table
CREATE TABLE theaters (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  location VARCHAR(255) NOT NULL,
  total_seats INT UNSIGNED NOT NULL,
  num_rows INT UNSIGNED NOT NULL,
  seats_per_row INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_theaters_name_location (name, location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shows table
CREATE TABLE shows (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  movie_id BIGINT UNSIGNED NOT NULL,
  theater_id BIGINT UNSIGNED NOT NULL,
  show_date DATE NOT NULL,
  show_time TIME NOT NULL,
  available_seats INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_shows_movie (movie_id),
  KEY idx_shows_theater (theater_id),
  KEY idx_shows_date_time (show_date, show_time),
  UNIQUE KEY uk_shows_theater_datetime (theater_id, show_date, show_time),
  CONSTRAINT fk_shows_movie
    FOREIGN KEY (movie_id) REFERENCES movies (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_shows_theater
    FOREIGN KEY (theater_id) REFERENCES theaters (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookings table
CREATE TABLE bookings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  show_id BIGINT UNSIGNED NOT NULL,
  seats_booked INT UNSIGNED NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  booking_status ENUM('pending','confirmed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_show (show_id),
  KEY idx_bookings_status (booking_status),
  CONSTRAINT fk_bookings_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_bookings_show
    FOREIGN KEY (show_id) REFERENCES shows (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seats table
CREATE TABLE seats (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  show_id BIGINT UNSIGNED NOT NULL,
  seat_number VARCHAR(10) NOT NULL, -- e.g., A1, B12
  row_number INT UNSIGNED NOT NULL,
  is_booked TINYINT(1) NOT NULL DEFAULT 0,
  booking_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_seats_show_seat (show_id, seat_number),
  KEY idx_seats_show_booked (show_id, is_booked),
  KEY idx_seats_booking (booking_id),
  CONSTRAINT fk_seats_show
    FOREIGN KEY (show_id) REFERENCES shows (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_seats_booking
    FOREIGN KEY (booking_id) REFERENCES bookings (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SAMPLE DATA

-- Users (passwords are placeholders; store bcrypt/argon2 hashes in production)
INSERT INTO users (username, email, password_hash, role) VALUES
  ('admin', 'admin@example.com', '$2y$10$abcdefghijklmnopqrstuv', 'admin'),
  ('super', 'super@example.com', '$2y$10$abcdefghijklmnopqrstuv', 'super_admin'),
  ('jane', 'jane@example.com', '$2y$10$abcdefghijklmnopqrstuv', 'user'),
  ('john', 'john@example.com', '$2y$10$abcdefghijklmnopqrstuv', 'user');

-- Movies
INSERT INTO movies (title, description, duration_minutes, genre, rating, poster, price, status) VALUES
  ('The Grand Adventure', 'An epic journey across uncharted lands.', 132, 'Adventure', 8.4, 'grand_adventure.jpg', 12.99, 'now_showing'),
  ('Romance in Paris', 'A heartfelt love story set in Paris.', 108, 'Romance', 7.2, 'romance_paris.jpg', 10.99, 'now_showing'),
  ('Space Odyssey 3000', 'A sci-fi thriller beyond the stars.', 145, 'Sci-Fi', 8.9, 'space_odyssey.jpg', 14.99, 'coming_soon');

-- Theaters
INSERT INTO theaters (name, location, total_seats, num_rows, seats_per_row) VALUES
  ('Downtown Cinema 1', 'Downtown', 100, 10, 10),
  ('Uptown ScreenX', 'Uptown', 120, 12, 10);

-- Shows (assumes IDs start from 1 in order of insertion)
INSERT INTO shows (movie_id, theater_id, show_date, show_time, available_seats) VALUES
  (1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', 100),
  (1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '21:00:00', 100),
  (2, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '19:30:00', 120);

-- Seed a small seat map for show 1 (rows A-C, seats 1-5)
INSERT INTO seats (show_id, seat_number, row_number, is_booked)
VALUES
  (1, 'A1', 1, 0), (1, 'A2', 1, 0), (1, 'A3', 1, 0), (1, 'A4', 1, 0), (1, 'A5', 1, 0),
  (1, 'B1', 2, 0), (1, 'B2', 2, 0), (1, 'B3', 2, 0), (1, 'B4', 2, 0), (1, 'B5', 2, 0),
  (1, 'C1', 3, 0), (1, 'C2', 3, 0), (1, 'C3', 3, 0), (1, 'C4', 3, 0), (1, 'C5', 3, 0);

-- Create a booking for show 1 and mark seats
-- Booking by user 'jane' for seats A1, A2
INSERT INTO bookings (user_id, show_id, seats_booked, total_amount, booking_status)
VALUES ((SELECT id FROM users WHERE username = 'jane'), 1, 2, 2 * (SELECT price FROM movies WHERE id = 1), 'confirmed');

-- Link seats to the booking
UPDATE seats SET is_booked = 1, booking_id = LAST_INSERT_ID() WHERE show_id = 1 AND seat_number IN ('A1','A2');

-- Reduce available seats accordingly
UPDATE shows SET available_seats = available_seats - 2 WHERE id = 1;

-- Index hints and useful views
-- Optional: View to list upcoming shows with movie and theater details
DROP VIEW IF EXISTS v_upcoming_shows;
CREATE VIEW v_upcoming_shows AS
SELECT s.id AS show_id,
       m.title AS movie_title,
       t.name AS theater_name,
       t.location,
       s.show_date,
       s.show_time,
       s.available_seats,
       m.price
FROM shows s
JOIN movies m ON m.id = s.movie_id
JOIN theaters t ON t.id = s.theater_id
WHERE (s.show_date > CURDATE())
   OR (s.show_date = CURDATE() AND s.show_time >= CURTIME())
ORDER BY s.show_date, s.show_time;

-- Finished


