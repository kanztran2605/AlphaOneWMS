<?php
// Audit chỉ SELECT/SHOW; không sửa dữ liệu, không xuất mật khẩu/hash mật khẩu.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/../SQL/seeds/m15_cli.php';
$a=getopt('',['output:','before']);$out=m15DuongDanRieng($a['output']??'',false);
$cfg=include __DIR__.'/../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_dev_m3m7_20261025',$cfg['db_port']);$c->set_charset('utf8mb4');
function adoc($sql,$args=[]){global $c;return m15Doc($c,$sql,$args);}
function acheck($v,$name){if(!$v){throw new RuntimeException('FAIL audit: '.$name);}echo 'PASS audit: '.$name.PHP_EOL;}
function ahash($rows){$h=array_map(fn($r)=>hash('sha256',json_encode($r)),$rows);sort($h);return hash('sha256',json_encode($h));}
try{
 acheck(adoc('SELECT DATABASE() d')[0]['d']==='alphaone_dev_m3m7_20261025','đích DEV');
 $manual=[];
 foreach(['PhieuYCNhapKho'=>['maPYCN','YCFA010A9BD41E6D7BA8'],'ChiTietYCNhap'=>['maPYCN','YCFA010A9BD41E6D7BA8'],
  'LoHang'=>['maLo','M37_LO_MANUAL'],'KeHoachSX'=>['maKHSX','KH_M37_07'],'ChiTietKHSX'=>['maKHSX','KH_M37_07'],
  'PhanBoNhapKho'=>['maPYCN','YCFA010A9BD41E6D7BA8'],'PhieuNhapKho'=>['maPYCN','YCFA010A9BD41E6D7BA8'],'ChiTietPhieuNhap'=>['maLo','M37_LO_MANUAL']] as $t=>$v){
   $manual[$t]=ahash(adoc('SELECT * FROM `'.$t.'` WHERE `'.$v[0].'`=?',[$v[1]]));
 }
 $state=['manual'=>$manual,'rawStock'=>ahash(adoc("SELECT t.* FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo WHERE l.maMH<>'SP01'")),
  'accounts'=>ahash(adoc('SELECT * FROM TaiKhoan'))];
 $file=$out.'/audit-final-before.json';
 if(isset($a['before'])){if(is_file($file)){acheck(json_decode(file_get_contents($file),true)===$state,'snapshot trước đã có, không ghi đè');}
  else{file_put_contents($file,json_encode($state,JSON_PRETTY_PRINT));}echo "Đã giữ snapshot MANUAL/tồn nguyên liệu/tài khoản.\n";exit;}
 acheck(is_file($file)&&json_decode(file_get_contents($file),true)===$state,'MANUAL, tồn nguyên liệu và tài khoản không đổi');
 $tables=adoc("SELECT TABLE_NAME,ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'");
 acheck(count($tables)===41&&count(array_filter($tables,fn($t)=>$t['ENGINE']!=='InnoDB'))===0,'41 bảng InnoDB');
 $flags=adoc('SELECT @@foreign_key_checks fk,@@check_constraint_checks ck')[0];acheck((int)$flags['fk']===1&&(int)$flags['ck']===1,'FK/CHECK vẫn bật');
 foreach(['phieuycnhapkho'=>['maPYCN','maPYCNguon'],'chitietphieunhap'=>['maCTPN','maPBN']] as $t=>$v){
  $pk=adoc("SELECT COLUMN_NAME FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX",[$t]);
  $nullable=adoc("SELECT IS_NULLABLE FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",[$t,$v[1]]);
  acheck(array_column($pk,'COLUMN_NAME')===[$v[0]]&&$nullable[0]['IS_NULLABLE']==='YES','PK/nullable '.$t);
 }
 $fk=adoc("SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE
  FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
  WHERE k.CONSTRAINT_SCHEMA=DATABASE() ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION");
 $groups=[];foreach($fk as $r){$groups[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']][]=$r;}
 $orphans=[];
 foreach($groups as $key=>$rows){$join=[];$notnull=[];foreach($rows as $r){
   foreach(['TABLE_NAME','COLUMN_NAME','REFERENCED_TABLE_NAME','REFERENCED_COLUMN_NAME'] as $f){if(!preg_match('/^[a-zA-Z0-9_]+$/D',$r[$f])){throw new Exception('Tên schema không hợp lệ');}}
   $join[]='p.`'.$r['REFERENCED_COLUMN_NAME'].'`=c.`'.$r['COLUMN_NAME'].'`';$notnull[]='c.`'.$r['COLUMN_NAME'].'` IS NOT NULL';
  }$r=$rows[0];$sql='SELECT COUNT(*) n FROM `'.$r['TABLE_NAME'].'` c LEFT JOIN `'.$r['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$join).' WHERE '.implode(' AND ',$notnull).' AND p.`'.$r['REFERENCED_COLUMN_NAME'].'` IS NULL';
  if((int)adoc($sql)[0]['n']>0){$orphans[]=$key;}
 }
 acheck(count($groups)===92&&!$orphans,'92 FK, không có orphan (kể cả FK ghép)');
 acheck(!adoc("SELECT maMH FROM KhoMatHang WHERE maKho='TP02' AND maMH='SP01'"),'ngoại lệ SP01–TP02 đã gỡ');
 $sumTon=adoc("SELECT COALESCE(SUM(t.slTon),0) n FROM TonKho t WHERE t.maLo LIKE 'M37_%'")[0]['n'];
 $sumNhap=adoc("SELECT COALESCE(SUM(ct.slNhap),0) n FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho p ON p.maPN=ct.maPN WHERE ct.maLo LIKE 'M37_%' AND p.trangThai='DA_XAC_NHAN'")[0]['n'];
 $missing=adoc("SELECT ct.maCTPN FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho p ON p.maPN=ct.maPN LEFT JOIN TonKho t ON t.maLo=ct.maLo AND t.maVTK=ct.maVTK WHERE ct.maLo LIKE 'M37_%' AND p.trangThai='DA_XAC_NHAN' AND t.maTon IS NULL");
 acheck(bccomp($sumTon,$sumNhap,3)===0&&!$missing,'tồn TP bằng tổng nhập xác nhận cả hai chiều: '.$sumTon.' bút');
 $badState=adoc("SELECT maPBN FROM PhanBoNhapKho WHERE (slDaNhap=slDieuPhoi AND trangThai<>'DA_NHAP_KHO') OR (slDaNhap<slDieuPhoi AND trangThai<>'DA_DIEU_PHOI')");
 acheck(!$badState,'trạng thái phần điều phối đúng số đã nhập');
 $badAllocation=adoc("SELECT ct.maCTYN FROM ChiTietYCNhap ct JOIN PhieuYCNhapKho p ON p.maPYCN=ct.maPYCN WHERE p.loaiNhap='NHAP_THANH_PHAM' AND p.trangThai IN ('DA_DIEU_PHOI','DA_NHAP_KHO') AND ct.slDat<>(SELECT COALESCE(SUM(pb.slDieuPhoi),0) FROM PhanBoNhapKho pb WHERE pb.maPYCN=ct.maPYCN AND pb.maCTYN=ct.maCTYN)");
 acheck(!$badAllocation,'tổng phân bổ đúng QC đạt ở từng chi tiết');
 $stock=adoc("SELECT t.maLo,t.maVTK,v.maKho,t.slTon FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK WHERE t.maLo LIKE 'M37_%' ORDER BY t.maLo,t.maVTK");
 $byLot=adoc("SELECT l.maLo,COALESCE(SUM(t.slTon),0) ton FROM LoHang l LEFT JOIN TonKho t ON t.maLo=l.maLo WHERE l.maLo LIKE 'M37_%' GROUP BY l.maLo ORDER BY l.maLo");
 $pn=adoc("SELECT p.maPYCN,p.trangThai,ct.maLo,ct.slYC,ct.slDat,ct.slLoi FROM PhieuYCNhapKho p JOIN ChiTietYCNhap ct ON ct.maPYCN=p.maPYCN WHERE ct.maLo LIKE 'M37_%' ORDER BY ct.maLo");
 $result=['db'=>'alphaone_dev_m3m7_20261025','tables'=>count($tables),'foreignKeys'=>count($groups),'orphans'=>$orphans,'manualPreserved'=>true,'rawStockPreserved'=>true,'accountsPreserved'=>true,'stockTotal'=>$sumTon,'confirmedReceiptTotal'=>$sumNhap,'stock'=>$stock,'byLot'=>$byLot,'requests'=>$pn,'fkDefinition'=>$fk];
 file_put_contents($out.'/audit-final.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 echo json_encode(['byLot'=>$byLot],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
}finally{$c->close();}
