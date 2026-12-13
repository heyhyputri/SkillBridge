CREATE TABLE IF NOT EXISTS private_messages (
 message_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sender_id INT UNSIGNED NOT NULL,
 recipient_id INT UNSIGNED NOT NULL,
 message_text TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 read_at DATETIME NULL,
 INDEX idx_message_recipient_read(recipient_id,read_at,created_at),
 INDEX idx_message_sender_recipient(sender_id,recipient_id,created_at),
 FOREIGN KEY(sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY(recipient_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
