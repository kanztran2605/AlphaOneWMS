<?php
// CLI bảo trì được người dùng duyệt: chỉ đổi sáu mật khẩu trong alphaone.
// Mật khẩu nhận qua stdin, không ghi ra Git, argv, SQL hoặc báo cáo.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include_once __DIR__.'/../../tests/m8_kiem_tra_chi_doc.php';
$a=getopt('',['private-dir:','confirm:']);
if(($a['confirm']??'')!=='alphaone'){throw new Exception('Cần --confirm=alphaone');}
$dir=m15DuongDanRieng($a['private-dir']??'',false);if(!is_dir($dir)){mkdir($dir,0700,true);}
if(is_file($dir.'/main-before.json')||is_file($dir.'/alphaone-before.sql')){throw new Exception('Thư mục backup đã dùng; chọn thư mục riêng mới, không ghi đè lịch sử.');}
$input=json_decode(stream_get_contents(STDIN,65537),true,32,JSON_THROW_ON_ERROR);$passwords=$input['passwords']??[];unset($input);
foreach(m15TaiKhoan() as $tk){$p=$passwords[$tk['tenDN']]??null;if(!is_string($p)||strlen($p)<1||strlen($p)>72||str_contains($p,"\0")){throw new Exception('Mật khẩu đầu vào không hợp lệ: '.$tk['tenDN']);}}
$cfg=include __DIR__.'/../../config.php';if($cfg['db_name']!=='alphaone'){throw new Exception('Website chính không dùng alphaone.');}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone',$cfg['db_port']);$c->set_charset('utf8mb4');
if(md('SELECT DATABASE() d')[0]['d']!=='alphaone'){throw new Exception('Sai database đích.');}
function mainSave($path,$data){$bytes=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(file_put_contents($path,$bytes,LOCK_EX)!==strlen($bytes)){throw new Exception('Không ghi được backup/audit.');}}
function mainOtherDatabases(){
 $s=[];foreach(md("SELECT SCHEMA_NAME FROM information_schema.schemata WHERE SCHEMA_NAME LIKE 'alphaone%' AND SCHEMA_NAME<>'alphaone' ORDER BY SCHEMA_NAME") as $r){$s[$r['SCHEMA_NAME']]=snapshot8($r['SCHEMA_NAME']);}return $s;
}
function mainAccountDigest($rows){$h=array_map(fn($r)=>hash('sha256',json_encode($r)),$rows);sort($h);return hash('sha256',json_encode($h));}
$lock=fopen($dir.'/main-password.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){throw new Exception('Đang có phiên bảo trì khác.');}
$maintenance=__DIR__.'/../../.htaccess';$owns=false;$tx=false;$commitAttempted=false;$committed=false;$exitCode=0;$defaults=null;
try{
 $f=@fopen($maintenance,'x');if(!$f){throw new Exception('Đã có .htaccess; không ghi đè cấu hình khác.');}$owns=true;
 fwrite($f,"# ALPHAONE_PASSWORD_MAINTENANCE\nRewriteEngine On\nRewriteCond %{REQUEST_URI} !^/AlphaOneWMS/demo/\nRewriteRule ^ - [R=503,L]\n");fclose($f);
 if(md("SELECT ID FROM information_schema.PROCESSLIST WHERE DB='alphaone' AND ID<>CONNECTION_ID() AND (COMMAND<>'Sleep' OR ID IN (SELECT trx_mysql_thread_id FROM information_schema.INNODB_TRX))")){throw new Exception('Có phiên alphaone đang ghi.');}
 $before=snapshot8('alphaone');$meta=meta8('alphaone');$others=mainOtherDatabases();$accounts=md('SELECT * FROM TaiKhoan ORDER BY maTK');
 if(count($before)!==41){throw new Exception('CSDL chính không đủ41 bảng.');}
 $targets=[];foreach(m15TaiKhoan() as $role=>$tk){$found=array_values(array_filter($accounts,fn($r)=>$r['tenDN']===$tk['tenDN']));
  if(count($found)!==1||$found[0]['maVT']!==$role||$found[0]['trangThai']!=='HOAT_DONG'){throw new Exception('Sai tài khoản/vai trò/trạng thái: '.$tk['tenDN']);}$targets[$tk['tenDN']]=$found[0];
 }
 mainSave($dir.'/main-before.json',$before);mainSave($dir.'/other-databases-before.json',$others);mainSave($dir.'/accounts-before.json',$accounts);
 // Backup SQL đầy đủ trước UPDATE. Mật khẩu kết nối chỉ ở file riêng tạm thời.
 $escape=fn($v)=>'"'.str_replace(['\\','"',"\r","\n"],['\\\\','\\"','\\r','\\n'],(string)$v).'"';
 $defaults=$dir.'/mysql-client.private.cnf';$content="[client]\nhost=".$escape($cfg['db_host'])."\nuser=".$escape($cfg['db_user'])."\npassword=".$escape($cfg['db_password'])."\nport=".(int)$cfg['db_port']."\n";
 if(file_put_contents($defaults,$content,LOCK_EX)!==strlen($content)){throw new Exception('Không tạo được cấu hình backup riêng.');}
 $dump=$dir.'/alphaone-before.sql';
 if(is_file($dump)){throw new Exception('Backup đích đã có; dùng thư mục riêng mới để giữ lịch sử.');}
 $proc=proc_open(['C:/xampp/mysql/bin/mysqldump.exe','--defaults-extra-file='.$defaults,'--single-transaction','--routines','--events','--triggers','--hex-blob','--default-character-set=utf8mb4','--result-file='.$dump,'alphaone'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 if(!is_resource($proc)){throw new Exception('Không chạy được mysqldump.');}fclose($pipes[0]);$stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$rc=proc_close($proc);
 unlink($defaults);$defaults=null;unset($content,$stdout,$stderr);
 if($rc!==0||!is_file($dump)||filesize($dump)<4096){throw new Exception('Backup SQL không hợp lệ; chưa đổi mật khẩu.');}
 if(snapshot8('alphaone')!==$before){throw new Exception('Dữ liệu đổi trong lúc backup; dừng trước UPDATE.');}
 $sha=hash_file('sha256',$dump);mainSave($dir.'/backup-manifest.json',['database'=>'alphaone','sha256'=>$sha,'tables'=>41,'createdAt'=>(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format(DATE_ATOM)]);
 echo 'PASS backup SQL alphaone đầy đủ + SHA256 trước ghi.'.PHP_EOL;
 $newAccounts=$accounts;$hashes=[];foreach($targets as $name=>$r){$hashes[$r['maTK']]=password_hash($passwords[$name],PASSWORD_DEFAULT);}
 foreach($newAccounts as &$r){if(isset($hashes[$r['maTK']])){$r['matKhau']=$hashes[$r['maTK']];}}unset($r);
 $expected=$before;$expected['taikhoan']['data']=mainAccountDigest($newAccounts);
 $c->begin_transaction();$tx=true;md('SELECT maTK FROM TaiKhoan FOR UPDATE');
 if(snapshot8('alphaone')!==$before){throw new Exception('Dữ liệu thay đổi trước UPDATE; rollback.');}
 foreach($targets as $name=>$r){md('UPDATE TaiKhoan SET matKhau=? WHERE maTK=? AND matKhau=?',[$hashes[$r['maTK']],$r['maTK'],$r['matKhau']]);
  if(!password_verify($passwords[$name],md('SELECT matKhau FROM TaiKhoan WHERE maTK=?',[$r['maTK']])[0]['matKhau'])){throw new Exception('Hash mới không khớp.');}
 }
 if(snapshot8('alphaone')!==$expected||meta8('alphaone')!==$meta){throw new Exception('Thay đổi ngoài6 hash; rollback.');}
 $commitAttempted=true;$c->commit();$tx=false;$committed=true;unlink($maintenance);$owns=false;
 $nav=(new clsCPhanQuyen())->layNavigation();$checks=[];
 foreach(m15TaiKhoan() as $role=>$tk){$h=curl_init();curl_setopt($h,CURLOPT_COOKIEFILE,'');try{
  $r=req8($h,'login');$r=req8($h,'login',['csrf'=>token8($r['body']),'tenDN'=>$tk['tenDN'],'matKhau'=>$passwords[$tk['tenDN']]]);
  $landing=in_array($role,['GD','ADMIN'],true)?'bao_cao_nxt':'trang_chu';
  if($r['status']!==303||!str_contains($r['headers'],'page='.$landing)){throw new Exception('Login/chuyển trang lỗi: '.$tk['tenDN']);}
  $r=req8($h,$landing);if($r['status']!==200){throw new Exception('Trang mặc định lỗi.');}$csrf=token8($r['body']);
  preg_match_all('/<a class="menu-link[^\"]*"\s+(?:aria-current="page"\s+)?href="index.php\?page=([a-z_]+)&amp;action=view"/',$r['body'],$m);
  $actual=$m[1];$wanted=[];foreach($nav as $page=>$v){if(in_array($role,$v['quyen'],true)){$wanted[]=$page;}}sort($actual);sort($wanted);if($actual!==$wanted){throw new Exception('Navigation sai: '.$role);}
  foreach($nav as $page=>$v){$r=req8($h,$page);$status=in_array($role,$v['quyen'],true)?200:403;
   if($r['status']!==$status||preg_match('/(?:Fatal error|Warning|Notice):/',$r['body'])){throw new Exception('Trang/quyền/PHP lỗi: '.$role.'/'.$page);}$checks[$role][$page]=$status;
  }
  // Kiểm tra thêm các form Admin và chi tiết nguồn đã có; chỉ GET, không tạo fixture.
  if($role==='ADMIN'){foreach(['quan_ly_tai_khoan&action=add','quan_ly_tai_khoan&action=edit&id='.$targets['admin']['maTK'],'quan_ly_tai_khoan&action=phan_cong_kho&id='.$targets['quanlykho']['maTK'],'quan_ly_tai_khoan&action=phan_cong_xuong&id='.$targets['quandoc']['maTK']] as $page){$r=req8($h,$page);if($r['status']!==200||preg_match('/(?:Fatal error|Warning|Notice):/',$r['body'])){throw new Exception('Form Admin lỗi.');}}}
  if(in_array($role,['GD','ADMIN'],true)){foreach(md('SELECT maKHSX FROM KeHoachSX') as $plan){$r=req8($h,'duyet_ke_hoach&maKHSX='.rawurlencode($plan['maKHSX']));if($r['status']!==200||preg_match('/(?:Fatal error|Warning|Notice):/',$r['body'])){throw new Exception('Chi tiết KHSX lỗi.');}}}
  $r=req8($h,'logout',['csrf'=>$csrf]);if($r['status']!==303||req8($h,'trang_chu')['status']!==302){throw new Exception('Logout lỗi.');}
  echo 'PASS '.$tk['tenDN'].' login/logout, Navigation và22 trang theo quyền.'.PHP_EOL;
 }finally{curl_close($h);}}
 if(snapshot8('alphaone')!==$expected||mainOtherDatabases()!==$others||hash_file('sha256',$dump)!==$sha){throw new Exception('Audit dữ liệu/backup sau cập nhật không khớp.');}
 mainSave($dir.'/result.json',['pass'=>true,'database'=>'alphaone','onlySixPasswordHashesChanged'=>true,'tables'=>41,'otherDatabasesUnchanged'=>true,'http'=>$checks,'backupSha256'=>$sha]);
 echo 'PASS chỉ6 hash tài khoản chính đổi; schema/nghiệp vụ/DEMO/DEV giữ nguyên.'.PHP_EOL;
}catch(Throwable $e){
 if($tx){try{$c->rollback();}catch(Throwable $ignored){}}
 if($commitAttempted&&!$committed){$owns=false;fwrite(STDERR,"BLOCKED: COMMIT chưa rõ kết quả; giữ bảo trì và đối chiếu backup trước khi tiếp tục.\n");}
 fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);$exitCode=1;
}finally{
 if($defaults&&is_file($defaults)){unlink($defaults);}
 if($owns&&is_file($maintenance)&&str_contains(file_get_contents($maintenance),'ALPHAONE_PASSWORD_MAINTENANCE')){unlink($maintenance);}
 unset($passwords,$hashes);flock($lock,LOCK_UN);fclose($lock);$c->close();
}
exit($exitCode);
