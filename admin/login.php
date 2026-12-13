<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth_ui.php';
if (is_logged_in() && current_user()['role'] === 'admin') redirect('index.php');

$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        $adminQuery = $pdo->prepare("SELECT user_id,name,email,password,role,status FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
        $adminQuery->execute([$email]);
        $admin = $adminQuery->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            if ($admin['status'] !== 'active') {
                $error = 'Akun administrator sedang dinonaktifkan.';
            } else {
                audit_event($pdo, (int)$admin['user_id'], 'auth.admin_login', 'user', (int)$admin['user_id']);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => (int)$admin['user_id'],
                    'name' => $admin['name'],
                    'email' => $admin['email'],
                    'role' => $admin['role'],
                    'status' => $admin['status'],
                ];
                flash('success', 'Selamat datang, ' . $admin['name'] . '!');
                redirect('index.php');
            }
        } else {
            $error = 'Email atau kata sandi admin salah.';
        }
    } catch (PDOException $e) {
        error_log('SkillBridge admin login: ' . $e->getMessage());
        $error = 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
    }
}

$pageTitle = 'Masuk Admin';
require __DIR__ . '/../includes/header.php';
auth_open('Akses terbatas', 'Masuk Admin', 'Gunakan kredensial administrator SkillBridge');
auth_error($error);
?>
<form method="post" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label class="auth-label" for="admin-email">Email administrator <span class="req">*</span></label>
  <div class="auth-field mb-3"><i class="bi bi-shield-lock"></i><input id="admin-email" name="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Email admin" required autofocus value="<?= e($email) ?>"></div>

  <label class="auth-label" for="admin-password">Kata sandi <span class="req">*</span></label>
  <div class="auth-field has-toggle"><i class="bi bi-lock"></i><input id="admin-password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi admin" required><button class="auth-toggle" type="button" data-toggle-password="admin-password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>

  <button class="btn-go mt-4" type="submit">Masuk ke Dashboard Admin <i class="bi bi-arrow-right ms-1"></i></button>
</form>
<?php auth_close('<a class="auth-link" href="../login.php">Kembali ke login pengguna</a>');
require __DIR__ . '/../includes/footer.php';
