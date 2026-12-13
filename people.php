<?php
require_once __DIR__.'/config/app.php'; require_login(); $active='people';
$me=(int)current_user()['user_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $target=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);$action=$_POST['action']??'';
 if($target>0 && $target!==$me){
  if($action==='follow'){
   $targetQuery=$pdo->prepare("SELECT name FROM users WHERE user_id=? AND status='active'");
   $targetQuery->execute([$target]);
   $targetUser=$targetQuery->fetch();
   if($targetUser){
    $pdo->beginTransaction();
    $followQuery=$pdo->prepare("INSERT IGNORE INTO user_follows(follower_id,followed_id) VALUES(?,?)");
    $followQuery->execute([$me,$target]);
    if($followQuery->rowCount()>0)notify_user($pdo,$target,current_user()['name'].' mulai mengikuti Anda.');
    $pdo->commit();
    flash('success','Mahasiswa berhasil diikuti.');
   }
  }elseif($action==='unfollow'){
   $pdo->prepare("DELETE FROM user_follows WHERE follower_id=? AND followed_id=?")->execute([$me,$target]);
   flash('success','Anda berhenti mengikuti mahasiswa tersebut.');
  }
 }
 redirect('people.php');
}
$sql="SELECT u.user_id,u.name,p.program_studi,p.angkatan,p.bio,p.foto,
 GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR ', ') skills,
 (SELECT COUNT(*) FROM user_follows f WHERE f.followed_id=u.user_id) followers,
 EXISTS(SELECT 1 FROM user_follows f WHERE f.follower_id=? AND f.followed_id=u.user_id) is_following,
 EXISTS(SELECT 1 FROM user_follows a JOIN user_follows b ON b.follower_id=a.followed_id AND b.followed_id=a.follower_id WHERE a.follower_id=? AND a.followed_id=u.user_id) is_friend
 FROM users u JOIN student_profiles p ON p.user_id=u.user_id
 LEFT JOIN user_skills us ON us.user_id=u.user_id LEFT JOIN skills s ON s.skill_id=us.skill_id
 WHERE u.status='active' AND u.user_id<>? GROUP BY u.user_id ORDER BY followers DESC,u.name";
$q=$pdo->prepare($sql);$q->execute([$me,$me,$me]);$people=$q->fetchAll();
$pageTitle='Mahasiswa';require __DIR__.'/includes/header.php';?>
<div class="section-heading"><div><div class="eyebrow">Academic networking</div><h1 class="h2 fw-bold mb-1">Temukan rekan kolaborasi</h1><p class="muted mb-0">Bangun jejaring berdasarkan program studi, minat, dan keahlian. Pesan pribadi terbuka setelah kalian saling mengikuti.</p><a class="btn btn-sm btn-outline-success mt-2" href="recommendations.php"><i class="bi bi-stars me-1"></i> Rekomendasi bidang</a></div><span class="tag"><?=count($people)?> mahasiswa</span></div>
<div class="search-wrap mb-4"><i class="bi bi-search"></i><input class="form-control js-search" data-target="#peopleList" placeholder="Cari nama, program studi, atau keahlian..."></div>
<div class="row g-3" id="peopleList"><?php foreach($people as $p):?><div class="col-md-6 col-lg-4" data-search-item><div class="post-card">
<div class="d-flex align-items-center gap-3 mb-3"><?php if($p['foto']):?><img class="avatar" src="<?=e($p['foto'])?>" alt="Foto profil"><?php else:?><div class="avatar"><?=e(strtoupper(substr($p['name'],0,1)))?></div><?php endif;?><div><h5 class="fw-bold mb-0"><a class="text-decoration-none text-dark" href="student.php?id=<?=(int)$p['user_id']?>"><?=e($p['name'])?></a></h5><div class="small muted"><?=e($p['program_studi'])?> · <?=e((string)$p['angkatan'])?></div></div></div>
<p class="small muted"><?=e($p['bio']?:'Mahasiswa SkillBridge yang siap berkolaborasi.')?></p><div class="mb-3"><?php foreach(array_filter(explode(', ',$p['skills']??'')) as $skill):?><span class="skill-chip"><?=e($skill)?></span><?php endforeach;?></div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2"><span class="small muted"><i class="bi bi-people"></i> <?= (int)$p['followers']?> pengikut</span><div class="d-flex gap-2"><?php if($p['is_friend']):?><a class="btn btn-sm btn-success" href="messages.php?with=<?=(int)$p['user_id']?>"><i class="bi bi-chat-dots"></i> Pesan</a><?php endif;?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$p['user_id']?>"><input type="hidden" name="action" value="<?=$p['is_following']?'unfollow':'follow'?>"><button class="btn btn-sm <?=$p['is_following']?'btn-outline-success':'btn-success'?>"><?=$p['is_following']?'Mengikuti':'<i class="bi bi-person-plus"></i> Ikuti'?></button></form></div></div>
</div></div><?php endforeach;?><?php if(!$people):?><div class="col-12"><div class="empty-state">Belum ada mahasiswa lain yang terdaftar. Ajak temanmu bergabung!</div></div><?php endif;?></div>
<?php require __DIR__.'/includes/footer.php';?>