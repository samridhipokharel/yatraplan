USE yatraplan;

ALTER TABLE bookings
  ADD COLUMN guide_slug VARCHAR(80) NULL AFTER destination_slug,
  ADD COLUMN guide_name VARCHAR(100) NULL AFTER guide_slug,
  ADD COLUMN guide_daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER guide_name,
  ADD COLUMN guide_total DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER guide_daily_rate,
  ADD COLUMN vehicle_type VARCHAR(24) NULL AFTER guide_total,
  ADD COLUMN first_aid_kit TINYINT(1) NOT NULL DEFAULT 0 AFTER vehicle_type;
