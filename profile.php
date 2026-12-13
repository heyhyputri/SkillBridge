<?php
require_once __DIR__.'/config/app.php';
require_login();
$uid=(int)current_user()['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  $bio=trim($_POST['bio']??'');
  $prodi=trim($_POST['program_studi']??'');
  $angkatan=(int)($_POST['angkatan']??0);
  $foto=upload_file($_FILES['foto']??[],'profiles',['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']);
  $sql="UPDATE student_profiles SET bio=?,program_studi=?,angkatan=?";
  $args=[$bio,$prodi,$angkatan];
  if($foto){$sql.=",foto=?";$args[]=$foto;}
  $sql.=" WHERE user_id=?";
  $args[]=$uid;
  $pdo->prepare($sql)->execute($args);

  $skills=array_filter(array_map('trim',explode(',',$_POST['skills']??'')));
  $pdo->prepare("DELETE FROM user_skills WHERE user_id=?")->execute([$uid]);
  foreach(array_unique($skills) as $skill){
   $pdo->prepare("INSERT IGNORE INTO skills(skill_name) VALUES(?)")->execute([$skill]);
   $query=$pdo->prepare("SELECT skill_id FROM skills WHERE skill_name=?");
   $query->execute([$skill]);
   $skillId=$query->fetchColumn();
   if($skillId)$pdo->prepare("INSERT IGNORE INTO user_skills(user_id,skill_id,proficiency) VALUES(?,?, 'Menengah')")->execute([$uid,$skillId]);
  }
  flash('success','Profil berhasil diperbarui.');
  redirect('profile.php');
 }catch(Throwable $e){$error=$e->getMessage();}
}

$query=$pdo->prepare("SELECT u.name,u.email,p.* FROM users u JOIN student_profiles p ON p.user_id=u.user_id WHERE u.user_id=?");
$query->execute([$uid]);
$profile=$query->fetch();
$query=$pdo->prepare("SELECT s.skill_name FROM user_skills us JOIN skills s ON s.skill_id=us.skill_id WHERE us.user_id=?");
$query->execute([$uid]);
$skills=implode(', ',$query->fetchAll(PDO::FETCH_COLUMN));
$pageTitle='Profil';
require __DIR__.'/includes/header.php';
?>
<section class="profile-page-heading">
 <div class="eyebrow">Ruang personalmu</div>
 <h1>Bangun profil yang bercerita.</h1>
 <p>Kenalkan minat, keahlian, dan perjalanan akademikmu kepada komunitas SkillBridge.</p>
</section>

