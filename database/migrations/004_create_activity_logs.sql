-- Migration: create_activity_logs_04.sql
-- Purpose: Central activity log for non-repudiation and auditing.
-- Tracks who did what, to which entity, when, and from where.

CREATE TABLE IF NOT EXISTS activity_logs (
  activity_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,

  -- Reference to users table (may be NULL for system actions)
  user_id INT(10) UNSIGNED DEFAULT NULL,

  -- Denormalized identity snapshot for non-repudiation
  actor_full_name VARCHAR(150) NOT NULL,
  actor_email VARCHAR(255) NOT NULL,

  -- High-level action type
  action ENUM('add','edit','delete','login','logout','other') NOT NULL,

  -- What the action was performed on
  entity_type VARCHAR(100) NOT NULL,   -- e.g. 'location_rates', 'users', 'payroll_run'
  entity_id   VARCHAR(100) DEFAULT NULL, -- primary key or business key of the target record

  -- Human-readable description of the activity
  description TEXT DEFAULT NULL,

  -- Context for security/audit
  ip_address VARCHAR(45) DEFAULT NULL, -- supports IPv4 / IPv6
  user_agent VARCHAR(255) DEFAULT NULL,

  -- When the action happened
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (activity_id),
  KEY idx_user_created (user_id, created_at),
  KEY idx_entity (entity_type, entity_id),

  CONSTRAINT fk_activity_logs_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;