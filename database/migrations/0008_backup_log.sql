-- 0008_backup_log: backup history (v0.8.0, F31–F32)
-- kind: export | import | safety | monthly | csv. ref: e.g. the month of a monthly backup ("2026-11").

CREATE TABLE backup_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  kind VARCHAR(16) NOT NULL,
  ref VARCHAR(16) NULL,
  status VARCHAR(8) NOT NULL,
  detail VARCHAR(255) NULL,
  size INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_backup_log_user (user_id, kind, created_at),
  CONSTRAINT fk_backup_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
