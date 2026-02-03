-- Migration: alter_location_rates_add_is_archived_05.sql
-- Adds a soft-delete flag to location_rates so records can be archived.

ALTER TABLE location_rates
  ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER daily_rate,
  ADD INDEX idx_location_rates_archived (is_archived, location_name);