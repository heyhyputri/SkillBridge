-- Migrasi untuk database SkillBridge yang SUDAH ada (login ala PoliSoccer).
-- JALANKAN SEKALI di phpMyAdmin pada database skillbridge. Instalasi baru tidak perlu (sudah ada di skillbridge.sql).
-- Database ini harus sudah memiliki tabel verification_codes (lihat verification_codes.sql).

ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(40) NULL AFTER email;
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS uq_users_username (username);

CREATE TABLE IF NOT EXISTS registration_codes (
 email VARCHAR(150) NOT NULL PRIMARY KEY,
 code_hash CHAR(64) NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 requested_at BIGINT UNSIGNED NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
