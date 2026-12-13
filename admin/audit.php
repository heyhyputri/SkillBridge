<?php
require_once __DIR__.'/../config/app.php';
require_admin();

$searchValue=$_GET['q']??'';
$search=is_scalar($searchValue)?trim((string)$searchValue):'';
if(mb_strlen($search)>100)$search=mb_substr($search,0,100);
$pageValue=$_GET['page']??1;
$page=is_scalar($pageValue)&&ctype_digit((string)$pageValue)?max(1,(int)$pageValue):1;
$pageSize=25;
$where='';
$params=[];
if($search!==''){
 $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
 $where=" WHERE a.action LIKE :search_action ESCAPE '!' OR a.entity_type LIKE :search_entity ESCAPE '!' OR a.details LIKE :search_details ESCAPE '!' OR u.name LIKE :search_actor ESCAPE '!'";
 $params=['search_action'=>$pattern,'search_entity'=>$pattern,'search_details'=>$pattern,'search_actor'=>$pattern];
}
$countQuery=$pdo->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.user_id=a.actor_id".$where);
$countQuery->execute($params);
$totalEvents=(int)$countQuery->fetchColumn();
$totalPages=max(1,(int)ceil($totalEvents/$pageSize));
$page=min($page,$totalPages);
$offset=($page-1)*$pageSize;
$query=$pdo->prepare("SELECT a.audit_id,a.actor_id,a.action,a.entity_type,a.entity_id,a.details,a.created_at,u.name actor_name FROM audit_logs a LEFT JOIN users u ON u.user_id=a.actor_id".$where." ORDER BY a.created_at DESC,a.audit_id DESC LIMIT :limit OFFSET :offset");
foreach($params as $name=>$value)$query->bindValue(':'.$name,$value,PDO::PARAM_STR);
$query->bindValue(':limit',$pageSize,PDO::PARAM_INT);
$query->bindValue(':offset',$offset,PDO::PARAM_INT);
$query->execute();
$events=$query->fetchAll();
$pageUrl=function(int $targetPage)use($search):string{return 'audit.php?'.http_build_query(array_filter(['q'=>$search,'page'=>$targetPage],static function($value){return $value!==''&&$value!==null;}));};
$pageTitle='Jejak audit';
require __DIR__.'/../includes/header.php';
?>
<section class="admin-welcome mb-4">
 <div><div class="eyebrow">Area administrator</div><h1 class="h2 fw-bold mb-2">Jejak audit</h1><p class="muted mb-0">Riwayat perubahan administrasi dan moderasi, tersimpan bersama waktu dan pelakunya.</p></div>
 <a class="btn btn-outline-success" href="index.php"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
</section>
<section class="panel">
 <form method="get" class="row g-2 mb-3">
  <div class="col"><label class="visually-hidden" for="auditSearch">Cari jejak audit</label><input class="form-control" id="auditSearch" type="search" name="q" value="<?=e($search)?>" maxlength="100" placeholder="Cari tindakan, data, detail, atau admin"></div>
  <div class="col-auto"><button class="btn btn-success" type="submit"><i class="bi bi-search me-1"></i> Cari</button></div>
  <?php if($search!==''):?><div class="col-auto"><a class="btn btn-outline-secondary" href="audit.php">Reset</a></div><?php endif;?>
 </form>
 <p class="small muted" role="status"><?=$totalEvents?> aktivitas tercatat.</p>
 <div class="table-responsive">
  <table class="table align-middle">
   <thead><tr><th>Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Objek</th><th>Detail</th></tr></thead>
   <tbody>
   <?php foreach($events as $event):?>
    <tr><td class="text-nowrap"><?=date('d M Y H:i:s',strtotime($event['created_at']))?></td><td><?=e($event['actor_name']??'Akun dihapus')?> <span class="small muted">#<?=$event['actor_id']===null?'—':(int)$event['actor_id']?></span></td><td><code><?=e($event['action'])?></code></td><td><?=e($event['entity_type'])?> <?=$event['entity_id']===null?'':('#'.(int)$event['entity_id'])?></td><td><?=e($event['details']??'—')?></td></tr>
   <?php endforeach;?>
   <?php if(!$events):?><tr><td colspan="5" class="text-center muted py-4">Belum ada aktivitas yang tercatat.</td></tr><?php endif;?>
   </tbody>
  </table>
 </div>
 <?php if($totalPages>1):?><nav aria-label="Halaman jejak audit"><ul class="pagination justify-content-center mb-0">
  <li class="page-item <?=$page<=1?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(max(1,$page-1))?>" aria-label="Halaman sebelumnya">‹</a></li>
  <?php $startPage=max(1,$page-2);$endPage=min($totalPages,$startPage+4);$startPage=max(1,$endPage-4);for($number=$startPage;$number<=$endPage;$number++):?><li class="page-item <?=$number===$page?'active':''?>"><a class="page-link" href="<?=$pageUrl($number)?>" <?=$number===$page?'aria-current="page"':''?>><?=$number?></a></li><?php endfor;?>
  <li class="page-item <?=$page>=$totalPages?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(min($totalPages,$page+1))?>" aria-label="Halaman berikutnya">›</a></li>
 </ul></nav><?php endif;?>
</section>
<?php require __DIR__.'/../includes/footer.php';?>
