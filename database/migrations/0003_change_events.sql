-- 0003_change_events: dose plan / medication change timeline (v0.3.0, F23)
-- old_value / new_value hold language-neutral JSON, rendered with the user's language.

CREATE TABLE change_events (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(16) NOT NULL,
  event_date DATE NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_change_events_user_date (user_id, event_date),
  CONSTRAINT fk_change_events_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
