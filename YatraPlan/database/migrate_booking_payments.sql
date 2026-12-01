USE yatraplan;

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
