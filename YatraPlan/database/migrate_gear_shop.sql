USE yatraplan;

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
