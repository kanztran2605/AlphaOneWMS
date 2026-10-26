<?php
// Chỉ chạy CLI; mật khẩu nhận qua stdin, không nhận qua URL/argv hoặc ghi ra file.
include_once __DIR__.'/08_m10_common.php';
$a=getopt('',['private-dir:','confirm:']);
if(($a['confirm']??'')!=='alphaone_demo'){throw new Exception('Cần --confirm=alphaone_demo');}
$dir=d10dir($a['private-dir']??'');
$input=json_decode(stream_get_contents(STDIN,65537),true,32,JSON_THROW_ON_ERROR);
$passwords=$input['passwords']??[];unset($input);
foreach(d10profiles() as $tk){$pw=$passwords[$tk['tenDN']]??null;
 if(!is_string($pw)||strlen($pw)<1||strlen($pw)>72||str_contains($pw,"\0")){throw new Exception('Thiếu/sai mật khẩu của '.$tk['tenDN'].' (1–72 byte, riêng DEMO).');}
}
function pwWrite($path,$bytes){
 $tmp=$path.'.tmp-'.bin2hex(random_bytes(5));
 if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes)){throw new Exception('Không ghi được bản lưu riêng.');}
 if(!rename($tmp,$path)){@unlink($tmp);throw new Exception('Không thay được file snapshot/manifest.');}
}
function pwJson($v){return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);}
function pwAccountDigest($rows){$h=array_map(fn($r)=>hash('sha256',json_encode($r)),$rows);sort($h);return hash('sha256',json_encode($h));}
function pwHttp($h,$page,$post=null){
 curl_setopt_array($h,[CURLOPT_URL=>'http://localhost/AlphaOneWMS/demo/site/index.php?page='.$page,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20]);
 if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}else{curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($post));}
 $raw=curl_exec($h);if($raw===false){throw new Exception('Không kết nối được website DEMO.');}
 $n=curl_getinfo($h,CURLINFO_HEADER_SIZE);$body=substr($raw,$n);
 if(preg_match('/(?:Fatal error|Warning|Notice):/',$body)){throw new Exception('Website phát sinh lỗi PHP.');}
 return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'body'=>$body,'headers'=>substr($raw,0,$n)];
}
d10conn();$lock=fopen($dir.'/snapshot-operation.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){throw new Exception('Snapshot đang được bảo trì; thử lại sau.');}
$maintenance=__DIR__.'/../../demo/site/.htaccess';$ownsMaintenance=false;$tx=false;$changedFiles=false;$commitAttempted=false;$committed=false;$oldBytes=null;$manifestBytes=null;$exitCode=0;
try{
 $file=$dir.'/clean.snapshot.json';$mf=$dir.'/clean.manifest.json';
 $oldBytes=file_get_contents($file);$manifestBytes=file_get_contents($mf);$clean=json_decode($oldBytes,true,512,JSON_THROW_ON_ERROR);$manifest=json_decode($manifestBytes,true,64,JSON_THROW_ON_ERROR);
 if(($clean['database']??'')!=='alphaone_demo'||($manifest['database']??'')!=='alphaone_demo'||hash('sha256',$oldBytes)!==$manifest['sha256']){throw new Exception('Snapshot/đích/checksum không hợp lệ.');}
 // Chặn HTTP trước khi sao lưu/ghi; không đụng website chính.
 $handle=@fopen($maintenance,'x');if(!$handle){throw new Exception('DEMO đã có cấu hình bảo trì khác.');}$ownsMaintenance=true;
 fwrite($handle,"# M10_PASSWORD_MAINTENANCE\nRewriteEngine On\nRewriteRule ^ - [R=503,L]\n");fclose($handle);
 if(md("SELECT ID FROM information_schema.PROCESSLIST WHERE DB='alphaone_demo' AND ID<>CONNECTION_ID() AND (COMMAND<>'Sleep' OR ID IN (SELECT trx_mysql_thread_id FROM information_schema.INNODB_TRX))")){throw new Exception('Có phiên DEMO đang ghi; dừng đổi mật khẩu.');}
 $before=d10capture();$protected=d10protected();
 if($before['meta']!==$clean['meta']||count($before['rows']['taikhoan'])!==20){throw new Exception('Schema hoặc số tài khoản khác snapshot.');}
 foreach(d10fixed() as $t){if($before['rows'][$t]!==$clean['rows'][$t]){throw new Exception('Danh mục/tài khoản khác snapshot: '.$t.'; không ghi đè.');}}
 $backup=$dir.'/backups/password-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
 if(!mkdir($backup,0700,true)){throw new Exception('Không tạo được backup ngoài webroot.');}
 pwWrite($backup.'/database-before.json',pwJson($before));pwWrite($backup.'/clean.snapshot.before.json',$oldBytes);pwWrite($backup.'/clean.manifest.before.json',$manifestBytes);
 $expected=[];foreach(d10profiles() as $tk){$expected[$tk['maTK']]=$tk;}$hashes=[];
 foreach($before['rows']['taikhoan'] as $r){$tk=$expected[$r['maTK']]??null;
  if(!$tk||$tk['maVT']!==$r['maVT']||$tk['tenDN']!==$r['tenDN']||$r['trangThai']!=='HOAT_DONG'){throw new Exception('Sai định danh/vai trò/trạng thái tài khoản DEMO.');}
  $hashes[$r['maTK']]=password_hash($passwords[$r['tenDN']],PASSWORD_DEFAULT);
 }
 $newClean=$clean;$newBefore=$before;
 foreach($newClean['rows']['taikhoan'] as &$r){$r['matKhau']=$hashes[$r['maTK']];}unset($r);
 foreach($newBefore['rows']['taikhoan'] as &$r){$r['matKhau']=$hashes[$r['maTK']];}unset($r);
 foreach([&$newClean,&$newBefore] as &$s){$s['snapshot']['taikhoan']['data']=pwAccountDigest($s['rows']['taikhoan']);}unset($s);
 $newBytes=pwJson($newClean);$newManifest=$manifest;$newManifest['sha256']=hash('sha256',$newBytes);
 $journal=['database'=>'alphaone_demo','state'=>'prepared','backup'=>$backup,'oldSha256'=>$manifest['sha256'],'newSha256'=>$newManifest['sha256']];
 pwWrite($backup.'/journal.json',pwJson($journal));
 $c->begin_transaction();$tx=true;
 md('SELECT maTK FROM TaiKhoan FOR UPDATE');
 if(d10capture()!==$before){throw new Exception('DEMO thay đổi sau backup; rollback.');}
 foreach($before['rows']['taikhoan'] as $r){
  md('UPDATE TaiKhoan SET matKhau=? WHERE maTK=? AND matKhau=?',[$hashes[$r['maTK']],$r['maTK'],$r['matKhau']]);
  $saved=md('SELECT matKhau FROM TaiKhoan WHERE maTK=?',[$r['maTK']])[0]['matKhau'];
  if(!password_verify($passwords[$r['tenDN']],$saved)){throw new Exception('Không xác minh được hash mới.');}
 }
 if(d10capture()!==$newBefore){throw new Exception('Có thay đổi ngoài sáu hash mật khẩu; rollback.');}
 // Cặp file được bảo vệ bằng cùng khóa với reset M10; có bản gốc để khôi phục.
 $changedFiles=true;pwWrite($file,$newBytes);pwWrite($mf,pwJson($newManifest));
 if(hash_file('sha256',$file)!==$newManifest['sha256']){throw new Exception('Checksum snapshot mới không khớp.');}
 $commitAttempted=true;$c->commit();$tx=false;$committed=true;
 $journal['state']='committed';pwWrite($backup.'/journal.json',pwJson($journal));
 // Phiên DEMO cũ hết hiệu lực; không xóa phiên của website chính.
 foreach(glob($dir.'/sessions/sess_*')?:[] as $session){if(is_file($session)&&preg_match('/^sess_[A-Za-z0-9,-]+$/D',basename($session))){unlink($session);}}
 unlink($maintenance);$ownsMaintenance=false;
 $results=[];
 foreach(d10profiles() as $tk){$role=$tk['maVT'];$h=curl_init();curl_setopt($h,CURLOPT_COOKIEFILE,'');try{
  $r=pwHttp($h,'login');$r=pwHttp($h,'login',['csrf'=>token8($r['body']),'tenDN'=>$tk['tenDN'],'matKhau'=>$passwords[$tk['tenDN']]]);
  $landing=in_array($role,['GD','ADMIN'],true)?'bao_cao_nxt':'trang_chu';
  if($r['status']!==303||!str_contains($r['headers'],'page='.$landing)){throw new Exception('Đăng nhập HTTP không đạt: '.$tk['tenDN']);}
  $r=pwHttp($h,$landing);if($r['status']!==200||!str_contains($r['body'],'DEMO')){throw new Exception('Trang sau đăng nhập không đạt.');}
  $r=pwHttp($h,'logout',['csrf'=>token8($r['body'])]);if($r['status']!==303||pwHttp($h,'trang_chu')['status']!==302){throw new Exception('Đăng xuất không đạt.');}
  echo 'PASS login/logout '.$tk['tenDN'].PHP_EOL;$results[]=$tk['tenDN'];
 }finally{curl_close($h);}}
 if(d10capture()!==$newBefore||d10protected()!==$protected){throw new Exception('Audit sau cập nhật không khớp.');}
 $journal['state']='verified';pwWrite($backup.'/journal.json',pwJson($journal));
 d10save($dir.'/password-change-result.json',['database'=>'alphaone_demo','accounts'=>$results,'loginLogoutPass'=>true,'onlyPasswordHashesChanged'=>true,'snapshotChecksumValid'=>true,'protectedDatabasesUnchanged'=>true]);
 echo 'PASS chỉ đổi20 hash DEMO; snapshot/checksum đã đồng bộ, reset giữ mật khẩu mới; dữ liệu nghiệp vụ/chính/DEV không đổi.'.PHP_EOL;
}catch(Throwable $e){
 if($tx){try{$c->rollback();}catch(Throwable $ignored){}}
 if(!$committed&&!$commitAttempted&&$changedFiles){pwWrite($file,$oldBytes);pwWrite($mf,$manifestBytes);}
 if($commitAttempted&&!$committed){$ownsMaintenance=false;fwrite(STDERR,"BLOCKED: COMMIT chưa rõ kết quả; giữ DEMO bảo trì. Đối chiếu journal/backup trước khi mở lại.\n");}
 fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);$exitCode=1;
}finally{
 if($ownsMaintenance&&is_file($maintenance)&&str_contains(file_get_contents($maintenance),'M10_PASSWORD_MAINTENANCE')){unlink($maintenance);}
 unset($passwords,$hashes);flock($lock,LOCK_UN);fclose($lock);$c->close();
}
exit($exitCode);
