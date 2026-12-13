<?php
require_once __DIR__.'/../config/app.php';
require_admin();

$allowedStatuses=['pending','reviewed','rejected'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $reportId=filter_var($_POST['report_id']??null,FILTER_VALIDATE_INT);
 $action=$_POST['action']??'';
 if($reportId===false||$reportId<1)throw new RuntimeException('Laporan tidak valid.');
 $reportQuery=$pdo->prepare("SELECT report_id,post_id,reporter_id,status FROM reports WHERE report_id=?");
 $reportQuery->execute([$reportId]);
 $report=$reportQuery->fetch();
 if(!$report){
  flash('warning','Laporan sudah tidak tersedia.');
 }elseif($action==='status'){
  $status=$_POST['status']??'';
  if(!is_string($status)||!in_array($status,$allowedStatuses,true))throw new RuntimeException('Status laporan tidak valid.');
  $pdo->beginTransaction();
  $pdo->prepare("UPDATE reports SET status=? WHERE report_id=?")->execute([$status,$reportId]);
  if($report['status']!==$status){
   $label=['pending'=>'menunggu peninjauan','reviewed'=>'sudah ditinjau','rejected'=>'ditolak'][$status];
   notify_user($pdo,(int)$report['reporter_id'],'Status laporan Anda atas publikasi #'.(int)$report['post_id'].' '.$label.'.');
  }
  audit_event($pdo,(int)current_user()['user_id'],'report.status_changed','report',$reportId,'status='.$status);
  $pdo->commit();
  flash('success','Status laporan diperbarui.');
 }elseif($action==='remove-post'){
  $reporters=$pdo->prepare("SELECT DISTINCT reporter_id FROM reports WHERE post_id=?");
  $reporters->execute([$report['post_id']]);
  $pdo->beginTransaction();
  foreach($reporters->fetchAll(PDO::FETCH_COLUMN) as $reporterId){
   if((int)$reporterId!==(int)current_user()['user_id'])notify_user($pdo,(int)$reporterId,'Publikasi #'.(int)$report['post_id'].' yang Anda laporkan telah dihapus oleh administrator.');
  }
  $pdo->prepare("DELETE FROM posts WHERE post_id=?")->execute([$report['post_id']]);
  audit_event($pdo,(int)current_user()['user_id'],'report.publication_removed','post',(int)$report['post_id'],'report_id='.$reportId);
  $pdo->commit();
  flash('success','Publikasi dihapus dan laporan terkait ditutup.');
 }else{
  http_response_code(400);
  exit('Tindakan tidak valid.');
 }
 redirect('reports.php');
}

$statusValue=$_GET['status']??'';
$status=is_string($statusValue)&&in_array($statusValue,$allowedStatuses,true)?$statusValue:'';
$searchValue=$_GET['q']??'';
$search=is_scalar($searchValue)?trim((string)$searchValue):'';
if(mb_strlen($search)>100)$search=mb_substr($search,0,100);
$pageValue=$_GET['page']??1;
$page=is_scalar($pageValue)&&ctype_digit((string)$pageValue)?max(1,(int)$pageValue):1;
$pageSize=10;
$conditions=[];
$params=[];
if($status!==''){$conditions[]='r.status=:status';$params['status']=$status;}
if($search!==''){
 $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
 $conditions[]="(p.title LIKE :search_title ESCAPE '!' OR r.reason LIKE :search_reason ESCAPE '!' OR reporter.name LIKE :search_reporter ESCAPE '!')";
 $params['search_title']=$pattern;
 $params['search_reason']=$pattern;
 $params['search_reporter']=$pattern;
}
$where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
$countQuery=$pdo->prepare("SELECT COUNT(*) FROM reports r JOIN posts p ON p.post_id=r.post_id JOIN users reporter ON reporter.user_id=r.reporter_id".$where);
$countQuery->execute($params);
$totalReports=(int)$countQuery->fetchColumn();
$totalPages=max(1,(int)ceil($totalReports/$pageSize));
$page=min($page,$totalPages);
$offset=($page-1)*$pageSize;

$query=$pdo->prepare("SELECT r.report_id,r.reporter_id,r.post_id,r.reason,r.status,r.created_at,reporter.name reporter_name,p.title,p.user_id author_id,author.name author_name FROM reports r JOIN posts p ON p.post_id=r.post_id JOIN users reporter ON reporter.user_id=r.reporter_id JOIN users author ON author.user_id=p.user_id".$where." ORDER BY FIELD(r.status,'pending','reviewed','rejected'),r.created_at DESC,r.report_id DESC LIMIT :limit OFFSET :offset");
foreach($params as $name=>$value)$query->bindValue(':'.$name,$value,PDO::PARAM_STR);
$query->bindValue(':limit',$pageSize,PDO::PARAM_INT);
$query->bindValue(':offset',$offset,PDO::PARAM_INT);
$query->execute();
$reports=$query->fetchAll();
$counts=['pending'=>0,'reviewed'=>0,'rejected'=>0];
foreach($pdo->query("SELECT status,COUNT(*) total FROM reports GROUP BY status")->fetchAll() as $row)$counts[$row['status']]=(int)$row['total'];
$pageUrl=function(int $targetPage)use($status,$search):string{
 $query=[];
 if($status!=='')$query['status']=$status;
 if($search!=='')$query['q']=$search;
 $query['page']=$targetPage;
 return 'reports.php?'.http_build_query($query);
};
$statusLabels=['pending'=>'Menunggu','reviewed'=>'Ditinjau','rejected'=>'Ditolak'];
$pageTitle='Moderasi laporan';
require __DIR__.'/../includes/header.php';
?>
<section class="admin-welcome mb-4">
 <div><div class="eyebrow">Area administrator</div><h1 class="h2 fw-bold mb-2">Moderasi laporan</h1><p class="muted mb-0">Tinjau laporan publikasi, perbarui status, atau hapus konten yang melanggar aturan.</p></div>
 <a class="btn btn-outline-success" href="index.php"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
