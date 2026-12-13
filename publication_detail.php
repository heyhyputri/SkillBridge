<?php
require_once __DIR__.'/config/app.php';
require_login();

$idValue=$_GET['id']??'';
$id=filter_var($idValue,FILTER_VALIDATE_INT);
if($id===false||$id<1){http_response_code(404);exit('Publikasi tidak ditemukan.');}

$query=$pdo->prepare("SELECT p.*,u.name,u.email,c.category_name FROM posts p JOIN users u ON u.user_id=p.user_id LEFT JOIN post_categories c ON c.category_id=p.category_id WHERE p.post_id=?");
$query->execute([$id]);
$post=$query->fetch();
if(!$post){http_response_code(404);exit('Publikasi tidak ditemukan.');}
$userId=(int)current_user()['user_id'];
$isOwner=(int)$post['user_id']===$userId;
$isAdmin=(current_user()['role']??'')==='admin';

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=$_POST['action']??'';
 if($action==='like'){
  $pdo->beginTransaction();
  $likeQuery=$pdo->prepare("INSERT IGNORE INTO likes(post_id,user_id) VALUES(?,?)");
  $likeQuery->execute([$id,$userId]);
  if($likeQuery->rowCount()>0&&!$isOwner)notify_user($pdo,(int)$post['user_id'],current_user()['name'].' menyukai publikasi: '.$post['title']);
  $pdo->commit();
  flash('success','Publikasi ditambahkan ke daftar yang disukai.');
 }elseif($action==='comment'){
  $commentValue=$_POST['comment_text']??null;
  if(!is_string($commentValue))throw new RuntimeException('Komentar tidak valid.');
  $comment=trim($commentValue);
  if($comment==='')throw new RuntimeException('Komentar tidak boleh kosong.');
  if(mb_strlen($comment)>2000)throw new RuntimeException('Komentar maksimal 2.000 karakter.');
  $pdo->beginTransaction();
  $pdo->prepare("INSERT INTO comments(post_id,user_id,comment_text) VALUES(?,?,?)")->execute([$id,$userId,$comment]);
  if(!$isOwner)notify_user($pdo,(int)$post['user_id'],current_user()['name'].' mengomentari publikasi: '.$post['title']);
  $pdo->commit();
  flash('success','Komentar berhasil dikirim.');
 }elseif($action==='report'){
  if($isOwner)throw new RuntimeException('Anda tidak dapat melaporkan publikasi sendiri.');
  $reasonValue=$_POST['reason']??null;
  if(!is_string($reasonValue))throw new RuntimeException('Alasan laporan tidak valid.');
  $reason=trim($reasonValue);
  if(mb_strlen($reason)<10||mb_strlen($reason)>1000)throw new RuntimeException('Alasan laporan harus berisi 10 sampai 1.000 karakter.');
  $existing=$pdo->prepare("SELECT report_id FROM reports WHERE reporter_id=? AND post_id=? AND status='pending' LIMIT 1");
  $existing->execute([$userId,$id]);
  if($existing->fetchColumn()){
   flash('warning','Laporan Anda untuk publikasi ini masih menunggu peninjauan.');
  }else{
   $pdo->prepare("INSERT INTO reports(reporter_id,post_id,reason) VALUES(?,?,?)")->execute([$userId,$id,$reason]);
   flash('success','Laporan terkirim dan akan ditinjau administrator.');
  }
 }elseif($action==='delete'&&($isOwner||$isAdmin)){
  $pdo->prepare("DELETE FROM posts WHERE post_id=?")->execute([$id]);
  flash('success','Publikasi berhasil dihapus.');
  redirect('publications.php');
 }else{
  http_response_code(400);
  exit('Tindakan tidak valid.');
 }
 redirect('publication_detail.php?id='.$id);
}

