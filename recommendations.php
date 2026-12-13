<?php
require_once __DIR__.'/config/app.php';
require_login();
$active='recommendations';
$userId=(int)current_user()['user_id'];

$profileQuery=$pdo->prepare("SELECT p.program_studi,p.bio,GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR '|||') skills FROM student_profiles p LEFT JOIN user_skills us ON us.user_id=p.user_id LEFT JOIN skills s ON s.skill_id=us.skill_id WHERE p.user_id=? GROUP BY p.user_id,p.program_studi,p.bio");
$profileQuery->execute([$userId]);
$myProfile=$profileQuery->fetch();
$mySkills=$myProfile&&$myProfile['skills']?array_filter(explode('|||',$myProfile['skills'])):[];
$stopWords=['yang','dan','atau','untuk','dari','dengan','pada','dalam','ini','itu','saya','kami','kita','mahasiswa','skillbridge','adalah','akan','dapat','bisa','serta','the','and','with','for'];
$keywords=function(?string $text)use($stopWords):array{
 $words=preg_split('/[^\p{L}\p{N}]+/u',mb_strtolower($text??'','UTF-8'),-1,PREG_SPLIT_NO_EMPTY);
 return array_values(array_unique(array_filter($words,static function($word)use($stopWords){return mb_strlen($word)>=4&&!in_array($word,$stopWords,true);})));
};
$myBioWords=$keywords($myProfile['bio']??'');
$peopleQuery=$pdo->prepare("SELECT u.user_id,u.name,p.program_studi,p.angkatan,p.bio,p.foto,GROUP_CONCAT(DISTINCT s.skill_name ORDER BY s.skill_name SEPARATOR '|||') skills,(SELECT COUNT(*) FROM user_follows f WHERE f.followed_id=u.user_id) followers,EXISTS(SELECT 1 FROM user_follows f WHERE f.follower_id=? AND f.followed_id=u.user_id) is_following,EXISTS(SELECT 1 FROM user_follows a JOIN user_follows b ON b.follower_id=a.followed_id AND b.followed_id=a.follower_id WHERE a.follower_id=? AND a.followed_id=u.user_id) is_friend FROM users u JOIN student_profiles p ON p.user_id=u.user_id LEFT JOIN user_skills us ON us.user_id=u.user_id LEFT JOIN skills s ON s.skill_id=us.skill_id WHERE u.status='active' AND u.user_id<>? GROUP BY u.user_id,u.name,p.program_studi,p.angkatan,p.bio,p.foto ORDER BY u.name");
$peopleQuery->execute([$userId,$userId,$userId]);
$recommendations=[];
foreach($peopleQuery->fetchAll() as $person){
 $personSkills=$person['skills']?array_filter(explode('|||',$person['skills'])):[];
 $mySkillMap=[];
 foreach($mySkills as $skill)$mySkillMap[mb_strtolower($skill,'UTF-8')]=$skill;
 $sharedSkills=[];
 foreach($personSkills as $skill)if(isset($mySkillMap[mb_strtolower($skill,'UTF-8')]))$sharedSkills[]=$mySkillMap[mb_strtolower($skill,'UTF-8')];
 $sameProgram=$myProfile&&trim((string)$myProfile['program_studi'])!==''&&mb_strtolower(trim($myProfile['program_studi']))===mb_strtolower(trim($person['program_studi']));
 $sharedTopics=array_values(array_intersect($myBioWords,$keywords($person['bio']??'')));
 $skillScore=$mySkills?65*count($sharedSkills)/count($mySkills):0;
 $programScore=$sameProgram?25:0;
 $topicScore=$myBioWords?10*count($sharedTopics)/count($myBioWords):0;
 $person['match_score']=(int)round(min(100,$skillScore+$programScore+$topicScore));
 $person['shared_skills']=$sharedSkills;
 $person['same_program']=$sameProgram;
 $person['shared_topics']=array_slice($sharedTopics,0,4);
 $recommendations[]=$person;
}
usort($recommendations,static function($a,$b){
 $scoreOrder=$b['match_score']<=>$a['match_score'];
 if($scoreOrder!==0)return $scoreOrder;
 $followerOrder=(int)$b['followers']<=>(int)$a['followers'];
 return $followerOrder!==0?$followerOrder:strcmp($a['name'],$b['name']);
});
$recommendations=array_slice($recommendations,0,20);

