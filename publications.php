<?php
require_once __DIR__.'/config/app.php';
require_login();
$active='publications';
$categories=$pdo->query("SELECT * FROM post_categories ORDER BY category_name")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $uploadedPath=null;
 try{
  $titleValue=$_POST['title']??null;
  $descriptionValue=$_POST['description']??null;
  $categoryValue=$_POST['category_id']??'0';
  if(!is_string($titleValue)||!is_string($descriptionValue)||!is_scalar($categoryValue))throw new RuntimeException('Data formulir tidak valid.');
  $title=trim($titleValue);
  $desc=trim($descriptionValue);
  $cat=filter_var($categoryValue===''?0:$categoryValue,FILTER_VALIDATE_INT);
  if($cat===false||$cat<0)throw new RuntimeException('Kategori tidak valid.');
  if($title===''||$desc==='')throw new RuntimeException('Judul dan deskripsi wajib diisi.');
  if(mb_strlen($title)>180)throw new RuntimeException('Judul maksimal 180 karakter.');
  if($cat>0){
   $categoryCheck=$pdo->prepare("SELECT 1 FROM post_categories WHERE category_id=?");
   $categoryCheck->execute([$cat]);
   if(!$categoryCheck->fetchColumn())throw new RuntimeException('Kategori yang dipilih tidak tersedia.');
  }
  $pdo->beginTransaction();
  $query=$pdo->prepare("INSERT INTO posts(user_id,category_id,title,description) VALUES(?,?,?,?)");
  $query->execute([current_user()['user_id'],$cat?:null,$title,$desc]);
  $postId=(int)$pdo->lastInsertId();
  $uploadedPath=upload_file($_FILES['attachment']??[],'posts',['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']);
  if($uploadedPath)$pdo->prepare("INSERT INTO post_files(post_id,file_name,file_path,file_type) VALUES(?,?,?,?)")->execute([$postId,basename($uploadedPath),$uploadedPath,pathinfo($uploadedPath,PATHINFO_EXTENSION)]);
  $pdo->commit();
  flash('success','Karya berhasil dipublikasikan.');
  redirect('publications.php');
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  if($uploadedPath&&is_file(__DIR__.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$uploadedPath)))unlink(__DIR__.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$uploadedPath));
  $error=$e->getMessage();
 }
}

$searchValue=$_GET['q']??'';
$search=is_scalar($searchValue)?trim((string)$searchValue):'';
if(mb_strlen($search)>100)$search=mb_substr($search,0,100);
$categoryValue=$_GET['category_id']??0;
$categoryId=is_scalar($categoryValue)?max(0,(int)$categoryValue):0;
$requestedPage=$_GET['page']??1;
$page=is_scalar($requestedPage)&&ctype_digit((string)$requestedPage)?max(1,(int)$requestedPage):1;
$pageSize=8;
$conditions=[];
$params=[];

if($search!==''){
 $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$search).'%';
 $conditions[]="(p.title LIKE :search_title ESCAPE '!' OR p.description LIKE :search_description ESCAPE '!' OR u.name LIKE :search_author ESCAPE '!')";
 $params['search_title']=$pattern;
 $params['search_description']=$pattern;
 $params['search_author']=$pattern;
}
if($categoryId>0){
 $conditions[]='p.category_id=:category_id';
 $params['category_id']=$categoryId;
}
$where=$conditions?' WHERE '.implode(' AND ',$conditions):'';

$countQuery=$pdo->prepare("SELECT COUNT(*) FROM posts p JOIN users u ON u.user_id=p.user_id".$where);
$countQuery->execute($params);
$totalPosts=(int)$countQuery->fetchColumn();
$totalPages=max(1,(int)ceil($totalPosts/$pageSize));
$page=min($page,$totalPages);
$offset=($page-1)*$pageSize;

$query=$pdo->prepare("SELECT p.*,u.name,c.category_name,(SELECT COUNT(*) FROM likes l WHERE l.post_id=p.post_id) like_count,(SELECT COUNT(*) FROM comments cm WHERE cm.post_id=p.post_id) comment_count FROM posts p JOIN users u ON u.user_id=p.user_id LEFT JOIN post_categories c ON c.category_id=p.category_id".$where." ORDER BY p.created_at DESC,p.post_id DESC LIMIT :limit OFFSET :offset");
foreach($params as $name=>$value)$query->bindValue(':'.$name,$value,$name==='category_id'?PDO::PARAM_INT:PDO::PARAM_STR);
$query->bindValue(':limit',$pageSize,PDO::PARAM_INT);
$query->bindValue(':offset',$offset,PDO::PARAM_INT);
$query->execute();
$posts=$query->fetchAll();
$firstResult=$totalPosts?$offset+1:0;
$lastResult=min($offset+$pageSize,$totalPosts);
$pageUrl=function(int $targetPage)use($search,$categoryId):string{
 $query=[];
 if($search!=='')$query['q']=$search;
 if($categoryId>0)$query['category_id']=$categoryId;
 $query['page']=$targetPage;
 return 'publications.php?'.http_build_query($query);
};
$formTitle=is_string($_POST['title']??null)?$_POST['title']:'';
$formDescription=is_string($_POST['description']??null)?$_POST['description']:'';
$formCategory=isset($_POST['category_id'])&&is_scalar($_POST['category_id'])?(int)$_POST['category_id']:0;

$pageTitle='Publikasi';
require __DIR__.'/includes/header.php';
?>
<div class="publication-page-heading mb-4">
 <div><div class="eyebrow">Knowledge sharing</div><h1 class="h2 fw-bold mb-1">Publikasi karya</h1><p class="muted mb-0">Bagikan proyek, tulisan, penelitian, dan portofoliomu.</p></div>
 <span class="publication-heading-icon"><i class="bi bi-journal-richtext"></i></span>
