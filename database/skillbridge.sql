CREATE DATABASE IF NOT EXISTS skillbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillbridge;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS registration_codes, verification_codes, private_messages, user_follows, audit_logs, reports, notifications, community_posts, community_members, communities, likes, comments, post_files, posts, post_categories, user_skills, skills, student_profiles, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
 user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 username VARCHAR(40) NULL UNIQUE,
 email_verified_at DATETIME NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('student','admin') NOT NULL DEFAULT 'student',
 status ENUM('active','suspended') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
 audit_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_id INT UNSIGNED NULL,
 action VARCHAR(80) NOT NULL,
 entity_type VARCHAR(50) NOT NULL,
 entity_id BIGINT UNSIGNED NULL,
 details VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit_created(created_at),
 INDEX idx_audit_entity(entity_type,entity_id),
 FOREIGN KEY(actor_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE verification_codes (
 user_id INT UNSIGNED NOT NULL,
 purpose ENUM('verify','reset') NOT NULL,
 code_hash CHAR(64) NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 requested_at BIGINT UNSIGNED NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(user_id,purpose),
 CONSTRAINT fk_verification_code_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE registration_codes (
 email VARCHAR(150) NOT NULL PRIMARY KEY,
 code_hash CHAR(64) NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 requested_at BIGINT UNSIGNED NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE user_follows (
 follow_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 follower_id INT UNSIGNED NOT NULL,
 followed_id INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_follow(follower_id,followed_id),
 FOREIGN KEY(follower_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY(followed_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE private_messages (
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

CREATE TABLE student_profiles (
 profile_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL UNIQUE,
 nim VARCHAR(30) NOT NULL UNIQUE,
 program_studi VARCHAR(120) NOT NULL,
 angkatan YEAR NOT NULL,
 bio TEXT NULL,
 foto VARCHAR(255) NULL,
 CONSTRAINT fk_profile_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE skills (
 skill_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 skill_name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE user_skills (
 user_skill_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 skill_id INT UNSIGNED NOT NULL,
 proficiency ENUM('Pemula','Menengah','Mahir') DEFAULT 'Menengah',
 UNIQUE KEY uq_user_skill(user_id,skill_id),
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY(skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE post_categories (
 category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE posts (
 post_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 category_id INT UNSIGNED NULL,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY(category_id) REFERENCES post_categories(category_id) ON DELETE SET NULL,
 INDEX idx_posts_created(created_at)
) ENGINE=InnoDB;

CREATE TABLE post_files (
 file_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id INT UNSIGNED NOT NULL,
 file_name VARCHAR(255) NOT NULL,
 file_path VARCHAR(255) NOT NULL,
 file_type VARCHAR(40) NOT NULL,
 FOREIGN KEY(post_id) REFERENCES posts(post_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comments (
 comment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 comment_text TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE likes (
 like_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 post_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_like(post_id,user_id),
 FOREIGN KEY(post_id) REFERENCES posts(post_id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE communities (
 community_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 creator_id INT UNSIGNED NOT NULL,
 community_name VARCHAR(150) NOT NULL,
 description TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(creator_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE community_members (
 member_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 community_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 member_role ENUM('owner','member') NOT NULL DEFAULT 'member',
 joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_community_member(community_id,user_id),
 FOREIGN KEY(community_id) REFERENCES communities(community_id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE community_posts (
 discussion_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 community_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL,
 content TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(community_id) REFERENCES communities(community_id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
 notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 message VARCHAR(255) NOT NULL,
 is_read BOOLEAN NOT NULL DEFAULT FALSE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reports (
 report_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporter_id INT UNSIGNED NOT NULL,
 post_id INT UNSIGNED NOT NULL,
 reason TEXT NOT NULL,
 status ENUM('pending','reviewed','rejected') DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY(post_id) REFERENCES posts(post_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO post_categories(category_name) VALUES
('Proyek'),('Artikel'),('Penelitian'),('Desain'),('Teknologi'),('Kegiatan Akademik');
INSERT INTO skills(skill_name) VALUES
('PHP'),('JavaScript'),('UI/UX Design'),('Database'),('Public Speaking'),('Graphic Design');
