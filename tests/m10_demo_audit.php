<?php
// Kiểm tra chỉ đọc: DEMO sẵn sàng, mọi CSDL nguồn giữ nguyên.
include_once __DIR__.'/../SQL/demo/08_m10_common.php';
$a=getopt('',['private-dir:']);$dir=d10dir($a['private-dir']??'');d10conn();
try{
 $baselineFile=is_file($dir.'/sync-protected-before.json')?$dir.'/sync-protected-before.json':$dir.'/protected-before.json';
 $baseline=json_decode(file_get_contents($baselineFile),true,512,JSON_THROW_ON_ERROR);
 if(d10protected()!==$baseline){throw new Exception('CSDL chính hoặc DEV nguồn đã khác baseline');}
 $s=d10capture();$clean=json_decode(file_get_contents($dir.'/clean.snapshot.json'),true,512,JSON_THROW_ON_ERROR);
 if($s!==$clean){throw new Exception('DEMO chưa trở về snapshot sạch');}
 $fk=[];foreach($s['meta']['fk'] as $r){$fk[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']][]=$r;}
 foreach($fk as $rows){$join=[];$nn=[];foreach($rows as $r){$join[]='p.`'.$r['REFERENCED_COLUMN_NAME'].'`=c.`'.$r['COLUMN_NAME'].'`';$nn[]='c.`'.$r['COLUMN_NAME'].'` IS NOT NULL';}$r=$rows[0];
  if((int)md('SELECT COUNT(*) n FROM `'.$r['TABLE_NAME'].'` c LEFT JOIN `'.$r['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$join).' WHERE '.implode(' AND ',$nn).' AND p.`'.$r['REFERENCED_COLUMN_NAME'].'` IS NULL')[0]['n']){throw new Exception('Orphan '.$r['CONSTRAINT_NAME']);}
 }
 $views=md('SELECT TABLE_NAME,VIEW_DEFINITION FROM information_schema.views WHERE TABLE_SCHEMA=DATABASE()');
 foreach($views as $v){if(preg_match('/`alphaone(?:_dev[^`]*)?`\./',$v['VIEW_DEFINITION'])){throw new Exception('View còn phụ thuộc CSDL nguồn');}}
 if(count($s['rows'])!==41||count($fk)!==92||count($s['meta']['checks'])!==63){throw new Exception('Schema DEMO sai');}
 $accounts=md('SELECT tenDN,maVT,trangThai FROM TaiKhoan ORDER BY tenDN');
 if(count($accounts)!==20||md("SELECT maTK FROM TaiKhoan WHERE trangThai<>'HOAT_DONG'")){throw new Exception('Tài khoản không đủ/không hoạt động');}
 $data=['pass'=>true,'tables'=>41,'foreignKeys'=>count($fk),'checks'=>63,'views'=>count($views),'orphans'=>0,'cleanSnapshotMatches'=>true,'protectedDatabasesUnchanged'=>array_keys($baseline),'accounts'=>$accounts];
 d10save($dir.'/final-audit.json',$data);
 echo 'PASS DEMO sạch: 41 bảng,92 FK,63 CHECK; không orphan;20 tài khoản hoạt động.'.PHP_EOL;
 echo 'PASS alphaone và cả3 DEV nguồn giữ nguyên schema/dữ liệu so với baseline.'.PHP_EOL;
}finally{$c->close();}
