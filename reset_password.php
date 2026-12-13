<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/verification_codes.php';
require_once __DIR__ . '/includes/auth_ui.php';
header('Cache-Control: no-store, no-cache, must-revalidate');
if (is_logged_in()) redirect('index.php');

const RESET_VERIFIED_TTL = 600; // setelah kode benar, sandi baru harus disimpan dalam 10 menit

$reset = $_SESSION['reset'] ?? null;
if (!is_array($reset)) redirect('forgot_password.php');
$userId = (int)($reset['user_id'] ?? 0);
$verified = !empty($reset['verified']) && time() - (int)($reset['verified_at'] ?? 0) <= RESET_VERIFIED_TTL;
if (!empty($reset['verified']) && !$verified) {
    unset($_SESSION['reset']);
    flash('warning', 'Waktu verifikasi habis. Ulangi proses pemulihan.');
    redirect('forgot_password.php');
}
$step = $verified ? 3 : 2;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'code' && $step === 2) {
            $code = normalize_code($_POST['code'] ?? '');
            if (strlen($code) !== CODE_DIGITS) {
                $error = 'Masukkan kode verifikasi ' . CODE_DIGITS . ' angka.';
            } else {
                $result = $userId > 0 ? check_code($pdo, $userId, 'reset', $code) : 'expired';
                if ($result === 'ok') {
                    $_SESSION['reset']['verified'] = true;
                    $_SESSION['reset']['verified_at'] = time();
                    redirect('reset_password.php');
                }
                $error = code_error_message($result);
            }
        } elseif ($action === 'resend' && $step === 2) {
            $wait = $userId > 0 ? code_resend_wait($pdo, $userId, 'reset') : 0;
            if ($wait > 0) {
                $error = 'Tunggu ' . $wait . ' detik sebelum meminta kode baru.';
            } else {
                if ($userId > 0) {
                    $q = $pdo->prepare("SELECT email FROM users WHERE user_id = ? AND status = 'active' LIMIT 1");
                    $q->execute([$userId]);
                    $email = $q->fetchColumn();
                    if ($email !== false) {
                        try {
                            issue_code($pdo, $userId, 'reset', (string)$email);
                        } catch (Throwable $e) {
                            error_log('SkillBridge password recovery: ' . $e->getMessage());
                            flash('danger', 'Kode belum dapat dikirim. Periksa konfigurasi email atau hubungi pengelola.');
                        }
                    }
                }
                if (!isset($_SESSION['flash'])) flash('info', 'Jika akun ditemukan, kode baru telah dikirim ke email terdaftar.');
                redirect('reset_password.php');
            }
        } elseif ($action === 'password' && $step === 3) {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
            if (strlen($password) < 8) {
                $error = 'Kata sandi baru minimal 8 karakter.';
            } elseif (strlen($password) > 72) {
                $error = 'Kata sandi maksimal 72 karakter.';
            } elseif (!hash_equals($password, $confirmation)) {
                $error = 'Konfirmasi kata sandi belum sama.';
            } else {
                $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                $pdo->prepare("DELETE FROM verification_codes WHERE user_id = ? AND purpose = 'reset'")->execute([$userId]);
                unset($_SESSION['reset']);
                flash('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
                redirect('login.php');
            }
        }
    } catch (PDOException $e) {
        error_log('SkillBridge reset password: ' . $e->getMessage());
        $error = 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
    }
}

$resendWait = ($step === 2 && $userId > 0) ? code_resend_wait($pdo, $userId, 'reset') : 0;
$pageTitle = 'Atur Ulang Kata Sandi';
require __DIR__ . '/includes/header.php';

if ($step === 2) {
    auth_open('Langkah 2 dari 3', 'Masukkan Kode', 'Masukkan kode ' . CODE_DIGITS . ' angka yang dikirim ke email terdaftar Anda. Berlaku ' . (int)(CODE_TTL / 60) . ' menit.');
    auth_stepper(['Akun', 'Kode', 'Sandi baru'], 2);
    auth_error($error);
    ?>
    <form method="post" data-gate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="code">
      <label class="auth-label" for="code">Kode verifikasi <span class="req">*</span></label>
      <input class="auth-code mb-4" id="code" name="code" inputmode="numeric" maxlength="<?= CODE_DIGITS ?>" pattern="[0-9]{<?= CODE_DIGITS ?>}" autocomplete="one-time-code" placeholder="000000" required autofocus>
      <button class="btn-go" type="submit" data-gate-btn>Verifikasi <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <form method="post" class="text-center mt-3">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="resend">
      <button class="auth-textbtn" type="submit" <?= $resendWait > 0 ? 'disabled data-countdown="' . $resendWait . '"' : '' ?>>Kirim ulang kode<?= $resendWait > 0 ? ' (' . $resendWait . ')' : '' ?></button>
    </form>
    <?php
    auth_close('<a class="auth-link muted-link" href="forgot_password.php"><i class="bi bi-arrow-left me-1"></i>Ganti akun</a>');
} else {
    auth_open('Langkah 3 dari 3', 'Sandi Baru', 'Buat kata sandi baru untuk akun Anda');
    auth_stepper(['Akun', 'Kode', 'Sandi baru'], 3);
    auth_error($error);
    ?>
    <form method="post" data-gate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="password">
      <label class="auth-label" for="password">Kata sandi baru <span class="req">*</span></label>
      <div class="auth-field has-toggle mb-3"><i class="bi bi-lock"></i><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Minimal 8 karakter" required autofocus><button class="auth-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>
      <label class="auth-label" for="password_confirmation">Ulangi kata sandi <span class="req">*</span></label>
      <div class="auth-field has-toggle mb-4"><i class="bi bi-lock-fill"></i><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Ulangi kata sandi baru" required><button class="auth-toggle" type="button" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password"><i class="bi bi-eye"></i></button></div>
      <button class="btn-go" type="submit" data-gate-btn>Simpan Kata Sandi <i class="bi bi-check2 ms-1"></i></button>
    </form>
    <?php
    auth_close('<a class="auth-link muted-link" href="login.php"><i class="bi bi-arrow-left me-1"></i>Kembali masuk</a>');
}
require __DIR__ . '/includes/footer.php';
