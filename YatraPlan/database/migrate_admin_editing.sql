USE yatraplan;

ALTER TABLE contact_messages
  ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'New';

CREATE TABLE IF NOT EXISTS content_overrides (
  content_type VARCHAR(24) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  content_json LONGTEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (content_type, slug)
) ENGINE=InnoDB;
