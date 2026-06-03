CREATE TABLE IF NOT EXISTS message_attachments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    chat_type ENUM('private', 'group') NOT NULL,
    message_id BIGINT NOT NULL,
    kind ENUM('image', 'document') NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(191) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    size_bytes BIGINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attachments_message (chat_type, message_id),
    KEY idx_attachments_kind_created (kind, created_at)
);
