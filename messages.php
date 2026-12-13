<?php
require_once __DIR__.'/config/app.php';
require_login();
$active='messages';
$userId=(int)current_user()['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $recipientId=filter_var($_POST['recipient_id']??null,FILTER_VALIDATE_INT);
 $messageValue=$_POST['message_text']??null;
 if($recipientId===false||$recipientId<1||$recipientId===$userId||!is_string($messageValue)){
  flash('danger','Data pesan tidak valid.');
  redirect('messages.php');
 }
 $message=trim($messageValue);
 if($message===''||mb_strlen($message)>2000){
  flash('danger','Pesan wajib diisi dan maksimal 2.000 karakter.');
  redirect('messages.php?with='.$recipientId);
 }
 $pdo->beginTransaction();
 $friendLock=$pdo->prepare('SELECT a.follow_id FROM user_follows a JOIN user_follows b ON b.follower_id=a.followed_id AND b.followed_id=a.follower_id WHERE a.follower_id=? AND a.followed_id=? ORDER BY a.follow_id FOR UPDATE');
 $friendLock->execute([$userId,$recipientId]);
 $recipientQuery=$pdo->prepare("SELECT user_id,name FROM users WHERE user_id=? AND status='active'");
 $recipientQuery->execute([$recipientId]);
 $recipient=$recipientQuery->fetch();
 if(!$friendLock->fetchColumn()||!$recipient){
  $pdo->rollBack();
  flash('warning','Pesan pribadi hanya tersedia di antara mahasiswa aktif yang saling mengikuti.');
  redirect('messages.php');
 }
 $pdo->prepare("INSERT INTO private_messages(sender_id,recipient_id,message_text) VALUES(?,?,?)")->execute([$userId,$recipientId,$message]);
 notify_user($pdo,$recipientId,current_user()['name'].' mengirim pesan pribadi.');
 $pdo->commit();
 redirect('messages.php?with='.$recipientId);
}

$recipientValue=$_GET['with']??null;
$recipientId=$recipientValue===null?null:filter_var($recipientValue,FILTER_VALIDATE_INT);
if($recipientId!==null&&($recipientId===false||$recipientId<1||$recipientId===$userId)){
 http_response_code(404);
 exit('Percakapan tidak ditemukan.');
}

$recipient=null;
$messages=[];
$threads=[];
if($recipientId!==null){
 if(!are_mutually_following($pdo,$userId,$recipientId)){
  http_response_code(403);
  exit('Pesan pribadi hanya tersedia di antara mahasiswa yang saling mengikuti.');
 }
 $recipientQuery=$pdo->prepare("SELECT user_id,name FROM users WHERE user_id=? AND status='active'");
 $recipientQuery->execute([$recipientId]);
 $recipient=$recipientQuery->fetch();
 if(!$recipient){http_response_code(404);exit('Pengguna tidak ditemukan.');}
 $pdo->prepare("UPDATE private_messages SET read_at=NOW() WHERE sender_id=? AND recipient_id=? AND read_at IS NULL")->execute([$recipientId,$userId]);
 $messageQuery=$pdo->prepare("SELECT m.message_id,m.sender_id,m.message_text,m.created_at,u.name sender_name FROM private_messages m JOIN users u ON u.user_id=m.sender_id WHERE (m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?) ORDER BY m.created_at DESC,m.message_id DESC LIMIT 100");
 $messageQuery->execute([$userId,$recipientId,$recipientId,$userId]);
 $messages=array_reverse($messageQuery->fetchAll());
}else{
 $threadQuery=$pdo->prepare("SELECT u.user_id,u.name,(SELECT MAX(m.created_at) FROM private_messages m WHERE (m.sender_id=? AND m.recipient_id=u.user_id) OR (m.sender_id=u.user_id AND m.recipient_id=?)) last_message,(SELECT m.message_text FROM private_messages m WHERE (m.sender_id=? AND m.recipient_id=u.user_id) OR (m.sender_id=u.user_id AND m.recipient_id=?) ORDER BY m.created_at DESC,m.message_id DESC LIMIT 1) last_text,(SELECT COUNT(*) FROM private_messages m WHERE m.sender_id=u.user_id AND m.recipient_id=? AND m.read_at IS NULL) unread_count FROM users u WHERE u.status='active' AND u.user_id<>? AND EXISTS(SELECT 1 FROM user_follows a JOIN user_follows b ON b.follower_id=a.followed_id AND b.followed_id=a.follower_id WHERE a.follower_id=? AND a.followed_id=u.user_id) AND EXISTS(SELECT 1 FROM private_messages m WHERE (m.sender_id=? AND m.recipient_id=u.user_id) OR (m.sender_id=u.user_id AND m.recipient_id=?)) ORDER BY last_message DESC LIMIT 50");
 $threadQuery->execute([$userId,$userId,$userId,$userId,$userId,$userId,$userId,$userId,$userId]);
 $threads=$threadQuery->fetchAll();
}