$query=$pdo->prepare("SELECT pf.* FROM post_files pf WHERE pf.post_id=? ORDER BY pf.file_id LIMIT 1");
$query->execute([$id]);
$attachment=$query->fetch();
$query=$pdo->prepare("SELECT c.*,u.name FROM comments c JOIN users u ON u.user_id=c.user_id WHERE c.post_id=? ORDER BY c.created_at DESC");
$query->execute([$id]);
$comments=$query->fetchAll();
$query=$pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id=?");
$query->execute([$id]);
$likes=(int)$query->fetchColumn();
$query=$pdo->prepare("SELECT 1 FROM likes WHERE post_id=? AND user_id=?");
$query->execute([$id,$userId]);
$liked=(bool)$query->fetchColumn();
$query=$pdo->prepare("SELECT 1 FROM reports WHERE post_id=? AND reporter_id=? AND status='pending'");
$query->execute([$id,$userId]);
$hasPendingReport=(bool)$query->fetchColumn();

$pageTitle='Detail publikasi';
$active='publications';
require __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center">
 <div class="col-lg-9">
  <a href="publications.php" class="text-green text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke publikasi</a>
  <article class="panel mt-3">
   <span class="tag"><?=e($post['category_name']??'Umum')?></span>
   <h1 class="h2 fw-bold mt-3"><?=e($post['title'])?></h1>
   <div class="muted small mb-4">Oleh <?=e($post['name'])?> · <?=date('d M Y H:i',strtotime($post['created_at']))?></div>
   <div class="publication-text"><?=nl2br(e($post['description']))?></div>
   <?php if($attachment):?><hr><a class="btn btn-outline-success" target="_blank" rel="noopener" href="<?=e($attachment['file_path'])?>"><i class="bi bi-paperclip"></i> Lihat lampiran</a><?php endif;?>
   <hr>
   <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="like"><button class="btn btn-sm <?=$liked?'btn-success':'btn-outline-success'?>" type="submit"><i class="bi bi-heart-fill"></i> <?=$liked?'Disukai':'Suka'?> · <?=$likes?></button></form>
    <?php if($isOwner||$isAdmin):?><form method="post" data-confirm="Hapus publikasi ini?"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit">Hapus publikasi</button></form><?php endif;?>
   </div>
  </article>
  <?php if(!$isOwner):?>
  <details class="panel mt-3 report-publication-panel">
   <summary><i class="bi bi-flag me-1"></i> Laporkan publikasi</summary>
   <?php if($hasPendingReport):?><p class="muted small mt-3 mb-0">Laporan Anda sedang menunggu peninjauan administrator.</p><?php else:?>
   <form method="post" class="mt-3">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <input type="hidden" name="action" value="report">
    <label class="form-label" for="reportReason">Jelaskan alasan laporan (10–1.000 karakter)</label>
    <textarea class="form-control mb-2" id="reportReason" name="reason" rows="3" maxlength="1000" minlength="10" required></textarea>
    <button class="btn btn-outline-danger btn-sm" type="submit">Kirim laporan</button>
   </form>
   <?php endif;?>
  </details>
  <?php endif;?>
  <section class="panel mt-4">
   <h2 class="h5 fw-bold">Diskusi (<?=count($comments)?>)</h2>
   <form method="post" class="mb-4">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <input type="hidden" name="action" value="comment">
    <textarea class="form-control mb-2" name="comment_text" rows="3" maxlength="2000" placeholder="Tulis tanggapan yang membangun..." required></textarea>
    <button class="btn btn-success btn-sm" type="submit">Kirim komentar</button>
   </form>
   <?php foreach($comments as $comment):?>
   <div class="border-top py-3"><b><?=e($comment['name'])?></b><span class="small muted ms-2"><?=date('d M Y H:i',strtotime($comment['created_at']))?></span><p class="mb-0 mt-1"><?=nl2br(e($comment['comment_text']))?></p></div>
   <?php endforeach;?>
   <?php if(!$comments):?><p class="muted mb-0">Belum ada komentar.</p><?php endif;?>
  </section>
 </div>
</div>
<?php require __DIR__.'/includes/footer.php';?>
