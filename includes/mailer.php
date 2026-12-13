<?php
declare(strict_types=1);

/**
 * Pengiriman email SMTP nyata melalui PHPMailer.
 * Pengaturan dibaca dari config/mail.local.php (tidak ikut di-commit).
 */

function mail_settings(): array
{
    $configPath = __DIR__ . '/../config/mail.local.php';
    if (is_file($configPath)) {
        $settings = require $configPath;
        if (!is_array($settings)) {
            throw new RuntimeException('Konfigurasi SMTP tidak valid.');
        }
    } else {
        $settings = [
            'host' => getenv('MAIL_HOST') ?: '',
            'port' => getenv('MAIL_PORT') ?: '',
            'username' => getenv('MAIL_USERNAME') ?: '',
            'password' => getenv('MAIL_PASSWORD') ?: '',
            'encryption' => getenv('MAIL_ENCRYPTION') ?: '',
            'from_email' => getenv('MAIL_FROM_EMAIL') ?: '',
            'from_name' => getenv('MAIL_FROM_NAME') ?: 'SkillBridge',
            'base_url' => getenv('MAIL_BASE_URL') ?: 'http://127.0.0.1:8080',
        ];
    }

    foreach (['host', 'port', 'username', 'password', 'encryption', 'from_email', 'from_name', 'base_url'] as $key) {
        if (!isset($settings[$key]) || $settings[$key] === '') {
            throw new RuntimeException('Konfigurasi SMTP tidak lengkap: ' . $key);
        }
    }

    // Menolak nilai bawaan dari mail.example.php agar tidak ada "pengiriman pura-pura".
    if (in_array($settings['host'], ['smtp.example.com'], true)
        || in_array($settings['username'], ['your-smtp-username'], true)
        || in_array($settings['password'], ['your-smtp-password'], true)) {
        throw new RuntimeException('Konfigurasi SMTP masih berisi contoh bawaan. Isi dengan kredensial SMTP yang asli.');
    }

    $baseUrl = is_string($settings['base_url']) ? parse_url($settings['base_url']) : false;
    if (!filter_var($settings['from_email'], FILTER_VALIDATE_EMAIL)
        || !filter_var($settings['base_url'], FILTER_VALIDATE_URL)
        || !is_array($baseUrl)
        || !in_array($baseUrl['scheme'] ?? '', ['http', 'https'], true)
        || empty($baseUrl['host'])
        || !in_array($settings['encryption'], ['tls', 'ssl'], true)
        || (int)$settings['port'] < 1
        || (int)$settings['port'] > 65535) {
        throw new RuntimeException('Konfigurasi SMTP atau URL aplikasi tidak valid.');
    }

    return $settings;
}

/** true jika SMTP siap dipakai; detail masalah dicatat ke error log. */
function mail_is_configured(): bool
{
    try {
        mail_settings();
        return true;
    } catch (RuntimeException $e) {
        error_log('SkillBridge mail config: ' . $e->getMessage());
        return false;
    }
}

function app_url(string $path): string
{
    $settings = mail_settings();
    return rtrim((string)$settings['base_url'], '/') . '/' . ltrim($path, '/');
}

/** Kirim satu email. Melempar RuntimeException jika gagal. */
function send_app_mail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): void
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Dependensi email belum terpasang. Jalankan composer install.');
    }
    require_once $autoload;

    $settings = mail_settings();

    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mailer->isSMTP();
        $mailer->Host = (string)$settings['host'];
        $mailer->SMTPAuth = true;
        $mailer->Username = (string)$settings['username'];
        $mailer->Password = (string)$settings['password'];
        $mailer->SMTPSecure = $settings['encryption'] === 'ssl'
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = (int)$settings['port'];
        $mailer->Timeout = 15;
        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom((string)$settings['from_email'], (string)$settings['from_name']);
        $mailer->addAddress($toEmail, $toName);
        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $htmlBody;
        $mailer->AltBody = $textBody;
        $mailer->send();
    } catch (PHPMailer\PHPMailer\Exception $e) {
        throw new RuntimeException('Pengiriman email gagal: ' . $mailer->ErrorInfo, 0, $e);
    }
}