$pageTitle=$recipient?'Pesan dengan '.$recipient['name']:'Pesan pribadi';
require __DIR__.'/includes/header.php';
?>
<div class="row g-4">
 <aside class="col-lg-4">
  <section class="panel message-inbox-panel">
   <div class="eyebrow">Percakapan privat</div><h1 class="h4 fw-bold">Pesan pribadi</h1>
   <p class="small muted">Hanya dapat dimulai jika kalian sudah saling mengikuti.</p>
   <?php if($threads):?><div class="message-thread-list">
    <?php foreach($threads as $thread):?><a class="message-thread-link <?=$recipientId===(int)$thread['user_id']?'active':''?>" href="messages.php?with=<?=(int)$thread['user_id']?>"><span class="avatar"><?=e(strtoupper(substr($thread['name'],0,1)))?></span><span class="message-thread-copy"><b><?=e($thread['name'])?></b><small><?=e(mb_strimwidth($thread['last_text'],0,65,'…'))?></small><time><?=date('d M H:i',strtotime($thread['last_message']))?></time></span><?php if((int)$thread['unread_count']>0):?><span class="badge text-bg-success"><?=$thread['unread_count']?></span><?php endif;?></a><?php endforeach;?>
   </div><?php else:?><div class="message-empty muted small">Belum ada percakapan. Buka profil teman yang saling mengikuti untuk memulai pesan.</div><?php endif;?>
   <a class="btn btn-sm btn-outline-success w-100 mt-3" href="people.php"><i class="bi bi-people me-1"></i> Temukan teman</a>
  </section>
 </aside>
 <section class="col-lg-8">
  <?php if($recipient):?>
  <div class="panel message-conversation">
   <header class="message-conversation-header"><div><div class="eyebrow">Percakapan pribadi</div><h2 class="h5 fw-bold mb-0"><?=e($recipient['name'])?></h2></div><a class="btn btn-sm btn-outline-success" href="student.php?id=<?=(int)$recipientId?>">Lihat profil</a></header>
   <div class="message-list" aria-live="polite">
    <?php foreach($messages as $message):?><article class="message-bubble <?=(int)$message['sender_id']===$userId?'message-mine':'message-theirs'?>"><div><?=nl2br(e($message['message_text']))?></div><time datetime="<?=e(date('c',strtotime($message['created_at'])))?>"><?=date('d M Y H:i',strtotime($message['created_at']))?></time></article><?php endforeach;?>
    <?php if(!$messages):?><p class="message-empty muted">Percakapan baru. Sapa temanmu dengan pesan yang sopan.</p><?php endif;?>
   </div>
   <form method="post" class="message-compose">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="recipient_id" value="<?=(int)$recipientId?>">
    <label class="visually-hidden" for="privateMessage">Tulis pesan pribadi</label><textarea class="form-control" id="privateMessage" name="message_text" rows="3" maxlength="2000" placeholder="Tulis pesan pribadi..." required></textarea>
    <button class="btn btn-success mt-2" type="submit"><i class="bi bi-send me-1"></i> Kirim pesan</button>
   </form>
   <?php if(count($messages)===100):?><p class="small muted mt-2 mb-0">Menampilkan 100 pesan terakhir.</p><?php endif;?>
  </div>
  <?php else:?>
  <div class="panel message-empty-state"><i class="bi bi-chat-dots fs-1 text-green"></i><h2 class="h5 mt-2">Pilih percakapan</h2><p class="muted mb-0">Pesan pribadi hanya tersedia setelah kalian saling mengikuti. Percakapan baru dapat dimulai dari profil teman.</p></div>
  <?php endif;?>
 </section>
</div>
<?php require __DIR__.'/includes/footer.php';?>
