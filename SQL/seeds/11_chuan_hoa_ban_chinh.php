<?php
// Bảo trì DML riêng alphaone: giữ schema/FK, đổi mã theo CASCADE, thêm tài khoản còn thiếu.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include_once __DIR__.'/../../tests/m8_kiem_tra_chi_doc.php';
include_once __DIR__.'/11_tai_khoan_danh_sach.php';
$a=getopt('',['private-dir:','confirm:']);if(($a['confirm']??'')!=='alphaone'){throw new Exception('Cần --confirm=alphaone');}
$dir=m15DuongDanRieng($a['private-dir']??'',false);if(!is_dir($dir)){mkdir($dir,0700,true);}
if(file_exists($dir.'/alphaone-before.sql')||file_exists($dir.'/before.json')){throw new Exception('Dùng thư mục backup mới, không ghi đè lịch sử.');}
$in=json_decode(stream_get_contents(STDIN,65537),true,32,JSON_THROW_ON_ERROR);$pw=$in['password']??null;unset($in);
if(!is_string($pw)||$pw===''||strlen($pw)>72||str_contains($pw,"\0")){throw new Exception('Mật khẩu đầu vào không hợp lệ.');}
$cfg=include __DIR__.'/../../config.php';if($cfg['db_name']!=='alphaone'){throw new Exception('Sai cấu hình website chính.');}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone',$cfg['db_port']);$c->set_charset('utf8mb4');
if(md('SELECT DATABASE() d')[0]['d']!=='alphaone'){throw new Exception('Sai database đích.');}
function save11($path,$v){$b=json_encode($v,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(file_put_contents($path,$b,LOCK_EX)!==strlen($b)){throw new Exception('Không ghi được backup/audit.');}}
function other11(){$v=[];foreach(md("SELECT SCHEMA_NAME FROM information_schema.schemata WHERE SCHEMA_NAME LIKE 'alphaone%' AND SCHEMA_NAME<>'alphaone'") as $r){$v[$r['SCHEMA_NAME']]=snapshot8($r['SCHEMA_NAME']);}return $v;}
function rename11($t,$col,$old,$new){
 $o=md('SELECT * FROM `'.$t.'` WHERE `'.$col.'`=?',[$old]);$n=md('SELECT * FROM `'.$t.'` WHERE `'.$col.'`=?',[$new]);
 if(!$o){if(!$n){throw new Exception('Thiếu mã nguồn/đích: '.$old);}return 0;}
 if($n){throw new Exception('Trùng mã đích: '.$new);}
 md('UPDATE `'.$t.'` SET `'.$col.'`=? WHERE `'.$col.'`=?',[$new,$old]);return 1;
}
function orphan11($meta){$groups=[];foreach($meta['fk'] as $r){$groups[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']][]=$r;}
 foreach($groups as $rows){$j=[];$nn=[];foreach($rows as $r){$j[]='p.`'.$r['REFERENCED_COLUMN_NAME'].'`=c.`'.$r['COLUMN_NAME'].'`';$nn[]='c.`'.$r['COLUMN_NAME'].'` IS NOT NULL';}$r=$rows[0];if((int)md('SELECT COUNT(*) n FROM `'.$r['TABLE_NAME'].'` c LEFT JOIN `'.$r['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$j).' WHERE '.implode(' AND ',$nn).' AND p.`'.$r['REFERENCED_COLUMN_NAME'].'` IS NULL')[0]['n']){throw new Exception('Orphan: '.$r['CONSTRAINT_NAME']);}}
}
$lock=fopen($dir.'/operation.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){throw new Exception('Đang bảo trì.');}
$maintenance=__DIR__.'/../../.htaccess';$owns=false;$tx=false;$commitAttempted=false;$committed=false;$exitCode=0;$defaults=null;
try{
 $f=@fopen($maintenance,'x');if(!$f){throw new Exception('Có cấu hình bảo trì khác; không ghi đè.');}$owns=true;
 fwrite($f,"# ALPHAONE_CATALOG_MAINTENANCE\nRewriteEngine On\nRewriteCond %{REQUEST_URI} !^/AlphaOneWMS/demo/\nRewriteRule ^ - [R=503,L]\n");fclose($f);
 if(md("SELECT ID FROM information_schema.PROCESSLIST WHERE DB='alphaone' AND ID<>CONNECTION_ID() AND (COMMAND<>'Sleep' OR ID IN (SELECT trx_mysql_thread_id FROM information_schema.INNODB_TRX))")){throw new Exception('Có phiên alphaone đang ghi.');}
 $before=snapshot8('alphaone');$meta=meta8('alphaone');$other=other11();if(count($before)!==41){throw new Exception('Không đủ41 bảng.');}orphan11($meta);
 $roster=taiKhoanChinh11();$maps=doiMaChinh11();foreach($roster as $r){if(isset($r['old'])){$maps[]=['TaiKhoan','maTK',$r['old'],$r['maTK']];}}
 foreach($maps as $map){foreach($meta['fk'] as $fk){if($fk['REFERENCED_TABLE_NAME']===strtolower($map[0])&&$fk['REFERENCED_COLUMN_NAME']===$map[1]&&$fk['UPDATE_RULE']!=='CASCADE'){throw new Exception('FK không CASCADE: '.$fk['CONSTRAINT_NAME']);}}}
 save11($dir.'/before.json',$before);save11($dir.'/other-before.json',$other);save11($dir.'/mapping.json',$maps);
 $escape=fn($v)=>'"'.str_replace(['\\','"',"\r","\n"],['\\\\','\\"','\\r','\\n'],(string)$v).'"';$defaults=$dir.'/mysql.private.cnf';
 file_put_contents($defaults,"[client]\nhost=".$escape($cfg['db_host'])."\nuser=".$escape($cfg['db_user'])."\npassword=".$escape($cfg['db_password'])."\nport=".(int)$cfg['db_port']."\n");
 $dump=$dir.'/alphaone-before.sql';$proc=proc_open(['C:/xampp/mysql/bin/mysqldump.exe','--defaults-extra-file='.$defaults,'--single-transaction','--routines','--events','--triggers','--hex-blob','--default-character-set=utf8mb4','--result-file='.$dump,'alphaone'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 if(!is_resource($proc)){throw new Exception('Không chạy được backup.');}fclose($pipes[0]);stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$rc=proc_close($proc);unlink($defaults);$defaults=null;
 if($rc!==0||!is_file($dump)||filesize($dump)<4096){throw new Exception('Backup không hợp lệ; chưa ghi.');}$sha=hash_file('sha256',$dump);
 save11($dir.'/backup-manifest.json',['database'=>'alphaone','tables'=>41,'sha256'=>$sha]);
 if(snapshot8('alphaone')!==$before){throw new Exception('Dữ liệu đổi trong cửa sổ backup.');}
 echo 'PASS backup SQL alphaone + checksum trước ghi.'.PHP_EOL;
 $c->begin_transaction();$tx=true;md('SELECT maTK FROM TaiKhoan FOR UPDATE');if(snapshot8('alphaone')!==$before){throw new Exception('Dữ liệu đổi trước transaction.');}
 $created=0;$renamed=0;
 foreach($roster as $r){
  if(!md("SELECT maVT FROM VaiTro WHERE maVT=? AND trangThai='HOAT_DONG'",[$r['maVT']])){throw new Exception('Vai trò chưa hoạt động.');}
  if(isset($r['old'])){$old=md('SELECT tenDN,maVT FROM TaiKhoan WHERE maTK=?',[$r['old']]);if($old&&($old[0]['tenDN']!==($r['oldLogin']??$r['tenDN'])||$old[0]['maVT']!==$r['maVT'])){throw new Exception('Sai định danh tài khoản cũ.');}$renamed+=rename11('TaiKhoan','maTK',$r['old'],$r['maTK']);}
  $tk=md('SELECT * FROM TaiKhoan WHERE maTK=?',[$r['maTK']]);
  if(!$tk){if(md('SELECT maTK FROM TaiKhoan WHERE tenDN=?',[$r['tenDN']])){throw new Exception('Trùng tên đăng nhập.');}md("INSERT INTO TaiKhoan(maTK,tenDN,matKhau,trangThai,maVT) VALUES(?,?,?,'HOAT_DONG',?)",[$r['maTK'],$r['tenDN'],password_hash($pw,PASSWORD_DEFAULT),$r['maVT']]);$created++;}
  else{if($tk[0]['maVT']!==$r['maVT']||$tk[0]['trangThai']!=='HOAT_DONG'||!password_verify($pw,$tk[0]['matKhau'])){throw new Exception('Tài khoản có thay đổi khác; không ghi đè.');}
   if($tk[0]['tenDN']!==$r['tenDN']){if($tk[0]['tenDN']!==($r['oldLogin']??$r['tenDN'])){throw new Exception('Tên đăng nhập không khớp.');}md('UPDATE TaiKhoan SET tenDN=? WHERE maTK=?',[$r['tenDN'],$r['maTK']]);}
  }
  foreach(['kho'=>['Kho','maKho','PhanCongKho'],'xuong'=>['Xuong','maX','PhanCongXuong']] as $type=>$v){if(!isset($r[$type])){continue;}
   if(!md('SELECT `'.$v[1].'` FROM `'.$v[0]."` WHERE `".$v[1]."`=? AND trangThai='HOAT_DONG'",[$r[$type]])){throw new Exception('Kho/xưởng không hoạt động.');}
   $assigned=md('SELECT `'.$v[1].'` FROM `'.$v[2].'` WHERE maTK=?',[$r['maTK']]);if($assigned&&array_column($assigned,$v[1])!==[$r[$type]]){throw new Exception('Có phân công khác; không ghi đè.');}
   if(!$assigned){md('INSERT INTO `'.$v[2].'`(maTK,`'.$v[1].'`) VALUES(?,?)',[$r['maTK'],$r[$type]]);}
  }
 }
 foreach(doiMaChinh11() as $m){$renamed+=rename11(...$m);}
 // Chỉ thay mô tả kỹ thuật đã biết, giữ bản gốc trong backup và nhãn minh họa.
 md("UPDATE KhachHang SET tenKH='Khách hàng minh họa Alpha One' WHERE maKH='KH0001' AND tenKH='Khách hàng thử nghiệm DEV M2'");
 foreach(['DH0001','DH0002','DH0003'] as $id){md('UPDATE DonHang SET ghiChu=? WHERE maDH=? AND ghiChu=?',['Đơn hàng minh họa, không phải giao dịch thực tế.',$id,'DEV M2: đơn thử nghiệm, không giao dịch thực.']);}
 md('UPDATE ChiTietDH SET ghiChu=? WHERE ghiChu=?',['Số lượng minh họa, chưa có định mức nguyên liệu.','Số lượng thử DEV, chưa có định mức.']);
 md('UPDATE KeHoachSX SET ghiChu=? WHERE ghiChu=?',['Kế hoạch minh họa; chưa có định mức nguyên liệu, chưa đủ điều kiện sản xuất.','DEV M2: CHƯA CÓ ĐỊNH MỨC; chỉ kiểm thử từ chối/chặn duyệt, chưa đủ điều kiện sản xuất.']);
 foreach(['ADMIN','GD'] as $role){md('UPDATE KeHoachSX SET lyDoTC=? WHERE lyDoTC=?',['Từ chối kế hoạch minh họa; đã ghi nhận người xử lý.','DEV M2: kiểm thử từ chối có lý do và lưu người xử lý '.$role.'.']);}
 md('UPDATE ChiTietKHSX SET ghiChu=? WHERE ghiChu=?',['Nội dung sản xuất minh họa, chưa sử dụng cho vận hành thực tế.','Fixture ngoại lệ M2, không phải kế hoạch vận hành.']);
 if(meta8('alphaone')!==$meta){throw new Exception('Schema thay đổi; rollback.');}orphan11($meta);
 $after=snapshot8('alphaone');$allowed=['taikhoan','phancongkho','phancongxuong','khachhang','donhang','chitietdh','kehoachsx','chitietkhsx'];foreach($before as $t=>$v){if(!in_array($t,$allowed,true)&&$after[$t]!==$v){throw new Exception('Bảng ngoài phạm vi đổi: '.$t);}}
 foreach(['khachhang','donhang','chitietdh','kehoachsx','chitietkhsx'] as $t){if($before[$t]['n']!==$after[$t]['n']){throw new Exception('Thay đổi số bản ghi nghiệp vụ.');}}
 if($after['taikhoan']['n']!==20||$after['phancongkho']['n']!==11||$after['phancongxuong']['n']!==5){throw new Exception('Số tài khoản/phân công không khớp.');}
 if(other11()!==$other){throw new Exception('Database khác thay đổi.');}
 $commitAttempted=true;$c->commit();$tx=false;$committed=true;
 save11($dir.'/after.json',$after);save11($dir.'/result.json',['pass'=>true,'createdAccounts'=>$created,'renamedIds'=>$renamed,'accounts'=>20,'warehouseAssignments'=>11,'workshopAssignments'=>5,'schemaUnchanged'=>true,'otherDatabasesUnchanged'=>true,'backupSha256'=>$sha]);
 echo 'PASS '.$created.' tài khoản mới; '.$renamed.' mã đổi;20 tài khoản,11 phân công kho,5 phân công xưởng;41 bảng/FK giữ nguyên.'.PHP_EOL;
}catch(Throwable $e){if($tx){try{$c->rollback();}catch(Throwable $ignored){}}if($commitAttempted&&!$committed){$owns=false;fwrite(STDERR,"BLOCKED: COMMIT chưa rõ kết quả; giữ bảo trì, đối chiếu backup.\n");}fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);$exitCode=1;}
finally{if($defaults&&is_file($defaults)){unlink($defaults);}if($owns&&is_file($maintenance)&&str_contains(file_get_contents($maintenance),'ALPHAONE_CATALOG_MAINTENANCE')){unlink($maintenance);}unset($pw);flock($lock,LOCK_UN);fclose($lock);$c->close();}
exit($exitCode);
