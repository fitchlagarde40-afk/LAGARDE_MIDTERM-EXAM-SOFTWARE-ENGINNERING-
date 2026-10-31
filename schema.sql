CREATE DATABASE IF NOT EXISTS pastry_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pastry_inventory;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  address VARCHAR(255) NULL,
  age TINYINT UNSIGNED NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6))
) ENGINE=InnoDB;

-- Parent: each pastry can have many ingredients.
CREATE TABLE IF NOT EXISTS pastries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  description TEXT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
  added_by BIGINT UNSIGNED NOT NULL,
  updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
  updated_by BIGINT UNSIGNED NOT NULL,
  CONSTRAINT fk_pastry_created FOREIGN KEY (added_by) REFERENCES users(id),
  CONSTRAINT fk_pastry_updated FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Child: each ingredient belongs to one pastry.
CREATE TABLE IF NOT EXISTS ingredients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pastry_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
  unit VARCHAR(30) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
  added_by BIGINT UNSIGNED NOT NULL,
  updated_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
  updated_by BIGINT UNSIGNED NOT NULL,
  CONSTRAINT fk_ingredient_pastry FOREIGN KEY (pastry_id) REFERENCES pastries(id) ON DELETE CASCADE,
  CONSTRAINT fk_ingredient_created FOREIGN KEY (added_by) REFERENCES users(id),
  CONSTRAINT fk_ingredient_updated FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- Immutable history, including deleted records. Parent deletions also log affected children.
CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('pastry','ingredient') NOT NULL,
  record_id BIGINT UNSIGNED NOT NULL,
  operation ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  record_label VARCHAR(255) NOT NULL,
  performed_by BIGINT UNSIGNED NOT NULL,
  performed_at DATETIME(6) NOT NULL DEFAULT (UTC_TIMESTAMP(6)),
  CONSTRAINT fk_audit_user FOREIGN KEY (performed_by) REFERENCES users(id)
) ENGINE=InnoDB;
