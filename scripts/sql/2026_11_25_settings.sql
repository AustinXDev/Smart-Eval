-- Settings page (Settings > Evaluation / Security).
--
-- One row per setting an administrator has changed. Settings that have no
-- row use the default in app/config/settings.php, so the app behaves exactly
-- as before until someone saves a value. Secrets (SMTP password, API keys,
-- APP_KEY, backup key) stay in .env and are never stored here.

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(100) NOT NULL,
  setting_value TEXT         NOT NULL,
  updated_by    INT          NULL,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
