USE yatraplan;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  destination_slug VARCHAR(80) NOT NULL,
  guide_slug VARCHAR(80) NULL,
  guide_name VARCHAR(100) NULL,
  guide_daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
  guide_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  vehicle_type VARCHAR(24) NULL,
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
