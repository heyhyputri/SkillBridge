-- Migrasi untuk database yang SUDAH ada. Instalasi baru tidak perlu (sudah ada di skillbridge.sql).
-- JALANKAN SEKALI SAJA pada database skillbridge (MariaDB bawaan XAMPP).

ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL AFTER email;

CREATE TABLE IF NOT EXISTS verification_codes (
 user_id INT UNSIGNED NOT NULL,
 purpose ENUM('verify','reset') NOT NULL,
 code_hash CHAR(64) NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 requested_at BIGINT UNSIGNED NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(user_id,purpose),
 CONSTRAINT fk_verification_code_user FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun yang sudah ada dianggap terverifikasi agar tidak terkunci.
UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL;

-- Tabel lama (opsional dibersihkan):
DROP TABLE IF EXISTS email_verifications;
DROP TABLE IF EXISTS password_resets;
