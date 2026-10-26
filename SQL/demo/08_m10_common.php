<?php
// Công cụ CLI DEMO, không dùng qua HTTP. Không cho phép ghi alphaone hoặc DEV nguồn.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include_once __DIR__.'/../../tests/m8_kiem_tra_chi_doc.php';
include_once __DIR__.'/../seeds/11_tai_khoan_danh_sach.php';
// Hồ sơ mới của DEMO; không đổi các tài khoản DEV cũ trong helper M1.5.
function d10profiles(){return taiKhoanChinh11();}
function d10representatives(){
 $out=[];foreach(d10profiles() as $r){if(!in_array($r['maVT'],['NVQLK','QUAN_DOC'],true)||in_array($r['maTK'],['NVQLKTP01','QDXG01'],true)){$out[$r['maVT']]=$r;}}return $out;
}
function d10dir($path){$p=m15DuongDanRieng($path,false);if(!is_dir($p)){mkdir($p,0700,true);}return $p;}
function d10conn(){global $c;$cfg=include __DIR__.'/../../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_demo',$cfg['db_port']);$c->set_charset('utf8mb4');d10assert();return $c;}
function d10assert(){if(md('SELECT DATABASE() d')[0]['d']!=='alphaone_demo'){throw new Exception('Dừng: đích phải chính xác alphaone_demo');}}
function d10order($meta){
 // COLUMNS còn có cột của view; chỉ bảng có index tham gia thứ tự FK.
 $nodes=array_values(array_unique(array_column($meta['indexes'],'TABLE_NAME')));$result=[];
 while($nodes){$ready=[];foreach($nodes as $n){$parents=[];foreach($meta['fk'] as $f){if($f['TABLE_NAME']===$n&&$f['REFERENCED_TABLE_NAME']!==$n){$parents[]=$f['REFERENCED_TABLE_NAME'];}}if(!array_diff($parents,$result)){$ready[]=$n;}}
  if(!$ready){throw new Exception('FK có chu kỳ ngoài self-FK, không tự tắt ràng buộc');}sort($ready);$result=array_merge($result,$ready);$nodes=array_values(array_diff($nodes,$ready));
 }return $result;
}
function d10fixed(){return ['vaitro','taikhoan','kho','xuong','mathang','sanpham','nguyenlieu','dinhmucnl','khomathang','xuongsanpham','phancongkho','phancongxuong','vitrikho'];}
function d10capture(){
 global $c;d10assert();$meta=meta8('alphaone_demo');$snap=snapshot8('alphaone_demo');$rows=[];$ddl=[];
 foreach($snap as $t=>$v){$rows[$t]=md('SELECT * FROM `'.$t.'`');$ddl[$t]=md('SHOW CREATE TABLE `'.$t.'`')[0]['Create Table'];}
 return ['format'=>'alphaone-demo-snapshot-v1','database'=>'alphaone_demo','meta'=>$meta,'snapshot'=>$snap,'ddl'=>$ddl,'rows'=>$rows];
}
function d10save($file,$data){file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX);return hash_file('sha256',$file);}
function d10insert($t,$r,$meta=null){
 global $c;d10assert();if($meta!==null){foreach($meta['columns'] as $col){if($col['TABLE_NAME']===strtolower($t)&&preg_match('/(?:VIRTUAL|STORED|PERSISTENT) GENERATED/i',$col['EXTRA'])){unset($r[$col['COLUMN_NAME']]);}}}
 $cols=array_keys($r);md('INSERT INTO `'.$t.'` (`'.implode('`,`',$cols).'`) VALUES('.implode(',',array_fill(0,count($cols),'?')).')',array_values($r));
}
function d10ensure($t,$keys,$r,$ignore=[]){
 global $c;d10assert();$where=implode(' AND ',array_map(fn($k)=>'`'.$k.'`=?',array_keys($keys)));$old=md('SELECT * FROM `'.$t.'` WHERE '.$where.' FOR UPDATE',array_values($keys));
 if($old){foreach($r as $k=>$v){if(!in_array($k,$ignore,true)&&(string)$old[0][$k]!== (string)$v){throw new Exception('Xung đột DEMO '.$t.'/'.$k.'; không ghi đè.');}}return 0;}
 d10insert($t,$keys+$r);return 1;
}
function d10protected(){
 $out=[];foreach(['alphaone','alphaone_dev_m2final_20261025','alphaone_dev_m3m7_20261025','alphaone_dev_m9_catalog_20261025'] as $db){$out[$db]=snapshot8($db);}return $out;
}
