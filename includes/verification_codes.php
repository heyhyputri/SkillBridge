<?php
declare(strict_types=1);

const CODE_DIGITS = 6;          // panjang kode
const CODE_TTL = 600;           // masa berlaku: 10 menit
const CODE_MAX_ATTEMPTS = 5;    // maksimal salah ketik sebelum kode dikunci
const CODE_RESEND_SECONDS = 60; // jeda minta kode baru

function normalize_code(mixed $value): string
{
    return preg_replace('/\D/', '', is_string($value) ? $value : '') ?? '';
}

function code_hash(int $userId, string $purpose, string $code): string
{
    return hash('sha256', $userId . '|' . $purpose . '|' . $code);
}

function code_recently_requested(PDO $pdo, int $userId, string $purpose): bool
{
    $q = $pdo->prepare('SELECT requested_at FROM verification_codes WHERE user_id = ? AND purpose = ? LIMIT 1');
    $q->execute([$userId, $purpose]);
    $last = $q->fetchColumn();
    return $last !== false && (int)$last > time() - CODE_RESEND_SECONDS;
}

/** Sisa detik sebelum kode baru boleh diminta lagi untuk akun yang sudah ada. */
function code_resend_wait(PDO $pdo, int $userId, string $purpose): int
{
    $q = $pdo->prepare('SELECT requested_at FROM verification_codes WHERE user_id = ? AND purpose = ? LIMIT 1');
    $q->execute([$userId, $purpose]);
    $last = $q->fetchColumn();
    return $last === false ? 0 : max(0, (int)$last + CODE_RESEND_SECONDS - time());
}

/** Kode pendaftaran: dikirim ke email SEBELUM akun dibuat, sehingga disimpan per email. */
function registration_code_hash(string $email, string $code): string
{
    return hash('sha256', strtolower($email) . '|register|' . $code);
}

function registration_resend_wait(PDO $pdo, string $email): int
{
    $q = $pdo->prepare('SELECT requested_at FROM registration_codes WHERE email = ? LIMIT 1');
    $q->execute([strtolower($email)]);
    $last = $q->fetchColumn();
    return $last === false ? 0 : max(0, (int)$last + CODE_RESEND_SECONDS - time());
}

