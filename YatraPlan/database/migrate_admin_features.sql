USE yatraplan;

ALTER TABLE users
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_admin;

ALTER TABLE bookings
  ADD COLUMN vehicle_units_reserved SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER vehicle_type;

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
