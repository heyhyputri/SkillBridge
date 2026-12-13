<?php
require_once __DIR__.'/config/app.php';
require_login();
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
if($id===false||$id<1){http_response_code(404);exit('Profil tidak ditemukan.');}
$userId=(int)current_user()['user_id'];
if($id===$userId)redirect('profile.php');
$query=$pdo->prepare("SELECT u.user_id,u.name,p.program_studi,p.angkatan,p.bio,p.foto,(SELECT COUNT(*) FROM user_follows f WHERE f.followed_id=u.user_id) followers,EXISTS(SELECT 1 FROM user_follows f WHERE f.follower_id=? AND f.followed_id=u.user_id) is_following,EXISTS(SELECT 1 FROM user_follows a JOIN user_follows b ON b.follower_id=a.followed_id AND b.followed_id=a.follower_id WHERE a.follower_id=? AND a.followed_id=u.user_id) is_friend FROM users u JOIN student_profiles p ON p.user_id=u.user_id WHERE u.user_id=? AND u.status='active'");
$query->execute([$userId,$userId,$id]);
$student=$query->fetch();
if(!$student){http_response_code(404);exit('Profil mahasiswa tidak ditemukan.');}
$query=$pdo->prepare("SELECT s.skill_name,us.proficiency FROM user_skills us JOIN skills s ON s.skill_id=us.skill_id WHERE us.user_id=? ORDER BY s.skill_name");
$query->execute([$id]);
$skills=$query->fetchAll();
$pageTitle='Profil '. $student['name'];
$active='people';
require __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
 <a href="recommendations.php" class="text-green text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke rekomendasi</a>
 <section class="panel student-public-profile mt-3">
  <div class="d-flex flex-wrap align-items-center gap-3 mb-4"><?php if($student['foto']):?><img class="student-profile-avatar" src="<?=e($student['foto'])?>" alt="Foto <?=e($student['name'])?>"><?php else:?><span class="student-profile-avatar student-profile-initial"><?=e(strtoupper(substr($student['name'],0,1)))?></span><?php endif;?><div><div class="eyebrow">Profil mahasiswa</div><h1 class="h3 fw-bold mb-1"><?=e($student['name'])?></h1><p class="muted mb-0"><?=e($student['program_studi'])?> · Angkatan <?=e((string)$student['angkatan'])?></p><span class="small muted"><i class="bi bi-people"></i> <?=$student['followers']?> pengikut</span></div></div>
  <h2 class="h6 fw-bold">Tentang</h2><p><?=nl2br(e($student['bio']?:'Mahasiswa SkillBridge yang siap berkolaborasi.'))?></p>
  <h2 class="h6 fw-bold mt-4">Keahlian</h2><div class="d-flex flex-wrap gap-2"><?php foreach($skills as $skill):?><span class="skill-chip"><?=e($skill['skill_name'])?> · <?=e($skill['proficiency'])?></span><?php endforeach;?><?php if(!$skills):?><span class="muted small">Belum ada keahlian yang dicantumkan.</span><?php endif;?></div>
  <div class="d-flex flex-wrap gap-2 mt-4"><?php if($student['is_friend']):?><a class="btn btn-success" href="messages.php?with=<?=(int)$student['user_id']?>"><i class="bi bi-chat-dots me-1"></i> Kirim pesan pribadi</a><?php endif;?><form method="post" action="people.php"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)$student['user_id']?>"><input type="hidden" name="action" value="<?=$student['is_following']?'unfollow':'follow'?>"><button class="btn <?=$student['is_following']?'btn-outline-success':'btn-success'?>" type="submit"><?=$student['is_following']?'Berhenti mengikuti':'Ikuti mahasiswa'?></button></form></div>
 </section>
</div></div>
<?php require __DIR__.'/includes/footer.php';?>
