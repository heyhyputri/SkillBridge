<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/verification_codes.php';
require_once __DIR__ . '/includes/auth_ui.php';
header('Cache-Control: no-store, no-cache, must-revalidate');
if (is_logged_in()) redirect('index.php');

$error = null;
$identifier = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    if ($identifier === '' || strlen($identifier) > 150) {
        $error = 'Masukkan email kampus atau NPM/NIP Anda.';
    } else {
        try {
            $user = find_user_by_identifier($pdo, $identifier);
            if ($user && $user['status'] !== 'active') $user = null;
            $userId = $user ? (int)$user['user_id'] : 0;
            // Pesan selalu netral supaya keberadaan akun tidak dapat ditebak.
            $notice = null;
            if ($user) {
                $wait = code_resend_wait($pdo, $userId, 'reset');
                if ($wait > 0) {
                    $notice = ['info', 'Kode sudah dikirim. Periksa email Anda atau tunggu ' . $wait . ' detik untuk meminta kode baru.'];
                } else {
                    try {
                        issue_code($pdo, $userId, 'reset', $user['email']);
                    } catch (Throwable $e) {
                        error_log('SkillBridge password recovery: ' . $e->getMessage());
                        $notice = ['danger', 'Kode belum dapat dikirim. Periksa konfigurasi email atau hubungi pengelola.'];
                    }
                }
            }
            $_SESSION['reset'] = ['user_id' => $userId, 'verified' => false];
            if ($notice) flash($notice[0], $notice[1]);
            elseif (!isset($_SESSION['flash'])) flash('info', 'Jika akun ditemukan, kode verifikasi dikirim ke email terdaftar. Periksa kotak masuk atau folder spam.');
            redirect('reset_password.php');
        } catch (PDOException $e) {
            error_log('SkillBridge forgot password: ' . $e->getMessage());
            $error = 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
        }
    }
}

$pageTitle = 'Lupa Kata Sandi';
require __DIR__ . '/includes/header.php';
auth_open('Langkah 1 dari 3', 'Lupa Kata Sandi', 'Masukkan email kampus atau NPM/NIP Anda');
auth_stepper(['Akun', 'Kode', 'Sandi baru'], 1);
auth_error($error);
?>
<form method="post" data-gate novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label class="auth-label" for="identifier">Email kampus atau NPM/NIP <span class="req">*</span></label>
  <div class="auth-field mb-4"><i class="bi bi-envelope"></i><input id="identifier" name="identifier" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="npm@student.polinela.ac.id atau NPM" required autofocus value="<?= e($identifier) ?>"></div>
  <button class="btn-go" type="submit" data-gate-btn>Kirim Kode <i class="bi bi-arrow-right ms-1"></i></button>
</form>
<?php auth_close('<div class="d-flex justify-content-between"><a class="auth-link muted-link" href="login.php"><i class="bi bi-arrow-left me-1"></i>Kembali masuk</a>' . auth_wa_link() . '</div>');
require __DIR__ . '/includes/footer.php';
