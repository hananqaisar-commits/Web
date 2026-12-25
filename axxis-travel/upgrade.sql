-- Add review, admin rate-limit and package option tables to an existing database.
CREATE TABLE IF NOT EXISTS reviews (
  lead_id INT PRIMARY KEY,
  body VARCHAR(1200) NOT NULL,
  published_at DATETIME DEFAULT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lead_id) REFERENCES leads(id),
  INDEX (published_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  bucket CHAR(64) PRIMARY KEY,
  started INT UNSIGNED NOT NULL,
  attempts INT UNSIGNED NOT NULL,
  INDEX (started)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS package_options (
  package_id INT PRIMARY KEY,
  hotel_stars TINYINT UNSIGNED NULL,
  party_size TINYINT UNSIGNED NULL,
  photo VARCHAR(40) NULL,
  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- A lead and its staff notification are committed together. No message body is stored here.
CREATE TABLE IF NOT EXISTS enquiry_outbox (
  lead_id INT PRIMARY KEY,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  available_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at TIMESTAMP NULL DEFAULT NULL,
  INDEX due (sent_at,available_at),
  FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB;
