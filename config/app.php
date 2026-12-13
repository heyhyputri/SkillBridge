<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SkillBridge');
// Mode lokal: tampilkan kode reset/verifikasi di notifikasi hanya jika SMTP belum dikonfigurasi.
if (!defined('DEV_SHOW_CODE')) define('DEV_SHOW_CODE', true);
define('WA_HELP_NUMBER', ''); // Nomor WhatsApp bantuan, format 628xxxxxxxxxx. Kosongkan untuk menyembunyikan tautan.
define('BASE_URL', ''); // Jika dipasang di subfolder, contoh: /SkillBridge
require_once __DIR__ . '/database.php';

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}
function is_logged_in(): bool {
    return isset($_SESSION['user']);
}
function current_user(): array {
    return $_SESSION['user'] ?? [];
}
function require_login(): void {
    if (!is_logged_in()) redirect('login.php');
}
function require_admin(): void {
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk admin.');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf'] ?? '';
        if (!is_string($token) || !is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
            http_response_code(419);
            exit('Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.');
        }
    }
}
function upload_file(array $file, string $folder, array $allowed, int $maxBytes = 5242880): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gagal.');
    if ($file['size'] > $maxBytes) throw new RuntimeException('Ukuran file maksimal 5 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $ext = $allowed[$mime] ?? null;
    if (!$ext) throw new RuntimeException('Jenis file tidak diizinkan.');
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Tidak dapat menyimpan file.');
    return 'uploads/' . $folder . '/' . $name;
}
function notify_user(PDO $pdo, int $userId, string $message): void {
    $message = trim($message);
    if ($userId < 1 || $message === '') throw new InvalidArgumentException('Penerima dan isi notifikasi wajib diisi.');
    $message = mb_strimwidth($message, 0, 255, '…');
    $query = $pdo->prepare('INSERT INTO notifications(user_id,message) VALUES(?,?)');
    $query->execute([$userId, $message]);
}
function are_mutually_following(PDO $pdo, int $firstUserId, int $secondUserId): bool {
    if ($firstUserId < 1 || $secondUserId < 1 || $firstUserId === $secondUserId) return false;
    $query = $pdo->prepare('SELECT 1 FROM user_follows a JOIN user_follows b ON b.follower_id = a.followed_id AND b.followed_id = a.follower_id WHERE a.follower_id = ? AND a.followed_id = ? LIMIT 1');
    $query->execute([$firstUserId, $secondUserId]);
    return (bool)$query->fetchColumn();
}
function audit_event(PDO $pdo, ?int $actorId, string $action, string $entityType, ?int $entityId, ?string $details = null): void {
    if ($action === '' || $entityType === '') throw new InvalidArgumentException('Aksi dan jenis data audit wajib diisi.');
    $query = $pdo->prepare('INSERT INTO audit_logs(actor_id,action,entity_type,entity_id,details) VALUES(?,?,?,?,?)');
    $query->execute([$actorId, $action, $entityType, $entityId, $details === null ? null : mb_strimwidth($details, 0, 255, '…')]);
}

/** Email kampus: @student.polinela.ac.id (mahasiswa) atau @polinela.ac.id (dosen/karyawan). */
function is_campus_email(string $email): bool {
    return (bool)preg_match('/^[^@\s]+@(student\.)?polinela\.ac\.id$/i', $email);
}
function is_student_email(string $email): bool {
    return (bool)preg_match('/^[^@\s]+@student\.polinela\.ac\.id$/i', $email);
}
/**
 * Mencari akun dari satu kolom isian: email, username, atau NPM/NIP.
 * Mengembalikan baris users (termasuk password hash) atau null.
 */
function find_user_by_identifier(PDO $pdo, string $identifier): ?array {
    $identifier = trim($identifier);
    if ($identifier === '' || strlen($identifier) > 150) return null;
    if (str_contains($identifier, '@')) {
        $q = $pdo->prepare('SELECT user_id,name,email,password,role,status FROM users WHERE email = ? LIMIT 1');
        $q->execute([strtolower($identifier)]);
    } else {
        $q = $pdo->prepare('SELECT u.user_id,u.name,u.email,u.password,u.role,u.status FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.user_id WHERE u.username = ? OR sp.nim = ? ORDER BY (u.username = ?) DESC LIMIT 1');
        $q->execute([strtolower($identifier), $identifier, strtolower($identifier)]);
    }
    $row = $q->fetch();
    return $row ?: null;
}
