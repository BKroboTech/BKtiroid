-- 0002_medication_doses: medication, tablet strengths, dose plans and dose logs (v0.2.0, F01–F04, F12, F20–F21)
-- All timestamps are UTC; local_date / effective_from / started_on are dates in the user's time zone.

CREATE TABLE medications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  catalog_id VARCHAR(64) NULL,
  name VARCHAR(120) NOT NULL,
  ingredient VARCHAR(64) NULL,
  started_on DATE NOT NULL,
  ended_on DATE NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_medications_user (user_id, ended_on),
  CONSTRAINT fk_medications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medication_strengths (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  medication_id INT UNSIGNED NOT NULL,
  strength_ug SMALLINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  is_custom TINYINT(1) NOT NULL DEFAULT 0,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_strengths_medication_ug (medication_id, strength_ug),
  CONSTRAINT fk_strengths_medication FOREIGN KEY (medication_id) REFERENCES medications (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- plan JSON (daily): {"target_ug":200,"tablets":[{"strength_id":3,"ug":150,"qty":1},{"strength_id":1,"ug":50,"qty":1}]}
CREATE TABLE dose_plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  medication_id INT UNSIGNED NULL,
  effective_from DATE NOT NULL,
  plan_type VARCHAR(16) NOT NULL DEFAULT 'daily',
  plan TEXT NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dose_plans_user_from (user_id, effective_from),
  CONSTRAINT fk_dose_plans_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_dose_plans_medication FOREIGN KEY (medication_id) REFERENCES medications (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- dose_ug is a snapshot of the tablet strength so history survives medication changes.
CREATE TABLE dose_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  medication_id INT UNSIGNED NULL,
  strength_id INT UNSIGNED NULL,
  dose_ug SMALLINT UNSIGNED NOT NULL,
  quantity TINYINT UNSIGNED NOT NULL DEFAULT 1,
  local_date DATE NOT NULL,
  taken_at DATETIME NOT NULL,
  source VARCHAR(10) NOT NULL DEFAULT 'tap',
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_dose_logs_user_date (user_id, local_date),
  CONSTRAINT fk_dose_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_dose_logs_medication FOREIGN KEY (medication_id) REFERENCES medications (id) ON DELETE SET NULL,
  CONSTRAINT fk_dose_logs_strength FOREIGN KEY (strength_id) REFERENCES medication_strengths (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
