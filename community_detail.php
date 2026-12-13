<?php
require_once __DIR__.'/config/app.php'; require_login();
$cid=(int)($_GET['id']??0); $uid=(int)current_user()['user_id'];
$q=$pdo->prepare("SELECT c.*,u.name,(SELECT COUNT(*) FROM community_members cm WHERE cm.community_id=c.community_id) member_count,EXISTS(SELECT 1 FROM community_members cm WHERE cm.community_id=c.community_id AND cm.user_id=?) joined FROM communities c JOIN users u ON u.user_id=c.creator_id WHERE c.community_id=?");
$q->execute([$uid,$cid]);$community=$q->fetch();
if(!$community){http_response_code(404);exit('Komunitas tidak ditemukan.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'';
 if($action==='join'){
  $pdo->beginTransaction();
  $joinQuery=$pdo->prepare("INSERT IGNORE INTO community_members(community_id,user_id) VALUES(?,?)");
  $joinQuery->execute([$cid,$uid]);
  if($joinQuery->rowCount()>0&&(int)$community['creator_id']!==$uid)notify_user($pdo,(int)$community['creator_id'],current_user()['name'].' bergabung dengan komunitas '.$community['community_name'].'.');
  $pdo->commit();
 }
 elseif($action==='leave' && (int)$community['creator_id']!==$uid){$pdo->prepare("DELETE FROM community_members WHERE community_id=? AND user_id=?")->execute([$cid,$uid]);}
 elseif($action==='discussion' && $community['joined']){$title=trim($_POST['title']??'');$content=trim($_POST['content']??'');if($title!==''&&$content!==''){$pdo->prepare("INSERT INTO community_posts(community_id,user_id,title,content) VALUES(?,?,?,?)")->execute([$cid,$uid,$title,$content]);flash('success','Diskusi berhasil diterbitkan.');}}
 redirect('community_detail.php?id='.$cid);
}
$q=$pdo->prepare("SELECT cp.*,u.name FROM community_posts cp JOIN users u ON u.user_id=cp.user_id WHERE cp.community_id=? ORDER BY cp.created_at DESC");$q->execute([$cid]);$discussions=$q->fetchAll();
$pageTitle=$community['community_name'];$active='communities';require __DIR__.'/includes/header.php';?>
<div class="community-banner mb-4"><a href="communities.php" class="text-success text-decoration-none small"><i class="bi bi-arrow-left"></i> Semua komunitas</a><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-3"><div><div class="eyebrow">Ruang kolaborasi</div><h1 class="h2 fw-bold"><?=e($community['community_name'])?></h1><p class="mb-2 muted"><?=e($community['description'])?></p><span class="small muted"><i class="bi bi-people"></i> <?=$community['member_count']?> anggota · dibuat oleh <?=e($community['name'])?></span></div><div><?php if($community['joined']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="leave"><button class="btn btn-outline-success">Keluar komunitas</button></form><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="join"><button class="btn btn-success">Gabung komunitas</button></form><?php endif;?></div></div></div>
<div class="row g-4"><div class="col-lg-4"><?php if($community['joined']):?><div class="panel"><h5 class="fw-bold">Mulai diskusi</h5><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="discussion"><div class="mb-3"><label class="form-label">Judul topik</label><input class="form-control" name="title" maxlength="180" required></div><div class="mb-3"><label class="form-label">Isi diskusi</label><textarea class="form-control" name="content" rows="5" required></textarea></div><button class="btn btn-success w-100">Terbitkan diskusi</button></form></div><?php else:?><div class="panel"><i class="bi bi-chat-square-text fs-2 text-green"></i><h5 class="fw-bold mt-2">Diskusi anggota</h5><p class="muted small">Gabung komunitas untuk membuat topik dan berpartisipasi dalam diskusi.</p></div><?php endif;?></div><div class="col-lg-8"><div class="section-heading"><div><div class="eyebrow">Knowledge exchange</div><h2 class="h4 fw-bold mb-0">Diskusi komunitas</h2></div><span class="tag"><?=count($discussions)?> topik</span></div><?php foreach($discussions as $d):?><article class="feed-card"><div class="feed-meta mb-2"><b><?=e($d['name'])?></b> · <?=date('d M Y H:i',strtotime($d['created_at']))?></div><h5 class="fw-bold"><?=e($d['title'])?></h5><p class="mb-0"><?=nl2br(e($d['content']))?></p></article><?php endforeach;?><?php if(!$discussions):?><div class="empty-state">Belum ada diskusi. Jadilah orang pertama yang memulai percakapan.</div><?php endif;?></div></div>
<?php require __DIR__.'/includes/footer.php';?>