</div>
<div class="row g-4 align-items-start">
 <div class="col-lg-4">
  <section class="panel publication-create-panel">
   <span class="publication-panel-icon"><i class="bi bi-plus-lg"></i></span>
   <h2 class="h5 fw-bold mb-1">Bagikan karya baru</h2>
   <p class="muted small mb-3">Ceritakan proses dan hasil karyamu kepada komunitas.</p>
   <?php if(isset($error)):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
   <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <div class="mb-3"><label class="form-label" for="publicationTitle">Judul karya</label><input class="form-control" id="publicationTitle" name="title" value="<?=e($formTitle)?>" maxlength="180" required></div>
    <div class="mb-3"><label class="form-label" for="publicationCategory">Kategori</label><select class="form-select" id="publicationCategory" name="category_id"><option value="">Pilih kategori</option><?php foreach($categories as $c):?><option value="<?=$c['category_id']?>" <?=($formCategory===(int)$c['category_id'])?'selected':''?>><?=e($c['category_name'])?></option><?php endforeach;?></select></div>
    <div class="mb-3"><label class="form-label" for="publicationDescription">Deskripsi</label><textarea class="form-control" id="publicationDescription" rows="5" name="description" required><?=e($formDescription)?></textarea></div>
    <div class="mb-3"><label class="form-label" for="publicationAttachment">Lampiran</label><input class="form-control" id="publicationAttachment" type="file" name="attachment" accept=".pdf,image/jpeg,image/png,image/webp"><div class="form-text">PDF atau gambar · maksimal 5 MB</div></div>
    <button class="btn btn-success w-100" type="submit"><i class="bi bi-send me-1"></i> Publikasikan karya</button>
   </form>
  </section>
 </div>
 <div class="col-lg-8">
  <section class="publication-feed-panel">
   <div class="publication-feed-heading"><div><div class="eyebrow">Jelajahi komunitas</div><h2 class="h4 fw-bold mb-1">Temukan inspirasi</h2><p class="muted small mb-0">Cari berdasarkan judul, isi karya, penulis, atau kategori.</p></div><span class="publication-total-badge"><i class="bi bi-collection"></i> <?=$totalPosts?> karya</span></div>
   <form method="get" class="publication-filter-form" role="search">
    <div class="publication-search-field"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" type="search" name="q" value="<?=e($search)?>" maxlength="100" placeholder="Cari karya atau penulis..." aria-label="Cari judul, deskripsi, atau penulis"></div>
    <select class="form-select" name="category_id" aria-label="Filter kategori"><option value="0">Semua kategori</option><?php foreach($categories as $c):?><option value="<?=$c['category_id']?>" <?=((int)$c['category_id']===$categoryId)?'selected':''?>><?=e($c['category_name'])?></option><?php endforeach;?></select>
    <button class="btn btn-success" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
    <?php if($search!==''||$categoryId>0):?><a class="publication-reset-link" href="publications.php">Reset</a><?php endif;?>
   </form>
   <p class="publication-result-count" role="status" aria-live="polite">Menampilkan <b><?=$firstResult?>–<?=$lastResult?></b> dari <b><?=$totalPosts?></b> karya<?=($search!==''||$categoryId>0)?' sesuai filter':''?>.</p>
   <div class="row g-3">
    <?php foreach($posts as $p):?>
    <div class="col-12"><article class="post-card publication-result-card"><div class="d-flex justify-content-between align-items-center gap-2"><span class="tag"><?=e($p['category_name']??'Umum')?></span><span class="small muted"><?=date('d M Y',strtotime($p['created_at']))?></span></div><h3 class="h5 fw-bold mt-3"><?=e($p['title'])?></h3><p class="muted mb-3"><?=e(mb_strimwidth(strip_tags($p['description']),0,230,'…'))?></p><div class="d-flex justify-content-between align-items-center gap-2"><span class="small muted">Oleh <b><?=e($p['name'])?></b></span><span class="small muted text-nowrap"><i class="bi bi-heart"></i> <?=$p['like_count']?> <span class="mx-1">·</span> <i class="bi bi-chat"></i> <?=$p['comment_count']?></span></div><a href="publication_detail.php?id=<?=(int)$p['post_id']?>" class="stretched-link" aria-label="Buka publikasi <?=e($p['title'])?>"></a></article></div>
    <?php endforeach;?>
    <?php if(!$posts):?><div class="col-12"><div class="empty-state"><i class="bi bi-search fs-1 text-green"></i><h3 class="h5 mt-2">Belum ada hasil</h3><p class="muted mb-0"><?=$search!==''||$categoryId>0?'Coba ubah kata kunci atau kategori pencarian.':'Jadilah yang pertama membagikan karya.'?></p></div></div><?php endif;?>
   </div>
   <?php if($totalPages>1):?><nav class="mt-4" aria-label="Halaman publikasi"><ul class="pagination publication-pagination justify-content-center mb-0">
    <li class="page-item <?=$page<=1?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(max(1,$page-1))?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a></li>
    <?php $startPage=max(1,$page-2);$endPage=min($totalPages,$startPage+4);$startPage=max(1,$endPage-4);for($number=$startPage;$number<=$endPage;$number++):?><li class="page-item <?=$number===$page?'active':''?>"><a class="page-link" href="<?=$pageUrl($number)?>" <?=$number===$page?'aria-current="page"':''?>><?=$number?></a></li><?php endfor;?>
    <li class="page-item <?=$page>=$totalPages?'disabled':''?>"><a class="page-link" href="<?=$pageUrl(min($totalPages,$page+1))?>" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a></li>
   </ul></nav><?php endif;?>
  </section>
 </div>
</div>
<?php require __DIR__.'/includes/footer.php';?>
