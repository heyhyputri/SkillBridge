<?php
require_once __DIR__.'/../config/app.php';
require_admin();

$pageTitle='Dashboard Admin';
$users=(int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$posts=(int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$communities=(int)$pdo->query("SELECT COUNT(*) FROM communities")->fetchColumn();
$pendingReports=(int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn();

require __DIR__.'/../includes/header.php';
?>
<section class="admin-welcome mb-4">
 <div>
  <div class="eyebrow">Area khusus administrator</div>
  <h1 class="h2 fw-bold mb-2">Dashboard admin</h1>
  <p class="muted mb-0">Pantau ringkasan SkillBridge dan kelola akses pengguna dari satu tempat.</p>
 </div>
 <span class="admin-role-badge"><i class="bi bi-shield-check"></i> Administrator</span>
</section>

<div class="row g-3 mb-4">
 <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="muted small"><i class="bi bi-people me-1"></i> Total pengguna</div><div class="fs-2 fw-bold text-green"><?=$users?></div></div></div>
 <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="muted small"><i class="bi bi-person-check me-1"></i> Akun aktif</div><div class="fs-2 fw-bold text-green"><?=$activeUsers?></div></div></div>
 <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="muted small"><i class="bi bi-journal-richtext me-1"></i> Publikasi</div><div class="fs-2 fw-bold text-green"><?=$posts?></div></div></div>
 <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="muted small"><i class="bi bi-people-fill me-1"></i> Komunitas</div><div class="fs-2 fw-bold text-green"><?=$communities?></div></div></div>
 <div class="col-sm-6 col-xl-3"><div class="stat-card h-100"><div class="muted small"><i class="bi bi-flag me-1"></i> Laporan menunggu</div><div class="fs-2 fw-bold <?=$pendingReports?'text-danger':'text-green'?>"><?=$pendingReports?></div></div></div>
</div>

<div class="row g-4">
 <div class="col-lg-7">
  <section class="panel h-100">
   <div class="eyebrow">Kelola akun</div>
   <h2 class="h5 fw-bold mt-1">Pengguna SkillBridge</h2>
   <p class="muted">Lihat nama, email, NIM, program studi, peran, dan status akun. Admin dapat mengaktifkan atau menonaktifkan akun pengguna. Akun admin dilindungi dan tidak dapat dinonaktifkan dari menu ini.</p>
   <a class="btn btn-success" href="users.php"><i class="bi bi-person-gear me-1"></i> Buka data pengguna</a>
  </section>
 </div>
 <div class="col-lg-5">
  <section class="panel h-100">
   <div class="eyebrow">Moderasi komunitas</div>
   <h2 class="h5 fw-bold mt-1">Laporan publikasi</h2>
   <p class="muted">Tinjau alasan laporan, cari berdasarkan judul atau pelapor, perbarui status, dan hapus konten yang melanggar aturan.</p>
   <a class="btn btn-outline-success" href="reports.php"><i class="bi bi-flag me-1"></i> Tinjau laporan <span class="badge text-bg-danger ms-1"><?=$pendingReports?></span></a>
  </section>
 </div>
</div>
<section class="panel mt-4">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div><div class="eyebrow">Akuntabilitas</div><h2 class="h5 fw-bold mt-1 mb-1">Jejak audit</h2><p class="muted mb-0">Tinjau riwayat perubahan status akun dan keputusan moderasi.</p></div>
  <a class="btn btn-outline-success" href="audit.php"><i class="bi bi-clock-history me-1"></i> Buka jejak audit</a>
 </div>
</section>
<div class="admin-note mt-4"><i class="bi bi-info-circle"></i><span><b>Catatan akses:</b> hanya akun dengan peran administrator yang dapat membuka dashboard dan moderasi laporan.</span></div>
<?php require __DIR__.'/../includes/footer.php';?>
