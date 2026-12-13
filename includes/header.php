<?php
$pageTitle = $pageTitle ?? 'Beranda';
$active = $active ?? '';
$rootPrefix = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false ? '../' : '';
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$unreadNotifications = 0;
$unreadMessages = 0;
if (is_logged_in()) {
    $notificationCount = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $notificationCount->execute([current_user()['user_id']]);
    $unreadNotifications = (int)$notificationCount->fetchColumn();
    $messageCount = $pdo->prepare('SELECT COUNT(*) FROM private_messages WHERE recipient_id = ? AND read_at IS NULL');
    $messageCount->execute([current_user()['user_id']]);
    $unreadMessages = (int)$messageCount->fetchColumn();
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | SkillBridge</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= $rootPrefix ?>assets/css/style.css?v=<?= filemtime(__DIR__.'/../assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light sb-navbar sticky-top">
 <div class="container">
  <a class="navbar-brand fw-bold" href="<?= $rootPrefix ?>index.php"><span class="brand-mark">S</span> SkillBridge</a>
  <div class="navbar-mobile-actions d-flex d-lg-none align-items-center gap-2 ms-auto">
   <?php if (is_logged_in()): ?>
    <a class="btn btn-sm btn-logout" href="<?= $rootPrefix ?>logout.php" aria-label="Keluar dari akun SkillBridge" title="Keluar dari akun"><i class="bi bi-box-arrow-right"></i><span>Keluar</span></a>
   <?php else: ?>
    <a class="btn btn-sm btn-login-mobile" href="<?= $rootPrefix ?>login.php"><i class="bi bi-box-arrow-in-right"></i><span>Masuk</span></a>
   <?php endif; ?>
   <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka atau tutup menu navigasi"><span class="navbar-toggler-icon"></span></button>
  </div>
  <div class="collapse navbar-collapse" id="mainNav">
   <ul class="navbar-nav me-auto ms-lg-4">
    <li class="nav-item"><a class="nav-link <?= $active==='home'?'active':'' ?>" href="<?= $rootPrefix ?>index.php">Beranda</a></li>
    <?php if (is_logged_in()): ?>
    <li class="nav-item"><a class="nav-link <?= $active==='publications'?'active':'' ?>" href="<?= $rootPrefix ?>publications.php">Publikasi</a></li>
    <li class="nav-item"><a class="nav-link <?= $active==='communities'?'active':'' ?>" href="<?= $rootPrefix ?>communities.php">Komunitas</a></li>
    <li class="nav-item"><a class="nav-link <?= $active==='people'?'active':'' ?>" href="<?= $rootPrefix ?>people.php">Mahasiswa</a></li>
    <li class="nav-item"><a class="nav-link <?= $active==='recommendations'?'active':'' ?>" href="<?= $rootPrefix ?>recommendations.php"><i class="bi bi-stars me-1"></i>Rekomendasi</a></li>
    <li class="nav-item"><a class="nav-link <?= $active==='messages'?'active':'' ?>" href="<?= $rootPrefix ?>messages.php"><i class="bi bi-chat-dots me-1"></i>Pesan<?php if($unreadMessages):?> <span class="badge rounded-pill text-bg-success"><?= $unreadMessages ?></span><?php endif;?></a></li>
    <li class="nav-item"><a class="nav-link <?= $active==='notifications'?'active':'' ?>" href="<?= $rootPrefix ?>notifications.php"><i class="bi bi-bell me-1"></i>Notifikasi<?php if($unreadNotifications):?> <span class="badge rounded-pill text-bg-danger"><?= $unreadNotifications ?></span><?php endif;?></a></li>
    <?php endif; ?>
   </ul>
   <div class="navbar-account-actions d-flex gap-2 align-items-center">
   <?php if (is_logged_in()): ?>
    <?php if (current_user()['role']==='admin'): ?><a class="btn btn-sm btn-admin" href="<?= $rootPrefix ?>admin/index.php"><i class="bi bi-shield-lock me-1"></i>Admin</a><?php endif; ?>
    <a class="btn btn-sm btn-profile" href="<?= $rootPrefix ?>profile.php"><i class="bi bi-person-circle me-1"></i>Profil</a>
    <a class="btn btn-sm btn-logout d-none d-lg-inline-flex" href="<?= $rootPrefix ?>logout.php" aria-label="Keluar dari akun SkillBridge" title="Keluar dari akun"><i class="bi bi-box-arrow-right"></i><span>Keluar</span></a>
   <?php else: ?>
    <a class="btn btn-sm btn-guest-login d-none d-lg-inline-flex" href="<?= $rootPrefix ?>login.php">Masuk</a>
    <a class="btn btn-sm btn-lime" href="<?= $rootPrefix ?>register.php"><i class="bi bi-person-plus me-1"></i>Daftar</a>
   <?php endif; ?>
   </div>
  </div>
 </div>
</nav>
<main class="container py-4">
<?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?> alert-dismissible fade show"><?= e($notice['message']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
