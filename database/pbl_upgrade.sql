-- Jalankan satu kali pada database SkillBridge yang sudah ada.
CREATE TABLE IF NOT EXISTS user_follows (
  follow_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  follower_id INT UNSIGNED NOT NULL,
  followed_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_follow(follower_id, followed_id),
  CONSTRAINT fk_follow_follower FOREIGN KEY(follower_id) REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_follow_followed FOREIGN KEY(followed_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_community_posts_created ON community_posts(created_at);
