CREATE DATABASE IF NOT EXISTS yatraplan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE yatraplan;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS guide_inventory (
  guide_slug VARCHAR(80) NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (guide_slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicle_inventory (
  vehicle_type VARCHAR(24) NOT NULL,
  seat_capacity TINYINT UNSIGNED NOT NULL,
  total_units SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (vehicle_type)
) ENGINE=InnoDB;

INSERT IGNORE INTO guide_inventory (guide_slug) VALUES
  ('tashi-sherpa'), ('maya-gurung'), ('kiran-tamang'), ('nima-lama');

INSERT IGNORE INTO vehicle_inventory (vehicle_type, seat_capacity, total_units) VALUES
  ('Sumo', 7, 1), ('Bus', 30, 1), ('Bike', 1, 1), ('Car', 4, 1);

CREATE TABLE IF NOT EXISTS trips (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  destination_slug VARCHAR(80) NOT NULL,
  trip_name VARCHAR(150) NOT NULL,
  start_date DATE NULL,
  days TINYINT UNSIGNED NOT NULL,
  travelers TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_trips_user_created (user_id, created_at),
  CONSTRAINT fk_trips_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  message TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'New',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS content_overrides (
  content_type VARCHAR(24) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  content_json LONGTEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (content_type, slug)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  destination_slug VARCHAR(80) NOT NULL,
  guide_slug VARCHAR(80) NULL,
  guide_name VARCHAR(100) NULL,
  guide_daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  guide_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  vehicle_type VARCHAR(24) NULL,
  vehicle_units_reserved SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  first_aid_kit TINYINT(1) NOT NULL DEFAULT 0,
  guest_name VARCHAR(100) NOT NULL,
  guest_email VARCHAR(190) NOT NULL,
  guest_phone VARCHAR(30) NULL,
  start_date DATE NOT NULL,
  days TINYINT UNSIGNED NOT NULL,
  travelers TINYINT UNSIGNED NOT NULL DEFAULT 1,
  estimated_total DECIMAL(12,2) NOT NULL,
  message TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Requested',
  payment_method VARCHAR(24) NULL,
  payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_created (created_at),
  KEY idx_bookings_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id INT UNSIGNED NOT NULL,
  provider VARCHAR(24) NOT NULL,
  order_reference VARCHAR(80) NOT NULL,
  provider_reference VARCHAR(120) NULL,
  amount_npr DECIMAL(12,2) NOT NULL,
  amount_paisa BIGINT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Initiating',
  gateway_transaction_id VARCHAR(120) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_payments_order (order_reference),
  UNIQUE KEY uq_booking_payments_provider_ref (provider, provider_reference),
  KEY idx_booking_payments_booking (booking_id, created_at),
  KEY idx_booking_payments_status (status),
  CONSTRAINT fk_booking_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gear_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_slug VARCHAR(80) NOT NULL,
  item_name VARCHAR(120) NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  customer_email VARCHAR(190) NOT NULL,
  customer_phone VARCHAR(30) NULL,
  quantity TINYINT UNSIGNED NOT NULL DEFAULT 1,
  message VARCHAR(1000) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Requested',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gear_requests_created (created_at),
  KEY idx_gear_requests_status (status)
) ENGINE=InnoDB;