<div class="row g-4 align-items-start profile-layout">
 <aside class="col-lg-4">
  <section class="profile-summary-card">
   <div class="profile-cover">
    <span class="profile-cover-label"><i class="bi bi-stars"></i> Profil akademik</span>
   </div>
   <div class="profile-summary-body">
    <div class="profile-avatar-wrap">
     <?php if($profile['foto']):?>
      <img class="profile-avatar" src="<?=e($profile['foto'])?>" alt="Foto profil <?=e($profile['name'])?>">
     <?php else:?>
      <div class="profile-avatar profile-initial"><?=e(strtoupper(substr($profile['name'],0,1)))?></div>
     <?php endif;?>
    </div>
    <span class="profile-member-badge"><i class="bi bi-patch-check-fill"></i> Anggota SkillBridge</span>
    <h2><?=e($profile['name'])?></h2>
    <p class="profile-summary-program"><?=e($profile['program_studi'])?></p>
    <div class="profile-info-list">
     <div><span class="profile-info-icon"><i class="bi bi-envelope"></i></span><span><?=e($profile['email'])?></span></div>
     <div><span class="profile-info-icon"><i class="bi bi-mortarboard"></i></span><span>Angkatan <?=e((string)$profile['angkatan'])?></span></div>
    </div>
    <div class="profile-summary-note"><i class="bi bi-lightbulb"></i><span>Profil yang lengkap membantu teman kampus menemukan kolaborator dengan minat yang sama.</span></div>
   </div>
  </section>
 </aside>

 <section class="col-lg-8">
  <div class="panel profile-edit-panel">
   <div class="profile-form-heading">
    <span class="profile-form-icon"><i class="bi bi-pencil-square"></i></span>
    <div><div class="eyebrow">Identitas akademik</div><h2>Edit profil</h2><p>Perbarui informasi supaya profilmu selalu mencerminkan dirimu.</p></div>
   </div>
   <?php if(isset($error)):?><div class="alert alert-danger profile-alert"><?=e($error)?></div><?php endif;?>
   <form method="post" enctype="multipart/form-data" id="profileForm" data-profile-form>
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <div class="profile-form-section">
     <div class="profile-section-heading"><span>01</span><div><h3>Informasi studi</h3><p>Detail dasar perjalanan akademikmu.</p></div></div>
     <div class="row g-3">
      <div class="col-md-8"><label class="form-label" for="programStudi">Program studi</label><div class="profile-input-wrap"><i class="bi bi-book"></i><input class="form-control" id="programStudi" name="program_studi" value="<?=e($profile['program_studi'])?>" placeholder="Contoh: Manajemen Informatika" required></div></div>
      <div class="col-md-4"><label class="form-label" for="angkatan">Angkatan</label><div class="profile-input-wrap"><i class="bi bi-calendar3"></i><input class="form-control" id="angkatan" type="number" name="angkatan" value="<?=e((string)$profile['angkatan'])?>" required></div></div>
     </div>
    </div>
    <div class="profile-form-section">
     <div class="profile-section-heading"><span>02</span><div><h3>Ceritakan tentangmu</h3><p>Bagikan minat, pengalaman, atau tujuan yang sedang kamu kejar.</p></div></div>
     <div class="mb-3"><label class="form-label" for="profileBio">Tentang saya</label><textarea class="form-control" id="profileBio" rows="4" name="bio" placeholder="Contoh: Saya tertarik pada pengembangan web dan ingin berkolaborasi membuat solusi digital untuk pertanian..."><?=e($profile['bio'])?></textarea><div class="form-text">Tulis singkat dan jelas agar orang lain mudah mengenalmu.</div></div>
     <div><label class="form-label" for="profileSkills">Keahlian</label><div class="profile-input-wrap"><i class="bi bi-stars"></i><input class="form-control" id="profileSkills" name="skills" value="<?=e($skills)?>" placeholder="PHP, Desain UI/UX, Public Speaking"></div><div class="form-text">Pisahkan tiap keahlian dengan koma.</div></div>
    </div>
    <div class="profile-form-section profile-photo-section">
     <div class="profile-section-heading"><span>03</span><div><h3>Foto profil</h3><p>Pilih foto, lalu atur bagian yang ingin ditampilkan.</p></div></div>
     <div class="photo-upload-card">
      <label class="form-label" for="profilePhotoInput">Pilih foto baru</label>
      <input class="form-control photo-file-input" type="file" id="profilePhotoInput" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="photoFileHelp photoCropError">
      <div class="form-text" id="photoFileHelp">JPG, PNG, atau WEBP · Maksimal 5 MB. Kamu bisa memperbesar dan menggeser foto sebelum menyimpan.</div>
      <div class="photo-crop-error" id="photoCropError" role="alert" hidden></div>
      <div class="photo-crop-editor" id="photoCropEditor" hidden>
       <div class="photo-crop-preview-wrap">
        <div class="photo-crop-stage" id="photoCropStage" tabindex="0" role="img" aria-label="Pratinjau area foto profil; seret foto atau gunakan tombol panah untuk mengatur posisinya">
         <img id="photoCropImage" alt="Pratinjau foto yang dipilih">
         <span class="photo-crop-ring" aria-hidden="true"></span>
        </div>
        <div class="photo-crop-caption"><i class="bi bi-crop"></i> Area lingkaran adalah bagian yang akan terlihat.</div>
       </div>
       <div class="photo-crop-controls">
        <div class="photo-crop-title"><span><i class="bi bi-arrows-move"></i> Atur posisi & ukuran</span><output id="photoZoomValue" for="photoZoom">100%</output></div>
        <label class="form-label" for="photoZoom">Perbesaran foto</label>
        <div class="photo-zoom-control"><i class="bi bi-dash-circle"></i><input type="range" id="photoZoom" min="100" max="300" step="1" value="100" aria-label="Perbesaran foto"><i class="bi bi-plus-circle"></i></div>
        <p class="photo-crop-instructions" id="photoCropInstructions">Seret foto di dalam lingkaran untuk mengatur posisi. Kamu juga bisa fokus ke pratinjau lalu menekan tombol panah.</p>
        <div class="photo-crop-ready"><i class="bi bi-check-circle-fill"></i> Pratinjau foto siap disimpan.</div>
       </div>
      </div>
     </div>
    </div>
    <div class="profile-save-row"><span><i class="bi bi-shield-check"></i> Foto hanya disimpan setelah kamu menekan tombol simpan.</span><button class="btn btn-success profile-save-button" type="submit"><i class="bi bi-check2-circle me-1"></i> Simpan perubahan</button></div>
   </form>
  </div>
 </section>
</div>
<?php require __DIR__.'/includes/footer.php';?>
