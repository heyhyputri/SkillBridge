<?php
require_once __DIR__.'/config/app.php';
if(is_logged_in()&&(current_user()['role']??'')==='admin'){
 try{
  audit_event($pdo,(int)current_user()['user_id'],'auth.admin_logout','user',(int)current_user()['user_id']);
 }catch(PDOException $e){
  error_log('SkillBridge admin logout audit: '.$e->getMessage());
 }
}
$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();redirect('index.php');
