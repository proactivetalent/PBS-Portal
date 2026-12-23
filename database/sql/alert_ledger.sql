-- Alert ledger (PostgreSQL). Same as migration 2026_12_23_000001.
-- Creates two NEW tables only. Safe to run more than once.

CREATE TABLE IF NOT EXISTS alert_events (
    id                   BIGSERIAL PRIMARY KEY,
    dataset              VARCHAR(191) NOT NULL,
    dataset_label        VARCHAR(120) NOT NULL,
    agency               VARCHAR(40),
    flag                 VARCHAR(20),
    record_key           VARCHAR(191) NOT NULL,
    change_type          VARCHAR(10)  NOT NULL,
    bin                  VARCHAR(20),
    bbl                  VARCHAR(20),
    record_date          DATE,
    severity             VARCHAR(10)  NOT NULL DEFAULT 'normal',
    summary              TEXT,
    changes              JSON,
    dedupe_key           VARCHAR(64)  NOT NULL UNIQUE,
    status               VARCHAR(12)  NOT NULL DEFAULT 'pending',
    suppress_reason      VARCHAR(40),
    instant_processed_at TIMESTAMP NULL,
    digest_processed_at  TIMESTAMP NULL,
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL
);
CREATE INDEX IF NOT EXISTS alert_events_status_created_at_index ON alert_events (status, created_at);
CREATE INDEX IF NOT EXISTS alert_events_bin_index ON alert_events (bin);
CREATE INDEX IF NOT EXISTS alert_events_bbl_index ON alert_events (bbl);

CREATE TABLE IF NOT EXISTS alert_deliveries (
    id             BIGSERIAL PRIMARY KEY,
    alert_event_id BIGINT      NOT NULL,
    user_id        BIGINT      NOT NULL,
    batch_id       UUID        NOT NULL,
    channel        VARCHAR(10) NOT NULL,
    status         VARCHAR(10) NOT NULL,
    reason         VARCHAR(60),
    sent_at        TIMESTAMP NULL,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,
    CONSTRAINT alert_deliveries_alert_event_id_user_id_unique UNIQUE (alert_event_id, user_id)
);
CREATE INDEX IF NOT EXISTS alert_deliveries_user_id_created_at_index ON alert_deliveries (user_id, created_at);
