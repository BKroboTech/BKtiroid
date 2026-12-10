-- 0005_labs: lab tests, sessions, results, attachments and weights (v0.5.0, F14–F19)
-- taken_at / measured_at are UTC; local_date is the date in the user's time zone.
-- The original value and unit are always kept; value_normalized is in the test's preferred unit.

CREATE TABLE lab_tests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  code VARCHAR(16) NULL,
  name VARCHAR(80) NULL,
  unit VARCHAR(20) NOT NULL,
  ref_low DECIMAL(14,4) NULL,
  ref_high DECIMAL(14,4) NULL,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lab_tests_user_code (user_id, code),
  CONSTRAINT fk_lab_tests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lab_sessions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  taken_at DATETIME NOT NULL,
  local_date DATE NOT NULL,
  laboratory VARCHAR(120) NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lab_sessions_user_at (user_id, taken_at),
  CONSTRAINT fk_lab_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- comparator: '=' exact, '<' / '>' for results like "<0,2".
CREATE TABLE lab_results (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  test_id INT UNSIGNED NOT NULL,
  comparator CHAR(1) NOT NULL DEFAULT '=',
  value DECIMAL(14,4) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  value_normalized DECIMAL(14,4) NULL,
  ref_low DECIMAL(14,4) NULL,
  ref_high DECIMAL(14,4) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lab_results_test (user_id, test_id),
  CONSTRAINT fk_lab_results_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_lab_results_session FOREIGN KEY (session_id) REFERENCES lab_sessions (id) ON DELETE CASCADE,
  CONSTRAINT fk_lab_results_test FOREIGN KEY (test_id) REFERENCES lab_tests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Files live in storage/uploads under a random name and are served only through PHP.
CREATE TABLE attachments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  session_id INT UNSIGNED NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  original_name VARCHAR(160) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_attachments_stored (stored_name),
  KEY idx_attachments_session (session_id),
  CONSTRAINT fk_attachments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_attachments_session FOREIGN KEY (session_id) REFERENCES lab_sessions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE weights (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  measured_at DATETIME NOT NULL,
  local_date DATE NOT NULL,
  kg DECIMAL(5,1) NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_weights_user_at (user_id, measured_at),
  CONSTRAINT fk_weights_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