</section>
<div class="row g-3 mb-4">
 <?php foreach(['pending'=>'Menunggu','reviewed'=>'Ditinjau','rejected'=>'Ditolak'] as $key=>$label):?>
 <div class="col-sm-4"><div class="stat-card h-100"><div class="muted small"><?=e($label)?></div><div class="fs-2 fw-bold <?=$key==='pending'?'text-danger':'text-green'?>"><?=$counts[$key]?></div></div></div>
 <?php endforeach;?>
</div>
<section class="panel">
 <form method="get" class="row g-2 align-items-center mb-3">
  <div class="col-md"><label class="visually-hidden" for="reportSearch">Cari laporan</label><input class="form-control" id="reportSearch" name="q" value="<?=e($search)?>" maxlength="100" placeholder="Cari judul, alasan, atau pelapor"></div>
  <div class="col-sm-5 col-md-3"><label class="visually-hidden" for="reportStatus">Status laporan</label><select class="form-select" id="reportStatus" name="status"><option value="">Semua status</option><?php foreach($statusLabels as $key=>$label):?><option value="<?=e($key)?>" <?=$status===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></div>
  <div class="col-sm-auto"><button class="btn btn-success" type="submit"><i class="bi bi-search me-1"></i> Cari</button></div>
  <?php if($search!==''||$status!==''):?><div class="col-sm-auto"><a class="btn btn-outline-secondary" href="reports.php">Reset</a></div><?php endif;?>
 </form>
 <p class="small muted" role="status">Menampilkan <?=$totalReports?> laporan<?=($search!==''||$status!=='')?' sesuai filter':''?>.</p>
 <div class="d-grid gap-3">
  <?php foreach($reports as $report):?>
  <article class="report-review-card">
   <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
    <div><span class="badge text-bg-<?=$report['status']==='pending'?'danger':($report['status']==='reviewed'?'success':'secondary')?>"><?=e($statusLabels[$report['status']])?></span><h2 class="h5 fw-bold mt-2 mb-1"><a href="../publication_detail.php?id=<?=(int)$report['post_id']?>" class="text-decoration-none"><?=e($report['title'])?></a></h2><p class="small muted mb-0">Dilaporkan oleh <?=e($report['reporter_name'])?> · Penulis <?=e($report['author_name'])?> · <?=date('d M Y H:i',strtotime($report['created_at']))?></p></div>
    <span class="small muted">#<?=(int)$report['report_id']?></span>
   </div>
   <p class="report-reason mt-3 mb-3"><?=nl2br(e($report['reason']))?></p>
   <div class="d-flex flex-wrap gap-2">
    <form method="post" class="d-flex flex-wrap gap-2">
     <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="report_id" value="<?=(int)$report['report_id']?>">
     <label class="visually-hidden" for="reportStatus<?=(int)$report['report_id']?>">Status laporan #<?=(int)$report['report_id']?></label>
     <select class="form-select form-select-sm" id="reportStatus<?=(int)$report['report_id']?>" name="status"><?php foreach($statusLabels as $key=>$label):?><option value="<?=e($key)?>" <?=$report['status']===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select>
     <button class="btn btn-sm btn-outline-success" type="submit">Simpan status</button>
    </form>
    <form method="post" data-confirm="Hapus publikasi ini? Laporan terkait juga akan dihapus.">
     <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="remove-post"><input type="hidden" name="report_id" value="<?=(int)$report['report_id']?>">
     <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i> Hapus publikasi</button>
    </form>
   </div>
  </article>
  <?php endforeach;?>
  <?php if(!$reports):?><div class="empty-state"><i class="bi bi-flag fs-1 text-green"></i><h2 class="h5 mt-2">Tidak ada laporan</h2><p class="muted mb-0">Belum ada laporan yang cocok dengan pilihan filter.</p></div><?php endif;?>
 </div>
 <?php if($totalPages>1):?><nav class="mt-4" aria-label="Halaman laporan"><ul class="pagination justify-content-center mb-0">
  <li class="page-item <?=$page<=1?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(max(1,$page-1))?>" aria-label="Halaman sebelumnya">‹</a></li>
  <?php $startPage=max(1,$page-2);$endPage=min($totalPages,$startPage+4);$startPage=max(1,$endPage-4);for($number=$startPage;$number<=$endPage;$number++):?><li class="page-item <?=$number===$page?'active':''?>"><a class="page-link" href="<?=$pageUrl($number)?>" <?=$number===$page?'aria-current="page"':''?>><?=$number?></a></li><?php endfor;?>
  <li class="page-item <?=$page>=$totalPages?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(min($totalPages,$page+1))?>" aria-label="Halaman berikutnya">›</a></li>
 </ul></nav><?php endif;?>
</section>
<?php require __DIR__.'/../includes/footer.php';?>
