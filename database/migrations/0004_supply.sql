-- 0004_supply: stock per tablet strength, supplies, pharmacies, prescriptions (v0.4.0, F24–F26)
-- supplied_at is UTC; starts_on / ends_on are local dates. Stock may go negative
-- (doses logged before the user entered a count); the UI then shows "stock unknown".

CREATE TABLE inventory (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  strength_id INT UNSIGNED NOT NULL,
  `count` INT NOT NULL DEFAULT 0,
  warn_limit SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  counted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inventory_strength (strength_id),
  KEY idx_inventory_user (user_id),
  CONSTRAINT fk_inventory_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_inventory_strength FOREIGN KEY (strength_id) REFERENCES medication_strengths (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- dose_ug is a snapshot so the history survives medication changes.
CREATE TABLE supplies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  strength_id INT UNSIGNED NULL,
  medication_name VARCHAR(120) NOT NULL,
  dose_ug SMALLINT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL,
  supplied_at DATETIME NOT NULL,
  pharmacy VARCHAR(120) NULL,
  price DECIMAL(10,2) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_supplies_user_at (user_id, supplied_at),
  CONSTRAINT fk_supplies_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_supplies_strength FOREIGN KEY (strength_id) REFERENCES medication_strengths (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pharmacies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  last_used_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pharmacies_user_name (user_id, name),
  CONSTRAINT fk_pharmacies_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prescriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  number VARCHAR(64) NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_prescriptions_user_end (user_id, ends_on),
  CONSTRAINT fk_prescriptions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
