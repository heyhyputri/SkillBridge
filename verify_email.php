<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/verification_codes.php';

if (is_logged_in()) redirect('index.php');

$email = strtolower(trim((string)($_POST['email'] ?? ($_SESSION['pending_email'] ?? ''))));
$error = null;
$info = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'verify';
    $user = null;
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $q = $pdo->prepare('SELECT user_id,email FROM users WHERE email = ? AND email_verified_at IS NULL LIMIT 1');
        $q->execute([$email]);
        $user = $q->fetch() ?: null;
    }

    if ($action === 'resend') {
        if ($user && !code_recently_requested($pdo, (int)$user['user_id'], 'verify')) {
            try { issue_code($pdo, (int)$user['user_id'], 'verify', $user['email']); }
            catch (Throwable $e) { error_log('SkillBridge resend code: ' . $e->getMessage()); }
        }
        $info = 'Jika email terdaftar dan belum terverifikasi, kode baru telah dibuat. Permintaan baru dapat dibuat setiap ' . CODE_RESEND_SECONDS . ' detik.';
    } else {
        $code = normalize_code($_POST['code'] ?? '');
        if (strlen($code) !== CODE_DIGITS) {
            $error = 'Masukkan kode ' . CODE_DIGITS . ' angka.';
        } elseif (!$user) {
            $error = 'Kode salah atau email tidak ditemukan.';
        } else {
            $result = check_code($pdo, (int)$user['user_id'], 'verify', $code);
            if ($result === 'ok') {
                $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE user_id = ?')->execute([$user['user_id']]);
                unset($_SESSION['pending_email']);
                flash('success', 'Email berhasil diverifikasi. Silakan masuk.');
                redirect('login.php');
            }
            $error = code_error_message($result);
        }
    }
}
$pageTitle = 'Verifikasi Email';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
<div class="eyebrow">Verifikasi email</div>
<h1 class="h3 fw-bold mt-2">Masukkan kode verifikasi</h1>
<p class="muted">Masukkan kode <?= CODE_DIGITS ?> angka yang berlaku <?= (int)(CODE_TTL / 60) ?> menit.</p>
<?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($info !== null): ?><div class="alert alert-info" role="status"><?= e($info) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></div>
<div class="mb-4"><label class="form-label" for="code">Kode verifikasi</label><input class="form-control form-control-lg text-center" id="code" name="code" inputmode="numeric" maxlength="<?= CODE_DIGITS ?>" pattern="\d{<?= CODE_DIGITS ?>}" autocomplete="one-time-code" placeholder="<?= str_repeat('0', CODE_DIGITS) ?>" style="letter-spacing:.5em" autofocus></div>
<button class="btn btn-success w-100 py-2" name="action" value="verify">Verifikasi</button>
<button class="btn btn-outline-success w-100 py-2 mt-2" name="action" value="resend" formnovalidate>Kirim ulang kode</button>
</form>
<p class="text-center small mt-4 mb-0"><a class="text-green fw-semibold" href="login.php">Kembali ke halaman masuk</a></p>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
