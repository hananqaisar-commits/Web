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
