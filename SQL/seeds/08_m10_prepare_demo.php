<?php
include_once __DIR__.'/../demo/08_m10_common.php';
$a=getopt('',['private-dir:']);$dir=d10dir($a['private-dir']??'');$cfg=include __DIR__.'/../../config.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_dev_m3m7_20261025',$cfg['db_port']);$c->set_charset('utf8mb4');
$source='alphaone_dev_m3m7_20261025';$sourceMeta=meta8($source);$sourceSnap=snapshot8($source);
if(md("SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA='alphaone_demo' AND TABLE_NAME='taikhoan'")&&md("SELECT maTK FROM alphaone_demo.TaiKhoan WHERE maTK='ADMIN'")){throw new Exception('DEMO đã dùng hồ sơ20 tài khoản. Không chạy seed M10 cũ; dùng SQL/seeds/12_dong_bo_demo.php hoặc reset snapshot hiện hành.');}
if(count($sourceSnap)!==41||count($sourceMeta['checks'])!==63){throw new Exception('Schema nguồn không đúng M3–M7 đã PASS');}
if(md('SELECT TRIGGER_NAME FROM information_schema.triggers WHERE TRIGGER_SCHEMA=?',[$source])){throw new Exception('Nguồn còn trigger lạ, không sao chép');}
$protected=d10protected();if(!is_file($dir.'/protected-before.json')){d10save($dir.'/protected-before.json',$protected);}elseif($protected!==json_decode(file_get_contents($dir.'/protected-before.json'),true)){throw new Exception('Nguồn/chính thay đổi từ lần chuẩn bị trước');}
$base=[];foreach(['VaiTro','Kho','Xuong','MatHang','SanPham','NguyenLieu'] as $t){$base[strtolower($t)]=md('SELECT * FROM `'.$source.'`.`'.$t.'`');}
$ids=array_column(m15TaiKhoan(),'maTK');$base['taikhoan']=md('SELECT * FROM `'.$source.'`.TaiKhoan WHERE maTK IN ('.implode(',',array_fill(0,6,'?')).')',$ids);
if(count($base['taikhoan'])!==6){throw new Exception('Nguồn không đủ6 tài khoản');}
foreach($base['taikhoan'] as $tk){if($tk['trangThai']!=='HOAT_DONG'){throw new Exception('Tài khoản nguồn chưa hoạt động');}}
$create=[];foreach($sourceSnap as $t=>$v){$create[$t]=md('SHOW CREATE TABLE `'.$source.'`.`'.$t.'`')[0]['Create Table'];}
$order=d10order($sourceMeta);$exists=md("SELECT SCHEMA_NAME FROM information_schema.schemata WHERE SCHEMA_NAME='alphaone_demo'");
if(!$exists){$c->query('CREATE DATABASE alphaone_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');}
$c->select_db('alphaone_demo');$present=snapshot8('alphaone_demo');
if(count($present)<41){foreach($present as $t=>$v){if(!isset($sourceSnap[$t])||$v['schema']!==$sourceSnap[$t]['schema']||$v['n']!==0){throw new Exception('Bản DEMO dở dang không rỗng/khác nguồn, không ghi đè');}}
 foreach($order as $t){if(!isset($present[$t])){$c->query($create[$t]);}}
}
foreach(md("SELECT TABLE_NAME FROM information_schema.views WHERE TABLE_SCHEMA=?",[$source]) as $v){$name=$v['TABLE_NAME'];$view=md('SHOW CREATE VIEW `'.$source.'`.`'.$name.'`')[0]['Create View'];
 foreach(['alphaone','alphaone_dev_m2final_20261025',$source] as $dbref){$view=str_replace('`'.$dbref.'`.','`alphaone_demo`.',$view);}
 if(!md('SELECT TABLE_NAME FROM information_schema.views WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$name])){$c->query($view);}
 $actual=md('SHOW CREATE VIEW `'.$name.'`')[0]['Create View'];if(str_replace('`alphaone_demo`.','',$actual)!==str_replace('`alphaone_demo`.','',$view)){d10save($dir.'/view-diff.json',['actual'=>$actual,'expected'=>$view]);throw new Exception('View DEMO khác định nghĩa nguồn đã chuyển đích');}
}
d10assert();if(meta8('alphaone_demo')!==$sourceMeta){throw new Exception('Schema DEMO khác nguồn; không tự ALTER/reset');}
$c->begin_transaction();$count=0;
try{
 foreach($order as $t){foreach($base[$t]??[] as $r){$pks=array_values(array_filter($sourceMeta['indexes'],fn($x)=>$x['TABLE_NAME']===$t&&$x['INDEX_NAME']==='PRIMARY'));$k=[];foreach($pks as $pk){$k[$pk['COLUMN_NAME']]=$r[$pk['COLUMN_NAME']];}$count+=d10ensure($t,$k,array_diff_key($r,$k));}}
 $count+=d10ensure('PhanCongKho',['maTK'=>'DEV_TK_NVQLK','maKho'=>'TP01'],[]);
 $count+=d10ensure('PhanCongXuong',['maTK'=>'DEV_TK_QUAN_DOC','maX'=>'XG01'],[]);
 $count+=d10ensure('KhoMatHang',['maKho'=>'TP01','maMH'=>'SP01'],[]);$count+=d10ensure('XuongSanPham',['maX'=>'XG01','maMH'=>'SP01'],[]);
 $tag='GIẢ ĐỊNH DEMO M10, không phải dữ liệu sản xuất chính thức.';
 $count+=d10ensure('ViTriKho',['maVTK'=>'DEMO_VT_TP01'],['tenVTK'=>'Vị trí TP01 DEMO - giả định1000 bút','khuVuc'=>'TP_BUT','sucChua'=>'1000.000','trangThai'=>'HOAT_DONG','maKho'=>'TP01']);
 $day=md("SELECT ngayDat FROM DonHang WHERE maDH='DEMO_DH100'")[0]['ngayDat']??(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');$date=new DateTimeImmutable($day);
 $bom=['NL001'=>['1.000','NL01','120.000'],'NL013'=>['1.000','NL03','120.000'],'NL016'=>['1.000','NL04','120.000'],'NL023'=>['0.005','NL05','1.000']];
 foreach($bom as $nl=>$b){
  $count+=d10ensure('DinhMucNL',['maDM'=>'DEMO_DM_'.$nl],['slCan'=>$b[0],'ghiChu'=>$tag.' SP01 màu đen: vỏ/đầu/cơ chế1 mỗi loại; mực0,005 chai/bút, giả định chai100mL và0,5mL/bút.','maMHSP'=>'SP01','maMHNL'=>$nl]);
  $count+=d10ensure('KhoMatHang',['maKho'=>$b[1],'maMH'=>$nl],[]);
 }
 if(!md("SELECT maDot FROM DotKiemKe WHERE maDot='DEMO_DOT'")){
  $count+=d10ensure('DotKiemKe',['maDot'=>'DEMO_DOT'],['tenDot'=>'Khởi tạo số dư DEMO có chứng từ','ngayBD'=>$day,'ngayKT'=>null,'trangThai'=>'DANG_THUC_HIEN','ghiChu'=>$tag]);
  $count+=d10ensure('PhanCongKiemKe',['maDot'=>'DEMO_DOT','maTK'=>'DEV_TK_QC'],[]);
  foreach($bom as $nl=>$b){$vt='DEMO_V_'.$nl;$lo='DEMO_L_'.$nl;$ton='DEMO_T_'.$nl;$kk='DEMO_KK_'.$nl;$dc='DEMO_DC_'.$nl;
   $count+=d10ensure('ViTriKho',['maVTK'=>$vt],['tenVTK'=>'Vị trí nguyên liệu DEMO '.$nl,'khuVuc'=>'DEMO_NGUYEN_LIEU','sucChua'=>$nl==='NL023'?'10.000':'1000.000','trangThai'=>'HOAT_DONG','maKho'=>$b[1]]);
   $count+=d10ensure('LoHang',['maLo'=>$lo],['ngaySX'=>$day,'hsd'=>$date->modify('+1 year')->format('Y-m-d'),'trangThai'=>'DANG_LUU_KHO','ghiChu'=>$tag,'maMH'=>$nl,'maKHSX'=>null]);
   $count+=d10ensure('TonKho',['maTon'=>$ton],['slTon'=>'0.000','maLo'=>$lo,'maVTK'=>$vt]);
   $count+=d10ensure('PhieuKiemKe',['maPKK'=>$kk],['ngayKK'=>$day.' 08:00:00','trangThai'=>'CHO_GIAI_TRINH','ghiChu'=>$tag,'maDot'=>'DEMO_DOT','maKho'=>$b[1],'maTKKiemKe'=>'DEV_TK_QC']);
   $count+=d10ensure('ChiTietKiemKe',['maCTKK'=>'DEMO_CKK_'.$nl],['slHT'=>'0.000','slTT'=>$b[2],'ghiChu'=>$tag.' Số đếm mở đầu giả định.','maPKK'=>$kk,'maLo'=>$lo,'maVTK'=>$vt]);
   $count+=d10ensure('PhieuDieuChinhTon',['maPDC'=>$dc],['ngayLap'=>$day,'lyDo'=>'Khởi tạo DEMO','noiDungGT'=>$tag,'trangThai'=>'CHO_PHE_DUYET','ghiChu'=>$tag.' Mô phỏng phê duyệt khởi tạo, không phải quyết định vận hành.','maPKK'=>$kk,'maTKGiaiTrinh'=>'DEV_TK_NVDPK','maTKDuyet'=>null]);
   md("UPDATE PhieuKiemKe SET trangThai='CHO_GD_XU_LY' WHERE maPKK=?",[$kk]);
   md("UPDATE PhieuDieuChinhTon SET trangThai='DA_PHE_DUYET',maTKDuyet='DEV_TK_GD',tgXL=NOW() WHERE maPDC=?",[$dc]);
   md("UPDATE TonKho t JOIN ChiTietKiemKe ct ON ct.maLo=t.maLo AND ct.maVTK=t.maVTK JOIN PhieuDieuChinhTon p ON p.maPKK=ct.maPKK SET t.slTon=t.slTon+ct.slLech,t.ngayCN=NOW() WHERE p.maPDC=? AND t.slTon=ct.slHT AND p.trangThai='DA_PHE_DUYET'",[$dc]);
   if(md('SELECT slTon FROM TonKho WHERE maTon=?',[$ton])[0]['slTon']!==$b[2]){throw new Exception('Ledger tồn DEMO không khớp');}md("UPDATE PhieuKiemKe SET trangThai='HOAN_TAT' WHERE maPKK=?",[$kk]);
  }md("UPDATE DotKiemKe SET trangThai='HOAN_TAT',ngayKT=? WHERE maDot='DEMO_DOT'",[$day]);
 }
 $count+=d10ensure('KhachHang',['maKH'=>'DEMO_KHACH'],['tenKH'=>'Khách hàng DEMO Alpha One','trangThai'=>'HOAT_DONG']);
 $count+=d10ensure('DonHang',['maDH'=>'DEMO_DH100'],['ngayDat'=>$day,'hanGiao'=>$date->modify('+30 days')->format('Y-m-d'),'trangThai'=>'DEMO','ghiChu'=>$tag,'maKH'=>'DEMO_KHACH']);
 $count+=d10ensure('ChiTietDH',['maCTDH'=>'DEMO_CTDH100'],['slDat'=>'100.000','ghiChu'=>$tag,'maDH'=>'DEMO_DH100','maMH'=>'SP01']);
 $count+=d10ensure('KeHoachSX',['maKHSX'=>'DEMO_KH100'],['ngayLap'=>$day,'ngayBD'=>$date->modify('+1 day')->format('Y-m-d'),'ngayHT'=>$date->modify('+7 days')->format('Y-m-d'),'trangThai'=>'CHO_DUYET','ghiChu'=>$tag.' Kịch bản100 bút SP01 màu đen.','maDH'=>'DEMO_DH100'],['trangThai']);
 $count+=d10ensure('ChiTietKHSX',['maCTKHSX'=>'DEMO_CTKH100'],['slSX'=>'100.000','ghiChu'=>$tag,'maKHSX'=>'DEMO_KH100','maMH'=>'SP01','maX'=>'XG01']);
 $c->commit();echo 'PASS seed DEMO: '.$count.' dòng mới; không reset trạng thái đã xử lý.'.PHP_EOL;
}catch(Throwable $e){$c->rollback();throw $e;}
if(d10protected()!==$protected){throw new Exception('Phát hiện thay đổi ngoài DEMO');}
d10save($dir.'/prepared.json',['pass'=>true,'database'=>'alphaone_demo','schema'=>$sourceMeta,'source'=>$source]);
$c->close();
