ALTER TABLE product_features
    ADD COLUMN stock_count INT NOT NULL DEFAULT 0,
    ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE;

ALTER TABLE recommendations
    ADD COLUMN anonymous_id VARCHAR(36) NULL,
    ADD COLUMN context JSON NULL;

CREATE INDEX ix_recommendations_anonymous_id
    ON recommendations (anonymous_id);

CREATE TABLE interaction_events (
    event_id VARCHAR(36) NOT NULL PRIMARY KEY,
    event_type VARCHAR(100) NOT NULL,
    user_id BIGINT NULL,
    session_id VARCHAR(128) NULL,
    anonymous_id VARCHAR(36) NULL,
    payload JSON NOT NULL,
    occurred_at DATETIME NOT NULL,
    received_at DATETIME NOT NULL,
    INDEX ix_interaction_events_event_type (event_type),
    INDEX ix_interaction_events_user_id (user_id),
    INDEX ix_interaction_events_session_id (session_id),
    INDEX ix_interaction_events_anonymous_id (anonymous_id),
    INDEX ix_interaction_events_occurred_at (occurred_at)
);
