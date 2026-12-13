<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/verification_codes.php';
require_once __DIR__ . '/includes/auth_ui.php';
header('Cache-Control: no-store, no-cache, must-revalidate');
if (is_logged_in()) redirect('index.php');

const REG_VERIFIED_TTL = 1800; // setelah kode benar, pendaftaran harus selesai dalam 30 menit

if (isset($_GET['ulang'])) { unset($_SESSION['reg']); redirect('register.php'); }

$reg = $_SESSION['reg'] ?? null;
$step = 1;
if (is_array($reg) && !empty($reg['email'])) {
    $step = 2;
    if (!empty($reg['verified'])) {
        if (time() - (int)($reg['verified_at'] ?? 0) > REG_VERIFIED_TTL) {
            unset($_SESSION['reg']);
            flash('warning', 'Waktu pendaftaran habis. Mulai lagi dari awal.');
            redirect('register.php');
        }
        $step = empty($reg['data']) ? 3 : 4;
    }
}
$regEmail = $step > 1 ? (string)$reg['email'] : '';
$isStudent = $regEmail !== '' && is_student_email($regEmail);
$error = null;
$old = [];

function reg_send_code(PDO $pdo, string $email): void
{
    try {
        issue_registration_code($pdo, $email);
    } catch (Throwable $e) {
        error_log('SkillBridge register code: ' . $e->getMessage());
        throw new RuntimeException('Kode belum dapat dikirim. Periksa konfigurasi email atau hubungi pengelola.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'email' && $step === 1) {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $old['email'] = $email;
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_campus_email($email)) {
                throw new RuntimeException('Gunakan email kampus berakhiran @student.polinela.ac.id atau @polinela.ac.id.');
            }
            $q = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
            $q->execute([$email]);
            if ($q->fetchColumn()) {
                throw new RuntimeException('Email ini sudah terdaftar. Silakan masuk atau atur ulang kata sandi.');
            }
            if (registration_resend_wait($pdo, $email) === 0) {
                reg_send_code($pdo, $email);
                if (!isset($_SESSION['flash'])) flash('info', 'Kode verifikasi telah dikirim ke ' . $email . '.');
            } else {
                flash('info', 'Kode sudah dikirim sebelumnya. Periksa email Anda atau tunggu sebentar untuk meminta kode baru.');
            }
            $_SESSION['reg'] = ['email' => $email, 'verified' => false];
            redirect('register.php');
        } elseif ($action === 'code' && $step === 2) {
            $code = normalize_code($_POST['code'] ?? '');
            if (strlen($code) !== CODE_DIGITS) throw new RuntimeException('Masukkan kode verifikasi ' . CODE_DIGITS . ' angka.');
            $result = check_registration_code($pdo, $regEmail, $code);
            if ($result !== 'ok') throw new RuntimeException(code_error_message($result));
            $_SESSION['reg']['verified'] = true;
            $_SESSION['reg']['verified_at'] = time();
            redirect('register.php');
        } elseif ($action === 'resend' && $step === 2) {
            $wait = registration_resend_wait($pdo, $regEmail);
            if ($wait > 0) throw new RuntimeException('Tunggu ' . $wait . ' detik sebelum meminta kode baru.');
            reg_send_code($pdo, $regEmail);
            if (!isset($_SESSION['flash'])) flash('info', 'Kode baru telah dikirim ke ' . $regEmail . '.');
            redirect('register.php');
        } elseif ($action === 'data' && $step === 3) {
            $name = trim((string)($_POST['name'] ?? ''));
            $nim = trim((string)($_POST['nim'] ?? ''));
            $prodi = trim((string)($_POST['program_studi'] ?? ''));
            $angkatan = (int)($_POST['angkatan'] ?? 0);
            $username = strtolower(trim((string)($_POST['username'] ?? '')));
            $old = compact('name', 'nim', 'prodi', 'angkatan', 'username');
            $idLabel = $isStudent ? 'NPM' : 'NIP';
            if ($name === '' || mb_strlen($name) > 120) throw new RuntimeException('Nama lengkap wajib diisi (maksimal 120 karakter).');
            if (!preg_match('/^[A-Za-z0-9]{5,30}$/', $nim)) throw new RuntimeException($idLabel . ' hanya boleh huruf dan angka (5-30 karakter).');
            if ($prodi === '' || mb_strlen($prodi) > 120) throw new RuntimeException(($isStudent ? 'Program studi' : 'Program studi / unit kerja') . ' wajib diisi.');
            $minYear = $isStudent ? 2000 : 1970;
            if ($angkatan < $minYear || $angkatan > 2100) throw new RuntimeException(($isStudent ? 'Angkatan' : 'Tahun bergabung') . ' tidak valid.');
            if ($username !== '' && !preg_match('/^[a-z][a-z0-9._]{2,29}$/', $username)) {
                throw new RuntimeException('Username 3-30 karakter, diawali huruf, hanya huruf kecil, angka, titik, atau garis bawah.');
            }
            $q = $pdo->prepare('SELECT 1 FROM student_profiles WHERE nim = ? LIMIT 1');
            $q->execute([$nim]);
            if ($q->fetchColumn()) throw new RuntimeException($idLabel . ' ini sudah terdaftar.');
            $q = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
            $q->execute([strtolower($nim)]);
            if ($q->fetchColumn()) throw new RuntimeException($idLabel . ' ini tidak dapat digunakan.');
            if ($username !== '') {
                $q = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
                $q->execute([$username]);
                if ($q->fetchColumn()) throw new RuntimeException('Username sudah dipakai. Pilih yang lain.');
                $q = $pdo->prepare('SELECT 1 FROM student_profiles WHERE nim = ? LIMIT 1');
                $q->execute([$username]);
                if ($q->fetchColumn()) throw new RuntimeException('Username tidak dapat digunakan.');
            }
            $_SESSION['reg']['data'] = ['name' => $name, 'nim' => $nim, 'prodi' => $prodi, 'angkatan' => $angkatan, 'username' => $username];
            redirect('register.php');
        } elseif ($action === 'create' && $step === 4) {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
            if (strlen($password) < 8) throw new RuntimeException('Kata sandi minimal 8 karakter.');
            if (strlen($password) > 72) throw new RuntimeException('Kata sandi maksimal 72 karakter.');
            if (!hash_equals($password, $confirmation)) throw new RuntimeException('Konfirmasi kata sandi belum sama.');
            $d = $reg['data'];
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO users(name,email,username,email_verified_at,password,role,status) VALUES(?,?,?,NOW(),?,'student','active')")
                    ->execute([$d['name'], $regEmail, $d['username'] !== '' ? $d['username'] : null, password_hash($password, PASSWORD_DEFAULT)]);
                $uid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO student_profiles(user_id,nim,program_studi,angkatan) VALUES(?,?,?,?)')
                    ->execute([$uid, $d['nim'], $d['prodi'], $d['angkatan']]);
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    unset($_SESSION['reg']['data']);
                    flash('danger', 'Email, NPM/NIP, atau username sudah digunakan. Periksa kembali data Anda.');
                    redirect('register.php');
                }
                throw $e;
            }
            unset($_SESSION['reg']);
            flash('success', 'Pendaftaran berhasil. Silakan masuk.');
            redirect('login.php');
        }
    } catch (PDOException $e) {
        error_log('SkillBridge register: ' . $e->getMessage());
        $error = 'Terjadi kesalahan pada server. Pastikan database sudah dimigrasi (database/login_upgrade.sql).';
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/header.php';
$labels = ['Email', 'Kode', 'Data', 'Sandi'];

if ($step === 1) {
    auth_open('Langkah 1 dari 4', 'Daftar Akun', 'Masukkan email kampus Polinela Anda');
    auth_stepper($labels, 1);
    auth_error($error);
    ?>
    <form method="post" data-gate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="email">
      <label class="auth-label" for="email">Email kampus Polinela <span class="req">*</span></label>
      <div class="auth-field"><i class="bi bi-envelope"></i><input id="email" name="email" type="email" autocomplete="email" placeholder="npm@student.polinela.ac.id" pattern="[^@\s]+@(student\.)?polinela\.ac\.id" required autofocus value="<?= e($old['email'] ?? '') ?>"></div>
      <div class="auth-hint mb-4">Gunakan @student.polinela.ac.id atau @polinela.ac.id</div>
      <button class="btn-go" type="submit" data-gate-btn>Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <?php
    auth_close('Sudah punya akun? <a class="auth-link" href="login.php">Masuk</a>');
} elseif ($step === 2) {
    $resendWait = registration_resend_wait($pdo, $regEmail);
    auth_open('Langkah 2 dari 4', 'Verifikasi Email', 'Masukkan kode ' . CODE_DIGITS . ' angka yang dikirim ke <strong>' . e($regEmail) . '</strong>');
    auth_stepper($labels, 2);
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
    auth_close('<a class="auth-link muted-link" href="register.php?ulang=1"><i class="bi bi-arrow-left me-1"></i>Ganti email</a>');
} elseif ($step === 3) {
    $local = strstr($regEmail, '@', true) ?: '';
    $guessNim = ctype_digit($local) ? $local : '';
    $guessYear = ($isStudent && strlen($guessNim) >= 2) ? 2000 + (int)substr($guessNim, 0, 2) : '';
    $v = fn(string $k, $fallback = '') => e((string)($old[$k] ?? $fallback));
    auth_open('Langkah 3 dari 4', 'Lengkapi Data', 'Data ini akan tampil di profil Anda');
    auth_stepper($labels, 3);
    auth_error($error);
    ?>
    <form method="post" data-gate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="data">
      <label class="auth-label" for="name">Nama lengkap <span class="req">*</span></label>
      <div class="auth-field mb-3"><i class="bi bi-person"></i><input id="name" name="name" type="text" maxlength="120" autocomplete="name" placeholder="Nama sesuai kartu identitas" required autofocus value="<?= $v('name') ?>"></div>

      <label class="auth-label" for="nim"><?= $isStudent ? 'NPM' : 'NIP' ?> <span class="req">*</span></label>
      <div class="auth-field mb-3"><i class="bi bi-card-text"></i><input id="nim" name="nim" type="text" maxlength="30" pattern="[A-Za-z0-9]{5,30}" placeholder="<?= $isStudent ? 'Contoh: 24781012' : 'Nomor induk pegawai' ?>" required value="<?= $v('nim', $guessNim) ?>"></div>

      <label class="auth-label" for="program_studi"><?= $isStudent ? 'Program studi' : 'Program studi / unit kerja' ?> <span class="req">*</span></label>
      <div class="auth-field mb-3"><i class="bi bi-mortarboard"></i><input id="program_studi" name="program_studi" type="text" maxlength="120" placeholder="<?= $isStudent ? 'Contoh: Manajemen Informatika' : 'Contoh: Jurusan Teknologi Informasi' ?>" required value="<?= $v('prodi') ?>"></div>

      <div class="row g-3">
        <div class="col-6">
          <label class="auth-label" for="angkatan"><?= $isStudent ? 'Angkatan' : 'Tahun bergabung' ?> <span class="req">*</span></label>
          <div class="auth-field"><i class="bi bi-calendar3"></i><input id="angkatan" name="angkatan" type="number" min="<?= $isStudent ? 2000 : 1970 ?>" max="2100" placeholder="2024" required value="<?= $v('angkatan', (string)$guessYear) ?>"></div>
        </div>
        <div class="col-6">
          <label class="auth-label" for="username">Username</label>
          <div class="auth-field"><i class="bi bi-at"></i><input id="username" name="username" type="text" maxlength="30" autocapitalize="none" spellcheck="false" pattern="[a-z][a-z0-9._]{2,29}" placeholder="opsional" value="<?= $v('username') ?>"></div>
        </div>
      </div>
      <div class="auth-hint mb-4">Username opsional, bisa dipakai untuk masuk selain email dan <?= $isStudent ? 'NPM' : 'NIP' ?>.</div>
      <button class="btn-go" type="submit" data-gate-btn>Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </form>
    <?php
    auth_close('<a class="auth-link muted-link" href="register.php?ulang=1"><i class="bi bi-arrow-left me-1"></i>Mulai ulang</a>');
} else {
    auth_open('Langkah 4 dari 4', 'Buat Kata Sandi', 'Satu langkah lagi untuk menyelesaikan pendaftaran');
    auth_stepper($labels, 4);
    auth_error($error);
    ?>
    <form method="post" data-gate novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <label class="auth-label" for="password">Kata sandi <span class="req">*</span></label>
      <div class="auth-field has-toggle mb-3"><i class="bi bi-lock"></i><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Minimal 8 karakter" required autofocus><button class="auth-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>
      <label class="auth-label" for="password_confirmation">Ulangi kata sandi <span class="req">*</span></label>
      <div class="auth-field has-toggle mb-4"><i class="bi bi-lock-fill"></i><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Ulangi kata sandi" required><button class="auth-toggle" type="button" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password"><i class="bi bi-eye"></i></button></div>
      <button class="btn-go" type="submit" data-gate-btn>Buat Akun <i class="bi bi-check2 ms-1"></i></button>
    </form>
    <?php
    auth_close('<a class="auth-link muted-link" href="register.php?ulang=1"><i class="bi bi-arrow-left me-1"></i>Mulai ulang</a>');
}
require __DIR__ . '/includes/footer.php';
