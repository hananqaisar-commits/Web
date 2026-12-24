-- Add the review and admin rate-limit tables to an existing starter database.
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
