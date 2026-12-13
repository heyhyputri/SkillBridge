<?php
require_once __DIR__.'/config/app.php';
require_login();
$active='notifications';
$userId=(int)current_user()['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=$_POST['action']??'';
 if($action==='read-all'){
  $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0")->execute([$userId]);
  flash('success','Semua notifikasi ditandai sudah dibaca.');
 }elseif($action==='read'){
  $notificationId=filter_var($_POST['notification_id']??null,FILTER_VALIDATE_INT);
  if($notificationId===false||$notificationId<1)throw new RuntimeException('Notifikasi tidak valid.');
  $pdo->prepare("UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?")->execute([$notificationId,$userId]);
  flash('success','Notifikasi ditandai sudah dibaca.');
 }else{
  http_response_code(400);
  exit('Tindakan tidak valid.');
 }
 redirect('notifications.php');
}

$query=$pdo->prepare("SELECT notification_id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT 50");
$query->execute([$userId]);
$notifications=$query->fetchAll();
$countQuery=$pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$countQuery->execute([$userId]);
$unreadCount=(int)$countQuery->fetchColumn();
$pageTitle='Notifikasi';
require __DIR__.'/includes/header.php';
?>
<section class="notification-page-heading mb-4">
 <div><div class="eyebrow">Aktivitas akun</div><h1 class="h2 fw-bold mb-1">Notifikasi</h1><p class="muted mb-0">Ikuti kabar terbaru tentang publikasi, komentar, dan jejaringmu.</p></div>
 <?php if($unreadCount):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="read-all"><button class="btn btn-outline-success" type="submit"><i class="bi bi-check2-all me-1"></i> Tandai semua dibaca</button></form><?php endif;?>
</section>
<section class="panel notification-list-panel">
 <?php foreach($notifications as $notification):?>
 <article class="notification-item <?=$notification['is_read']?'':'is-unread'?>">
  <span class="notification-icon"><i class="bi <?=$notification['is_read']?'bi-bell':'bi-bell-fill'?>"></i></span>
  <div class="notification-copy"><p class="mb-1"><?=e($notification['message'])?></p><time class="small muted" datetime="<?=e(date('c',strtotime($notification['created_at'])))?>"><?=date('d M Y H:i',strtotime($notification['created_at']))?></time></div>
  <?php if(!$notification['is_read']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="<?=(int)$notification['notification_id']?>"><button class="btn btn-sm btn-outline-success" type="submit">Tandai dibaca</button></form><?php endif;?>
 </article>
 <?php endforeach;?>
 <?php if(!$notifications):?><div class="empty-state"><i class="bi bi-bell-slash fs-1 text-green"></i><h2 class="h5 mt-2">Belum ada notifikasi</h2><p class="muted mb-0">Aktivitas baru akan muncul di sini.</p></div><?php endif;?>
 <?php if(count($notifications)===50):?><p class="small muted text-center mt-3 mb-0">Menampilkan 50 notifikasi terbaru.</p><?php endif;?>
</section>
<?php require __DIR__.'/includes/footer.php';?>
