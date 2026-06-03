CREATE TABLE IF NOT EXISTS schema_migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    migration_name VARCHAR(255) NOT NULL UNIQUE,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users
    ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN blocked_at DATETIME NULL,
    ADD COLUMN blocked_reason VARCHAR(255) NULL,
    ADD COLUMN blocked_by_user_id INT NULL;

ALTER TABLE private_messages
    ADD COLUMN message_ciphertext TEXT NULL,
    ADD COLUMN message_nonce VARCHAR(128) NULL,
    ADD COLUMN message_tag VARCHAR(128) NULL,
    ADD COLUMN message_key_version VARCHAR(32) NULL;

ALTER TABLE group_messages
    ADD COLUMN message_ciphertext TEXT NULL,
    ADD COLUMN message_nonce VARCHAR(128) NULL,
    ADD COLUMN message_tag VARCHAR(128) NULL,
    ADD COLUMN message_key_version VARCHAR(32) NULL;

CREATE TABLE IF NOT EXISTS message_reports (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    chat_type ENUM('private', 'group') NOT NULL,
    message_id BIGINT NOT NULL,
    reported_user_id INT NOT NULL,
    reporter_user_id INT NOT NULL,
    reason_code VARCHAR(64) NOT NULL,
    reason_text VARCHAR(500) NULL,
    status ENUM('open', 'resolved_blocked', 'resolved_dismissed') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by INT NULL,
    UNIQUE KEY uniq_report_per_user (chat_type, message_id, reporter_user_id),
    KEY idx_reports_status_created (status, created_at),
    KEY idx_reports_reported_user (reported_user_id),
    KEY idx_reports_message (chat_type, message_id)
);

CREATE TABLE IF NOT EXISTS admin_audit_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NOT NULL,
    target_user_id INT NULL,
    action_type VARCHAR(64) NOT NULL,
    action_payload TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_actor_created (actor_user_id, created_at),
    KEY idx_audit_target_created (target_user_id, created_at)
);

CREATE INDEX idx_users_blocked ON users (is_blocked, blocked_at);
CREATE INDEX idx_users_admin ON users (is_admin);
