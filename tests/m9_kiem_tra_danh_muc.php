<?php
// M9 chỉ kiểm kê danh mục/readiness và hash; không login, không tạo chứng từ nghiệp vụ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include __DIR__.'/m8_kiem_tra_chi_doc.php';
$a=getopt('',['stage:','output:']);$out=m15DuongDanRieng($a['output']??'',false);if(!is_dir($out)){mkdir($out,0700,true);}
$cfg=include __DIR__.'/../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone',$cfg['db_port']);$c->set_charset('utf8mb4');
$data=json_decode(file_get_contents(__DIR__.'/../SQL/seeds/data/07_m9_catalog.json'),true,64,JSON_THROW_ON_ERROR);
function ck9($v,$s){if(!$v){throw new Exception('FAIL '.$s);}echo 'PASS '.$s.PHP_EOL;}
function readCatalog9(){return [
 'MatHang'=>md('SELECT maMH,tenMH,dvt,moTa,trangThai,slTonToiThieu FROM MatHang ORDER BY maMH'),
 'SanPham'=>md('SELECT * FROM SanPham ORDER BY maMH'),'NguyenLieu'=>md('SELECT * FROM NguyenLieu ORDER BY maMH'),
 'Kho'=>md('SELECT * FROM Kho ORDER BY maKho'),'Xuong'=>md('SELECT * FROM Xuong ORDER BY maX'),
 'KhoMatHang'=>md('SELECT * FROM KhoMatHang ORDER BY maKho,maMH'),'XuongSanPham'=>md('SELECT * FROM XuongSanPham ORDER BY maX,maMH'),
 'ViTriKho'=>md('SELECT * FROM ViTriKho ORDER BY maKho,maVTK'),
 'PhanCongKho'=>md('SELECT t.tenDN,t.maVT,p.maKho FROM PhanCongKho p JOIN TaiKhoan t ON t.maTK=p.maTK ORDER BY t.tenDN,p.maKho'),
 'PhanCongXuong'=>md('SELECT t.tenDN,t.maVT,p.maX FROM PhanCongXuong p JOIN TaiKhoan t ON t.maTK=p.maTK ORDER BY t.tenDN,p.maX'),
 'accounts'=>md('SELECT tenDN,maVT,trangThai FROM TaiKhoan ORDER BY tenDN'),
 'counts'=>array_map('intval',md("SELECT (SELECT COUNT(*) FROM DinhMucNL) AS DinhMucNL,(SELECT COUNT(*) FROM TonKho) AS TonKho,(SELECT COUNT(*) FROM LoHang) AS LoHang,
  (SELECT COUNT(*) FROM PhieuYCNhapKho WHERE maTKQC IS NOT NULL OR qcDuLieu IS NOT NULL) AS QC,(SELECT COUNT(*) FROM HangLoi) AS HangLoi,
  (SELECT COUNT(*) FROM PhanBoNhapKho) AS PhanBoNhapKho,(SELECT COUNT(*) FROM PhieuNhapKho) AS PhieuNhapKho,(SELECT COUNT(*) FROM KeHoachSX WHERE trangThai='SAN_SANG_SX') AS SAN_SANG_SX")[0])];}
try{
 $snap=snapshot8('alphaone');$meta=meta8('alphaone');
 ck9(count($snap)===41&&count($meta['checks'])===63,'schema chính M8 đủ41 bảng/63 CHECK');
 if(($a['stage']??'before')==='before'){
  ck9(!is_file($out.'/main-before.json'),'không ghi đè snapshot');
  file_put_contents($out.'/main-before.json',json_encode($snap,JSON_PRETTY_PRINT));file_put_contents($out.'/main-meta.json',json_encode($meta,JSON_PRETTY_PRINT));
  $catalog=readCatalog9();file_put_contents($out.'/main-catalog-before.json',json_encode($catalog,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
  echo json_encode(['catalogCounts'=>array_map(fn($x)=>is_array($x)?count($x):0,$catalog),'readinessCounts'=>$catalog['counts'],'assignments'=>[$catalog['PhanCongKho'],$catalog['PhanCongXuong']]],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
 }else{
  ck9($snap===json_decode(file_get_contents($out.'/main-before.json'),true),'schema và dữ liệu41 bảng chính nguyên vẹn');
  $c->select_db('alphaone_dev_m9_catalog_20261025');$after=snapshot8('alphaone_dev_m9_catalog_20261025');$devMeta=meta8('alphaone_dev_m9_catalog_20261025');
  ck9($meta===$devMeta,'schema DEV đúng M8, không DDL');
  $before=json_decode(file_get_contents($out.'/dev-before-seed.json'),true);
  foreach($after as $t=>$r){if(!in_array($t,['mathang','sanpham','nguyenlieu','khomathang','xuongsanpham'],true)){ck9($r===$before[$t],'không đổi '.$t);}}
  foreach(['MatHang'=>47,'SanPham'=>15,'NguyenLieu'=>32,'KhoMatHang'=>47,'XuongSanPham'=>15,'Kho'=>11,'Xuong'=>5] as $t=>$n){ck9((int)md('SELECT COUNT(*) n FROM `'.$t.'`')[0]['n']===$n,'đủ '.$t.' '.$n);}
  $checked=0;foreach($data['rows'] as $t=>$rows){foreach($rows as $r){$keys=array_intersect_key($r,array_flip(['maMH','maKho','maX']));$where=implode(' AND ',array_map(fn($k)=>'`'.$k.'`=?',array_keys($keys)));$actual=md('SELECT * FROM `'.$t.'` WHERE '.$where,array_values($keys));
    if(count($actual)!==1){throw new Exception('Thiếu/trùng '.$t.'/'.implode('|',$keys));}$checked++;
    foreach($r as $k=>$v){if($t==='MatHang'&&in_array($k,['moTa','trangThai'],true)){continue;}if($actual[0][$k]!==$v){throw new Exception('Sai nguồn '.$t.'/'.$r['maMH'].'/'.$k);}}
  }}ck9($checked===156,'156 mục/quan hệ đúng nguồn, không trùng');
  $baseline=json_decode(file_get_contents($out.'/copied-catalog-rows.json'),true);
  foreach($baseline as $t=>$rows){foreach($rows as $r){$key=in_array($t,['KhoMatHang','PhanCongKho','PhanCongXuong','XuongSanPham'],true)?array_intersect_key($r,array_flip(['maTK','maMH','maKho','maX'])):array_intersect_key($r,array_flip(['maVT','maTK','maKho','maX','maMH','maVTK']));
    // Các bảng đơn có maVT/maKho tham chiếu: dùng PK thật để tìm lại toàn bộ bản ghi.
    $pks=md("SELECT COLUMN_NAME FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX",[$t]);$key=[];foreach($pks as $pk){$key[$pk['COLUMN_NAME']]=$r[$pk['COLUMN_NAME']];}
    $where=implode(' AND ',array_map(fn($k)=>'`'.$k.'`=?',array_keys($key)));$same=md('SELECT * FROM `'.$t.'` WHERE '.$where,array_values($key));if(count($same)!==1||$same[0]!==$r){throw new Exception('Đã đổi bản ghi cũ '.$t);}
  }}ck9(true,'tất cả bản ghi danh mục/tài khoản cũ được giữ nguyên');
  $catalog=readCatalog9();$blocked=$catalog['counts'];ck9(array_sum($blocked)===0,'không BOM, tồn, QC hoặc chứng từ sản xuất giả');
  ck9(!md("SELECT maMH FROM KhoMatHang WHERE maMH='SP01' AND maKho<>'TP01'"),'SP01 chỉ TP01');
  $fks=[];foreach($devMeta['fk'] as $r){$fks[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']][]=$r;}
  foreach($fks as $rs){$join=[];$nn=[];foreach($rs as $r){$join[]='p.`'.$r['REFERENCED_COLUMN_NAME'].'`=c.`'.$r['COLUMN_NAME'].'`';$nn[]='c.`'.$r['COLUMN_NAME'].'` IS NOT NULL';}$r=$rs[0];
   if((int)md('SELECT COUNT(*) n FROM `'.$r['TABLE_NAME'].'` c LEFT JOIN `'.$r['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$join).' WHERE '.implode(' AND ',$nn).' AND p.`'.$r['REFERENCED_COLUMN_NAME'].'` IS NULL')[0]['n']){throw new Exception('Orphan '.$r['CONSTRAINT_NAME']);}}
  ck9(count($fks)===92,'92 FK hợp lệ không orphan');
  file_put_contents($out.'/dev-after.json',json_encode($after,JSON_PRETTY_PRINT));file_put_contents($out.'/dev-catalog-after.json',json_encode($catalog,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 }
}finally{$c->close();}
