<?php
include_once __DIR__.'/08_m10_common.php';
$a=getopt('',['action:','private-dir:','confirm:']);$action=$a['action']??'audit';$dir=d10dir($a['private-dir']??'');d10conn();$tx=false;$locked=false;$maintenance=null;$exitCode=0;
// Không đọc cặp snapshot/manifest giữa lúc công cụ đổi mật khẩu đang cập nhật.
$snapshotLock=fopen($dir.'/snapshot-operation.lock','c');
if(!$snapshotLock||!flock($snapshotLock,LOCK_EX|LOCK_NB)){throw new Exception('Snapshot đang được bảo trì; thử lại sau.');}
try{
 $current=d10capture();if(count($current['rows'])!==41){throw new Exception('DEMO không đủ41 bảng');}
 $file=$dir.'/clean.snapshot.json';$manifestFile=$dir.'/clean.manifest.json';
 if($action==='snapshot'){
  if(is_file($file)||is_file($manifestFile)){throw new Exception('Snapshot sạch đã có, không ghi đè');}
  if(count($current['rows']['phieuycnhapkho'])||count($current['rows']['phanbonhapkho'])||count($current['rows']['phieunhapkho'])||count($current['rows']['hangloi'])||md("SELECT maLo FROM LoHang WHERE maMH='SP01'")||md("SELECT maKHSX FROM KeHoachSX WHERE trangThai<>'CHO_DUYET'")){throw new Exception('Không phải thời điểm trước demo');}
  $sha=d10save($file,$current);d10save($manifestFile,['database'=>'alphaone_demo','format'=>'alphaone-demo-manifest-v1','sha256'=>$sha,'schemaSource'=>'alphaone_dev_m3m7_20261025']);echo 'PASS snapshot sạch41 bảng trước chuỗi nghiệp vụ'.PHP_EOL;exit;
 }
 $manifest=json_decode(file_get_contents($manifestFile),true,64,JSON_THROW_ON_ERROR);
 if($manifest['database']!=='alphaone_demo'||hash_file('sha256',$file)!==$manifest['sha256']){throw new Exception('Snapshot/checksum/đích không hợp lệ');}
 $clean=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
 if($clean['database']!=='alphaone_demo'||$current['meta']!==$clean['meta']){throw new Exception('Schema khác snapshot; không tự sửa hoặc tắt FK');}
 foreach(d10fixed() as $t){if($current['rows'][$t]!==$clean['rows'][$t]){throw new Exception('Danh mục/tài khoản đã đổi: '.$t.'; reset không ghi đè');}}
 if($action==='reset'){
  if(($a['confirm']??'')!=='alphaone_demo'){throw new Exception('Cần xác nhận chính xác --confirm=alphaone_demo');}
  $protected=d10protected();$bak=$dir.'/backups';if(!is_dir($bak)){mkdir($bak,0700,true);}d10save($bak.'/before-reset-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json',$current);
  $maintenance=__DIR__.'/../../demo/site/.htaccess';if(file_exists($maintenance)){throw new Exception('DEMO đã có cấu hình bảo trì khác; không ghi đè');}
  file_put_contents($maintenance,"# M10_RESET_MAINTENANCE\nRewriteEngine On\nRewriteRule ^ - [R=503,L]\n");
  if(md("SELECT ID FROM information_schema.PROCESSLIST WHERE DB='alphaone_demo' AND ID<>CONNECTION_ID() AND (COMMAND<>'Sleep' OR ID IN (SELECT trx_mysql_thread_id FROM information_schema.INNODB_TRX))")){throw new Exception('Có phiên DEMO đang ghi; dừng reset và thử lại sau');}
  $flags=md('SELECT @@foreign_key_checks fk,@@check_constraint_checks ck,@@innodb_table_locks it')[0];if((int)$flags['fk']!==1||(int)$flags['ck']!==1||(int)$flags['it']!==1){throw new Exception('FK/CHECK/table locks phải bật');}
  $order=d10order($clean['meta']);$c->query('SET SESSION lock_wait_timeout=5');$c->query('SET SESSION autocommit=0');$c->query('LOCK TABLES '.implode(',',array_map(fn($t)=>'`'.$t.'` WRITE',$order)));$locked=true;$tx=true;
  if(d10capture()!==$current){throw new Exception('Dữ liệu đổi trước khi khóa; không reset snapshot cũ');}
  foreach(array_reverse($order) as $t){if(in_array($t,d10fixed(),true)){continue;}
   if($t==='phieuycnhapkho'){
    while($r=md('SELECT maPYCN,maPYCNguon FROM PhieuYCNhapKho')){$parents=array_filter(array_column($r,'maPYCNguon'));$leaf=array_values(array_diff(array_column($r,'maPYCN'),$parents));if(!$leaf){throw new Exception('Chu kỳ phiếu nguồn, rollback reset');}md('DELETE FROM PhieuYCNhapKho WHERE maPYCN IN('.implode(',',array_fill(0,count($leaf),'?')).')',$leaf);}
   }else{$c->query('DELETE FROM `'.$t.'`');}
  }
  foreach($order as $t){if(in_array($t,d10fixed(),true)){continue;}foreach($clean['rows'][$t] as $r){d10insert($t,$r,$clean['meta']);}}
  if(d10capture()!==$clean){throw new Exception('Reset không khớp toàn bộ snapshot, rollback');}
  $c->commit();$tx=false;$c->query('UNLOCK TABLES');$locked=false;$c->query('SET SESSION autocommit=1');
  // Chỉ xóa phiên của website DEMO trong thư mục riêng đã cố định ngoài webroot.
  $sessions=$dir.'/sessions';if(is_dir($sessions)){foreach(glob($sessions.'/sess_*') as $session){if(is_file($session)&&preg_match('/^sess_[A-Za-z0-9,-]+$/D',basename($session))){unlink($session);}}}
  if(d10protected()!==$protected){throw new Exception('Phát hiện nguồn/chính đổi trong cửa sổ reset');}
  echo 'PASS reset alphaone_demo bằng transaction/snapshot, giữ tài khoản/schema, không tắt FK/CHECK'.PHP_EOL;
 }elseif($action!=='audit'){throw new Exception('Action không hợp lệ');}
 $match=d10capture()===$clean;d10save($dir.'/reset-audit.json',['database'=>'alphaone_demo','matchesCleanSnapshot'=>$match,'cleanSha256'=>$manifest['sha256'],'accounts'=>count($clean['rows']['taikhoan'])]);
 echo 'Snapshot sạch hiện tại: '.($match?'KHỚP':'CHƯA RESET').PHP_EOL;
}catch(Throwable $e){if($tx){$c->rollback();}$tx=false;fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);$exitCode=1;}
finally{if($locked){$c->query('UNLOCK TABLES');}if($maintenance&&is_file($maintenance)&&str_contains(file_get_contents($maintenance),'M10_RESET_MAINTENANCE')){unlink($maintenance);}flock($snapshotLock,LOCK_UN);fclose($snapshotLock);$c->close();}
exit($exitCode);