function issue_registration_code(PDO $pdo, string $email): void
{
    $email = strtolower($email);
    $code = sprintf('%0' . CODE_DIGITS . 'd', random_int(0, 10 ** CODE_DIGITS - 1));
    $now = time();
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare(
            'INSERT INTO registration_codes (email, code_hash, expires_at, requested_at, attempts)
             VALUES (?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), expires_at = VALUES(expires_at), requested_at = VALUES(requested_at), attempts = 0'
        );
        $q->execute([$email, registration_code_hash($email, $code), $now + CODE_TTL, $now]);
        deliver_code($email, 'register', $code);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** @return string 'ok' | 'invalid' | 'expired' | 'locked' */
function check_registration_code(PDO $pdo, string $email, string $code): string
{
    $email = strtolower($email);
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT code_hash, expires_at, attempts FROM registration_codes WHERE email = ? FOR UPDATE');
    $q->execute([$email]);
    $row = $q->fetch();

    if (!$row || (int)$row['expires_at'] < time()) {
        if ($row) {
            $pdo->prepare('DELETE FROM registration_codes WHERE email = ?')->execute([$email]);
        }
        $result = 'expired';
    } elseif ((int)$row['attempts'] >= CODE_MAX_ATTEMPTS) {
        $result = 'locked';
    } elseif (hash_equals($row['code_hash'], registration_code_hash($email, $code))) {
        $pdo->prepare('DELETE FROM registration_codes WHERE email = ?')->execute([$email]);
        $result = 'ok';
    } else {
        $pdo->prepare('UPDATE registration_codes SET attempts = attempts + 1 WHERE email = ?')->execute([$email]);
        $result = ((int)$row['attempts'] + 1 >= CODE_MAX_ATTEMPTS) ? 'locked' : 'invalid';
    }

    $pdo->commit();
    return $result;
}

/** Membuat kode baru (menggantikan kode lama) lalu "mengirimnya". */
function issue_code(PDO $pdo, int $userId, string $purpose, string $email): void
{
    $code = sprintf('%0' . CODE_DIGITS . 'd', random_int(0, 10 ** CODE_DIGITS - 1));
    $now = time();
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare(
            'INSERT INTO verification_codes (user_id, purpose, code_hash, expires_at, requested_at, attempts)
             VALUES (?, ?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), expires_at = VALUES(expires_at), requested_at = VALUES(requested_at), attempts = 0'
        );
        $q->execute([$userId, $purpose, code_hash($userId, $purpose, $code), $now + CODE_TTL, $now]);
        deliver_code($email, $purpose, $code);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Penyampaian kode. Saat ini HANYA mode pengembangan: kode ditampilkan di layar dan dicatat di log.
 * Untuk produksi, ganti bagian ini dengan pengiriman email (lihat includes/mailer.php).
 */
function deliver_code(string $email, string $purpose, string $code): void
{
    $label = $purpose === 'reset' ? 'reset password' : 'verifikasi email';
    $subject = $purpose === 'reset' ? 'Kode pemulihan akun SkillBridge' : 'Kode verifikasi email SkillBridge';
    $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:28px;color:#17372b">'
        . '<div style="font-size:22px;font-weight:700;color:#087f5b">SkillBridge</div>'
        . '<h2 style="margin:24px 0 8px">Kode ' . $label . '</h2>'
        . '<p>Gunakan kode berikut untuk melanjutkan proses pada akun SkillBridge Anda.</p>'
        . '<div style="font-size:32px;letter-spacing:8px;font-weight:700;background:#eef8f1;padding:18px;text-align:center;border-radius:12px">' . $safeCode . '</div>'
        . '<p>Kode berlaku selama ' . (int)(CODE_TTL / 60) . ' menit dan hanya dapat digunakan satu kali.</p>'
        . '<p style="color:#718078;font-size:13px">Jika Anda tidak meminta kode ini, abaikan email ini. Jangan bagikan kode kepada siapa pun.</p>'
        . '</div>';
    $plain = "Kode {$label} SkillBridge: {$code}\nBerlaku " . (int)(CODE_TTL / 60) . " menit. Jangan bagikan kode ini.";

    // Jika SMTP tersedia, kode dikirim ke email. Mode layar hanya untuk localhost/pengembangan.
    if (is_file(__DIR__ . '/../config/mail.local.php') || getenv('MAIL_HOST') !== false) {
        require_once __DIR__ . '/mailer.php';
        send_app_mail($email, '', $subject, $html, $plain);
        return;
    }
    if (defined('DEV_SHOW_CODE') && DEV_SHOW_CODE) {
        error_log("SkillBridge [DEV] kode {$label} untuk {$email}: {$code}");
        flash('warning', "Mode lokal: email belum dikonfigurasi. Kode {$label} Anda adalah {$code}. Kode berlaku " . (int)(CODE_TTL / 60) . ' menit.');
        return;
    }
    throw new RuntimeException('Layanan email belum dikonfigurasi. Hubungi pengelola SkillBridge.');
}

/** @return string 'ok' | 'invalid' | 'expired' | 'locked' */
function check_code(PDO $pdo, int $userId, string $purpose, string $code): string
{
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT code_hash, expires_at, attempts FROM verification_codes WHERE user_id = ? AND purpose = ? FOR UPDATE');
    $q->execute([$userId, $purpose]);
    $row = $q->fetch();

    if (!$row || (int)$row['expires_at'] < time()) {
        if ($row) {
            $pdo->prepare('DELETE FROM verification_codes WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose]);
        }
        $result = 'expired';
    } elseif ((int)$row['attempts'] >= CODE_MAX_ATTEMPTS) {
        $result = 'locked';
    } elseif (hash_equals($row['code_hash'], code_hash($userId, $purpose, $code))) {
        $pdo->prepare('DELETE FROM verification_codes WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose]);
        $result = 'ok';
    } else {
        $pdo->prepare('UPDATE verification_codes SET attempts = attempts + 1 WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose]);
        $result = ((int)$row['attempts'] + 1 >= CODE_MAX_ATTEMPTS) ? 'locked' : 'invalid';
    }

    $pdo->commit();
    return $result;
}

function code_error_message(string $result): string
{
    return match ($result) {
        'locked' => 'Terlalu banyak kode salah. Minta kode baru.',
        'expired' => 'Kode kedaluwarsa atau belum diminta. Minta kode baru.',
        default => 'Kode salah. Periksa kembali dan coba lagi.',
    };
}
