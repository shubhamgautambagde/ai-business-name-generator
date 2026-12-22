-- AI Business Name Generator — MySQL 8 / InnoDB / utf8mb4
-- Clean install. Forward changes go in database/migrations/ (see README).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  plan ENUM('free','premium') NOT NULL DEFAULT 'free',
  created_at DATETIME NOT NULL,
  INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_prt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_prt_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS naming_briefs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,           -- 'u<id>' account or 'g<hash>' guest session
  user_id BIGINT UNSIGNED NULL,
  industry VARCHAR(40) NOT NULL,
  keywords VARCHAR(255) NOT NULL DEFAULT '',
  style VARCHAR(30) NOT NULL,
  tone VARCHAR(30) NOT NULL DEFAULT 'friendly',
  length_pref VARCHAR(10) NOT NULL DEFAULT 'any',
  seed INT NOT NULL DEFAULT 0,
  source VARCHAR(80) NOT NULL DEFAULT 'built-in generator',
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_brief_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_brief_owner (owner_key, id),
  INDEX idx_brief_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS name_suggestions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  brief_id BIGINT UNSIGNED NOT NULL,
  owner_key VARCHAR(64) NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  style VARCHAR(30) NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  rationale VARCHAR(255) NOT NULL DEFAULT '',
  tagline VARCHAR(160) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_sug_brief FOREIGN KEY (brief_id) REFERENCES naming_briefs(id) ON DELETE CASCADE,
  INDEX idx_sug_brief (brief_id, score),
  INDEX idx_sug_owner (owner_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS shortlists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,
  title VARCHAR(120) NOT NULL DEFAULT 'My shortlist',
  created_at DATETIME NOT NULL,
  INDEX idx_shortlist_owner (owner_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS shortlisted_names (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shortlist_id BIGINT UNSIGNED NOT NULL,
  suggestion_id BIGINT UNSIGNED NOT NULL,
  owner_key VARCHAR(64) NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_shortlisted (owner_key, suggestion_id),
  CONSTRAINT fk_sn_list FOREIGN KEY (shortlist_id) REFERENCES shortlists(id) ON DELETE CASCADE,
  CONSTRAINT fk_sn_sug FOREIGN KEY (suggestion_id) REFERENCES name_suggestions(id) ON DELETE CASCADE,
  INDEX idx_sn_owner (owner_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS domain_checks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,
  suggestion_id BIGINT UNSIGNED NULL,
  domain VARCHAR(255) NOT NULL,
  status ENUM('registered','likely_available','unknown','invalid') NOT NULL,
  message VARCHAR(500) NOT NULL DEFAULT '',
  checked_at DATETIME NOT NULL,
  CONSTRAINT fk_dc_sug FOREIGN KEY (suggestion_id) REFERENCES name_suggestions(id) ON DELETE SET NULL,
  INDEX idx_dc_owner (owner_key, checked_at),
  INDEX idx_dc_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,
  format ENUM('csv','html') NOT NULL,
  item_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  INDEX idx_report_owner (owner_key, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS usage_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  event_type VARCHAR(30) NOT NULL,
  event_date DATE NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_usage_limit (event_type, event_date, owner_key),
  INDEX idx_usage_ip (event_type, event_date, ip_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value VARCHAR(500) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_key VARCHAR(64) NOT NULL,
  action VARCHAR(80) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  ip_hash CHAR(64) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  INDEX idx_audit_created (created_at),
  INDEX idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Omitted on purpose for this MVP (add via migration when needed):
-- workspaces/roles-permissions tables (single-owner model + users.role),
-- plans/subscriptions/payment_transactions/webhook_events (no gateway chosen;
-- plan lives on users.plan, prices in config), notifications, job_queue
-- (no background jobs; RDAP/AI calls are synchronous with timeouts).
