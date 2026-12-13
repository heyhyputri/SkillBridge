<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth_ui.php';
if (is_logged_in()) redirect(current_user()['role'] === 'admin' ? 'admin/index.php' : 'index.php');

$error = null;
$identifier = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        $u = find_user_by_identifier($pdo, $identifier);
        if ($u && password_verify($password, $u['password'])) {
            if ($u['role'] === 'admin') {
                $error = 'Akun administrator menggunakan halaman masuk khusus admin.';
            } elseif ($u['status'] !== 'active') {
                $error = 'Akun Anda sedang dinonaktifkan. Hubungi pengelola SkillBridge.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => (int)$u['user_id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                    'status' => $u['status'],
                ];
                flash('success', 'Selamat datang, ' . $u['name'] . '!');
                redirect('index.php');
            }
        } else {
            $error = 'Email/NPM/username atau kata sandi salah.';
        }
    } catch (PDOException $e) {
        error_log('SkillBridge login: ' . $e->getMessage());
        $error = 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
auth_open('Portal masuk', 'Masuk ke Akun', 'Masuk dengan akun Polinela Anda');
auth_error($error);
?>
<form method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label class="auth-label" for="identifier">Email, username, atau NPM/NIP <span class="req">*</span></label>
  <div class="auth-field mb-3"><i class="bi bi-envelope"></i><input id="identifier" name="identifier" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Contoh: npm@student.polinela.ac.id" required autofocus value="<?= e($identifier) ?>"></div>

  <label class="auth-label" for="login-password">Kata sandi <span class="req">*</span></label>
  <div class="auth-field has-toggle"><i class="bi bi-lock"></i><input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required><button class="auth-toggle" type="button" data-toggle-password="login-password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>

  <div class="text-end mt-2 mb-4"><a class="auth-link" href="forgot_password.php">Lupa kata sandi?</a></div>
  <button class="btn-go" type="submit">Masuk Sekarang <i class="bi bi-arrow-right ms-1"></i></button>
</form>
<?php auth_close('Belum memiliki akun? <a class="auth-link" href="register.php">Daftar di sini</a><br><a class="auth-link" href="admin/login.php">Masuk sebagai administrator</a>');
require __DIR__ . '/includes/footer.php';
