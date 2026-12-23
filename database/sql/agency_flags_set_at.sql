-- Same as migration 2026_12_23_000002. Safe to run more than once (PostgreSQL).
ALTER TABLE user_notify_settings   ADD COLUMN IF NOT EXISTS agency_flags_set_at TIMESTAMP NULL;
ALTER TABLE user_reminder_settings ADD COLUMN IF NOT EXISTS agency_flags_set_at TIMESTAMP NULL;
