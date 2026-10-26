<?php
// Chạy đúng patch06 đã duyệt, kiểm chứng từng DDL; không import dữ liệu hoặc sửa code ứng dụng.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include __DIR__.'/../../tests/m8_kiem_tra_chi_doc.php';
function must8($v,$s){if(!$v){throw new RuntimeException($s);}echo 'PASS '.$s.PHP_EOL;}
function splits8($s){
 $s=preg_replace('/^\s*--[^\r\n]*/m','',$s);$out=[];$part='';$quoted=false;
 for($i=0,$n=strlen($s);$i<$n;$i++){$x=$s[$i];if($x==="'"){
  if($quoted&&$i+1<$n&&$s[$i+1]==="'"){$part.="''";$i++;continue;}$quoted=!$quoted;
 }if($x===';'&&!$quoted){if(trim($part)!==''){$out[]=trim($part);}$part='';}else{$part.=$x;}}
 if(trim($part)!==''){$out[]=trim($part);}if($quoted){throw new Exception('SQL quote chưa đóng');}return $out;
}
function rowsHash8($snap){return array_map(fn($t)=>['n'=>$t['n'],'data'=>$t['data']],$snap);}
function fkCount8($meta){$m=[];foreach($meta['fk'] as $r){$m[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']]=true;}return count($m);}
$c=null;$locked=false;$out='';$journal=[];
try{
 $a=getopt('',['target:','output:','backup:','approve:']);$target=$a['target']??'';
 must8(in_array($target,['alphaone','alphaone_m8_schema_check_20261025'],true),'đích được whitelist');
 must8(($a['approve']??'')==='ALPHAONE_M8_SCHEMA_V1','có mã phê duyệt rõ ràng');
 $out=m15DuongDanRieng($a['output']??'',false);if(!is_dir($out)){mkdir($out,0700,true);}
 $backup=m15DuongDanRieng($a['backup']??'');must8(filesize($backup)>10000,'backup tồn tại ngoài webroot/Git');
 $cfg=include __DIR__.'/../../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
 $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],$target,$cfg['db_port']);$c->set_charset('utf8mb4');
 must8(md('SELECT DATABASE() d')[0]['d']===$target,'DATABASE thực tế đúng đích');
 $before=snapshot8($target);$beforeMeta=meta8($target);$dev=meta8('alphaone_dev_m3m7_20261025');
 file_put_contents($out.'/before.json',json_encode(['snapshot'=>$before,'meta'=>$beforeMeta],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 must8(count($before)===41&&fkCount8($beforeMeta)===91,'trạng thái ban đầu41 bảng91 FK');
 foreach(['lohang','phieuycnhapkho','chitietphieunhap'] as $t){must8($before[$t]['n']===0,$t.' còn rỗng');}
 if($target==='alphaone'){
  $rehearsal=json_decode(file_get_contents(dirname($out).'/rehearsal/complete.json'),true);
  must8(!empty($rehearsal['pass']),'diễn tập schema-only đã PASS');
  $plan=json_decode(file_get_contents(dirname($out).'/main-before.json'),true);
  must8($before===$plan,'schema/dữ liệu chính không đổi so với phương án duyệt');
  $maintenance=__DIR__.'/../../.htaccess';must8(is_file($maintenance)&&str_contains(file_get_contents($maintenance),'ALPHAONE_M8_MAINTENANCE'),'cửa sổ bảo trì website đang bật');
 }
 $active=md("SELECT p.ID,p.DB,p.COMMAND FROM information_schema.PROCESSLIST p WHERE p.ID<>CONNECTION_ID() AND (p.DB='alphaone' AND p.COMMAND<>'Sleep' OR p.ID IN (SELECT trx_mysql_thread_id FROM information_schema.INNODB_TRX))");
 must8(!$active,'không có session ghi/transaction khác đang hoạt động');
 $flags=md('SELECT @@foreign_key_checks fk,@@check_constraint_checks ck,@@innodb_table_locks it')[0];
 must8((int)$flags['fk']===1&&(int)$flags['ck']===1&&(int)$flags['it']===1,'FK/CHECK và InnoDB table locks bật');
 $c->query('SET SESSION lock_wait_timeout=5');$c->query('SET SESSION autocommit=0');
 $names=array_keys($before);$c->query('LOCK TABLES '.implode(',',array_map(fn($t)=>'`'.$target.'`.`'.$t.'` WRITE',$names)));$locked=true;
 must8(snapshot8($target)===$before,'snapshot không đổi khi đã khóa41 bảng WRITE');
 // Connection thứ hai chỉ SELECT, phải bị khóa: kiểm chứng cách ly ghi/đọc trong cửa sổ DDL.
 $probe=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],$target,$cfg['db_port']);$probe->query('SET SESSION lock_wait_timeout=1');$blocked=false;
 try{$probe->query('SELECT COUNT(*) FROM LoHang');}catch(mysqli_sql_exception $e){$blocked=(int)$e->getCode()===1205;}finally{$probe->close();}
 must8($blocked,'connection khác bị khóa truy cập bảng đích');
 $file=__DIR__.'/06_m8_alphaone_alignment.proposed.sql';$sql=file_get_contents($file);$hash=hash('sha256',$sql);
 if($target!=='alphaone'){$sql=str_replace("DATABASE()='alphaone'","DATABASE()='".$target."'",$sql);}
 $c->query("SET @M8_MAIN_APPROVED='ALPHAONE_M8_SCHEMA_V1'");$step=0;
 foreach(splits8($sql) as $statement){
  if(!preg_match('/^(SET|SELECT|PREPARE m8_stmt|EXECUTE m8_stmt|DEALLOCATE PREPARE m8_stmt)\b/i',$statement)){throw new Exception('Câu lệnh ngoài patch cho phép');}
  $ddl=null;if(preg_match('/^EXECUTE m8_stmt$/i',$statement)){
   $ddl=md('SELECT @m8_sql s')[0]['s'];must8(str_starts_with($ddl,'ALTER TABLE '),'patch không bị SKIP/đổi thành DML');
   must8((int)md('SELECT @m8_gate g')[0]['g']===1,'gate patch06 vẫn hợp lệ');
  }
  $result=$c->query($statement);if($result instanceof mysqli_result){$result->free();}
  if($ddl!==null){
   $step++;$now=meta8($target);$expectFk=[1=>90,2=>90,3=>91,4=>90,5=>90,6=>91,7=>92,8=>92][$step]??-1;
   $open=md("SHOW OPEN TABLES FROM `".$target."` WHERE In_use>0");$held=array_column($open,'Table');sort($held);$sorted=$names;sort($sorted);
   must8($held===$sorted,'bước'.$step.' giữ khóa41 bảng');
   must8(fkCount8($now)===$expectFk,'bước'.$step.' FK đúng số dự kiến'.$expectFk);
   $removed=[];if(in_array($step,[1,2],true)){$removed=['fk_PhieuYCNhapKho_maPYCNguon'];}elseif(in_array($step,[4,5],true)){$removed=['fk_ChiTietPhieuNhap_maPBN'];}
   $expectedFk=array_values(array_filter($beforeMeta['fk'],fn($r)=>!in_array($r['CONSTRAINT_NAME'],$removed,true)));
   $actualFk=array_values(array_filter($now['fk'],fn($r)=>$r['CONSTRAINT_NAME']!=='fk_LoHang_maKhoDuKien'));
   must8($expectedFk===$actualFk,'bước'.$step.' giữ đúng định nghĩa FK còn lại');
   if($step>=2){$pk=array_values(array_filter($now['indexes'],fn($r)=>$r['TABLE_NAME']==='phieuycnhapkho'&&$r['INDEX_NAME']==='PRIMARY'));must8(array_column($pk,'COLUMN_NAME')===['maPYCN'],'PK phiếu đúng sau bước'.$step);}
   if($step>=5){$pk=array_values(array_filter($now['indexes'],fn($r)=>$r['TABLE_NAME']==='chitietphieunhap'&&$r['INDEX_NAME']==='PRIMARY'));must8(array_column($pk,'COLUMN_NAME')===['maCTPN'],'PK chi tiết đúng sau bước'.$step);}
   $snap=snapshot8($target);must8(rowsHash8($snap)===rowsHash8($before),'bước'.$step.' dữ liệu41 bảng nguyên vẹn');
   $journal[]=['step'=>$step,'ddl'=>$ddl,'fkCount'=>$expectFk,'locks'=>count($held),'pass'=>true];
   file_put_contents($out.'/ddl-journal.json',json_encode($journal,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
   file_put_contents($out.'/schema-step-'.$step.'.json',json_encode($now,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
  }
 }
 must8($step===8,'đã thực hiện đủ8 DDL của patch06');
 $actual=meta8($target);$dev['indexes']=array_values(array_filter($dev['indexes'],fn($r)=>$r['INDEX_NAME']!=='uq_m15_pycn_maPYCN'));
 must8($actual===$dev,'schema khớp DEV, trừ index UNIQUE dư đã duyệt bỏ qua');
 must8(rowsHash8(snapshot8($target))===rowsHash8($before),'mọi dữ liệu trước/sau bằng nhau');
 $c->query('UNLOCK TABLES');$locked=false;$c->query('SET SESSION autocommit=1');
 $final=snapshot8($target);$save=['pass'=>true,'target'=>$target,'ddlCount'=>$step,'patchSha256'=>$hash,'backupSha256'=>hash_file('sha256',$backup),'snapshot'=>$final,'meta'=>$actual,'dataPreserved'=>true];
 file_put_contents($out.'/complete.json',json_encode($save,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 echo 'PASS migration '.$target.PHP_EOL;
}catch(Throwable $e){
 if($out&&$c){try{file_put_contents($out.'/FAILED-schema.json',json_encode(['error'=>$e->getMessage(),'completedSteps'=>$journal,'actualMeta'=>meta8($target)],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));}catch(Throwable $ignored){}}
 fwrite(STDERR,'BLOCKED: '.$e->getMessage().'; dừng, không tự chạy tiếp hoặc restore.'.PHP_EOL);exit(1);
}finally{if($c){if($locked){try{$c->query('UNLOCK TABLES');}catch(Throwable $ignored){}}$c->close();}}
