CREATE TABLE packages (id INT AUTO_INCREMENT PRIMARY KEY,title VARCHAR(255) NOT NULL,category VARCHAR(80) NOT NULL,airport VARCHAR(100) NOT NULL,price DECIMAL(10,2) NOT NULL,nights INT NOT NULL,details TEXT NOT NULL) CHARACTER SET utf8mb4;
CREATE TABLE leads (id INT AUTO_INCREMENT PRIMARY KEY,ref VARCHAR(32) NOT NULL UNIQUE,name VARCHAR(255) NOT NULL,email VARCHAR(255) NOT NULL,phone VARCHAR(80),details TEXT,status VARCHAR(40) DEFAULT 'New',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4;
-- Run once against an existing installation, after a backup. No seed data.
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB CHARACTER SET utf8mb4;

-- Guests stay guests. Never infer ownership from an unverified email address.
CREATE TABLE IF NOT EXISTS customer_leads (
  lead_id INT PRIMARY KEY,
  customer_id INT NOT NULL,
  FOREIGN KEY (lead_id) REFERENCES leads(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  lead_id INT PRIMARY KEY,
  body VARCHAR(1200) NOT NULL,
  published_at DATETIME DEFAULT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lead_id) REFERENCES customer_leads(lead_id),
  INDEX (published_at)
) ENGINE=InnoDB CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  bucket CHAR(64) PRIMARY KEY,
  started INT UNSIGNED NOT NULL,
  attempts INT UNSIGNED NOT NULL,
  INDEX (started)
) ENGINE=InnoDB;