$pageTitle='Rekomendasi Mahasiswa';
require __DIR__.'/includes/header.php';
?>
<section class="recommendation-hero mb-4">
 <div><div class="eyebrow">AI pencocokan bidang</div><h1 class="h2 fw-bold mb-2">Rekan yang cocok untukmu</h1><p class="mb-0 muted">Rekomendasi dijelaskan dari kesamaan keahlian, program studi, dan topik profil—tanpa mengirim data profil ke layanan AI pihak ketiga.</p></div>
 <span class="recommendation-hero-icon"><i class="bi bi-stars"></i></span>
</section>
<?php if(!$myProfile):?>
 <div class="panel recommendation-empty"><i class="bi bi-person-vcard fs-1 text-green"></i><h2 class="h5 mt-2">Lengkapi profil untuk memulai</h2><p class="muted">Tambahkan program studi, bio, dan keahlian agar rekomendasi sesuai bidangmu.</p><a class="btn btn-success" href="profile.php">Lengkapi profil</a></div>
<?php else:?>
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><p class="muted mb-0">Berdasarkan <?=count($mySkills)?> keahlian · <?=e($myProfile['program_studi'])?></p><a class="btn btn-sm btn-outline-success" href="profile.php"><i class="bi bi-pencil me-1"></i> Perbarui minat</a></div>
 <div class="row g-3">
  <?php foreach($recommendations as $person):?>
  <div class="col-md-6 col-xl-4"><article class="recommendation-card h-100">
   <div class="d-flex align-items-center gap-3 mb-3"><?php if($person['foto']):?><img class="avatar" src="<?=e($person['foto'])?>" alt="Foto <?=e($person['name'])?>" loading="lazy"><?php else:?><span class="avatar"><?=e(strtoupper(substr($person['name'],0,1)))?></span><?php endif;?><div class="min-w-0"><h2 class="h6 fw-bold mb-1 text-truncate"><?=e($person['name'])?></h2><div class="small muted"><?=e($person['program_studi'])?> · <?=e((string)$person['angkatan'])?></div></div></div>
   <div class="recommendation-match"><span>Kecocokan profil</span><strong><?=$person['match_score']?>%</strong></div>
   <div class="recommendation-reasons">
    <?php if($person['shared_skills']):?><p><i class="bi bi-check-circle-fill"></i> Keahlian sama: <?=e(implode(', ',$person['shared_skills']))?></p><?php endif;?>
    <?php if($person['same_program']):?><p><i class="bi bi-mortarboard-fill"></i> Program studi sama</p><?php endif;?>
    <?php if($person['shared_topics']):?><p><i class="bi bi-chat-square-text-fill"></i> Topik profil: <?=e(implode(', ',$person['shared_topics']))?></p><?php endif;?>
    <?php if(!$person['match_score']):?><p class="muted">Belum ada kecocokan terukur; lengkapi keahlian dan bio untuk rekomendasi yang lebih relevan.</p><?php endif;?>
   </div>
   <div class="d-flex flex-wrap gap-2 mt-auto"><a class="btn btn-sm btn-outline-success" href="student.php?id=<?=(int)$person['user_id']?>">Lihat profil</a><?php if($person['is_friend']):?><a class="btn btn-sm btn-success" href="messages.php?with=<?=(int)$person['user_id']?>"><i class="bi bi-chat-dots me-1"></i> Pesan</a><?php elseif(!$person['is_following']):?><a class="btn btn-sm btn-outline-secondary" href="people.php">Ikuti untuk terhubung</a><?php endif;?></div>
  </article></div>
  <?php endforeach;?>
  <?php if(!$recommendations):?><div class="col-12"><div class="empty-state">Belum ada mahasiswa lain yang memiliki profil aktif.</div></div><?php endif;?>
 </div>
<?php endif;?>
<?php require __DIR__.'/includes/footer.php';?>
