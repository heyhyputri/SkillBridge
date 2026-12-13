<?php
require_once __DIR__.'/../config/app.php';require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $id=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
 $status=$_POST['status']??'';
 if($id===false||$id<1||!is_string($status)||!in_array($status,['active','suspended'],true))throw new RuntimeException('Data perubahan pengguna tidak valid.');
 if($id===(int)current_user()['user_id'])throw new RuntimeException('Admin tidak dapat mengubah status akunnya sendiri.');
 $pdo->beginTransaction();
 $update=$pdo->prepare("UPDATE users SET status=? WHERE user_id=? AND role='student'");
 $update->execute([$status,$id]);
 if($update->rowCount()>0)audit_event($pdo,(int)current_user()['user_id'],'user.status_changed','user',$id,'status='.$status);
 $pdo->commit();
 flash('success',$update->rowCount()>0?'Status pengguna diperbarui.':'Akun tidak ditemukan atau tidak dapat diubah.');
 redirect('users.php');
}
$users=$pdo->query("SELECT u.user_id,u.name,u.email,u.role,u.status,p.nim,p.program_studi FROM users u LEFT JOIN student_profiles p ON p.user_id=u.user_id ORDER BY u.created_at DESC")->fetchAll();$pageTitle='Kelola pengguna';require __DIR__.'/../includes/header.php';?>
<div class="d-flex justify-content-between mb-3"><div><div class="eyebrow">Administrator</div><h1 class="h2 fw-bold">Data pengguna</h1></div><a class="btn btn-outline-success align-self-center" href="index.php">Kembali</a></div><div class="panel table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>Email</th><th>NIM</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($users as $u):?><tr><td><?=e($u['name'])?><div class="small muted"><?=e($u['program_studi']??'')?></div></td><td><?=e($u['email'])?></td><td><?=e($u['nim']??'-')?></td><td><?=e($u['role'])?></td><td><span class="badge text-bg-<?=$u['status']==='active'?'success':'secondary'?>"><?=e($u['status'])?></span></td><td><?php if($u['role']!=='admin'):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=$u['user_id']?>"><input type="hidden" name="status" value="<?=$u['status']==='active'?'suspended':'active'?>"><button class="btn btn-sm btn-outline-<?=$u['status']==='active'?'danger':'success'?>"><?=$u['status']==='active'?'Nonaktifkan':'Aktifkan'?></button></form><?php else:?><span class="muted small">Dilindungi</span><?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
<?php require __DIR__.'/../includes/footer.php';?>
