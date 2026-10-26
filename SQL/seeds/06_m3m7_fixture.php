<?php
// Fixture GIẢ ĐỊNH DEV M3–M7. Không ghi DB chính, không bơm tồn kho, không đổi 6 tài khoản cũ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/m15_cli.php';
function m37SeedRow($c,$table,$keys,$row){
    $where=implode(' AND ',array_map(fn($k)=>'`'.$k.'`=?',array_keys($keys)));
    $existing=m15Doc($c,'SELECT * FROM `'.$table.'` WHERE '.$where.' FOR UPDATE',array_values($keys));
    if($existing){foreach($row as $k=>$v){if((string)$existing[0][$k]!== (string)$v){throw new RuntimeException('Fixture đã đổi, không ghi đè: '.$table.'/'.$k);}}return;}
    $all=$keys+$row;$cols=array_keys($all);
    m15Doc($c,'INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES('.implode(',',array_fill(0,count($cols),'?')).')',array_values($all));
}
$c=null;$tx=false;
try{
    $a=getopt('',['apply','backup:','secrets:']);$apply=isset($a['apply']);
    if($apply){$b=m15DuongDanRieng($a['backup']??'');if(filesize($b)<10000){throw new Exception('Cần backup đầy đủ.');}}
    $cfg=include __DIR__.'/../../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_dev_m3m7_20261025',$cfg['db_port']);$c->set_charset('utf8mb4');
    if(m15Doc($c,'SELECT DATABASE() d')[0]['d']!=='alphaone_dev_m3m7_20261025'){throw new Exception('Sai DB');}
    if(count(m15Doc($c,"SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'"))!==41){throw new Exception('Sai 41 bảng');}
    if(!$apply){echo "DRY RUN: 12 đơn/KHSX chờ duyệt, vị trí 1000 bút, TP01–SP01 theo tài liệu, 2 tài khoản scope DEV. Không tồn mới.\n";exit;}
    $secret=m15DuongDanRieng($a['secrets']??'',false);
    $accounts=is_file($secret)?json_decode(file_get_contents($secret),true,32,JSON_THROW_ON_ERROR):[];
    foreach(['m37_kho2'=>['M37_TK_KHO2','NVQLK'],'m37_doc2'=>['M37_TK_DOC2','QUAN_DOC']] as $name=>$v){
        if(!isset($accounts[$name])){$pw=bin2hex(random_bytes(16));$accounts[$name]=['maTK'=>$v[0],'maVT'=>$v[1],'password'=>$pw,'hash'=>password_hash($pw,PASSWORD_DEFAULT)];}
    }
    // Lưu bí mật ngoài webroot/Git trước transaction để không làm mất mật khẩu nếu CLI bị ngắt.
    file_put_contents($secret,json_encode($accounts,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
    $c->begin_transaction();$tx=true;
    m37SeedRow($c,'KhoMatHang',['maKho'=>'TP01','maMH'=>'SP01'],[]);
    foreach(['M37_TP1_A'=>'TP01','M37_TP1_B'=>'TP01','M37_TP2_A'=>'TP02','M37_TP5_A'=>'TP05'] as $id=>$k){
        m37SeedRow($c,'ViTriKho',['maVTK'=>$id],['tenVTK'=>'GIẢ ĐỊNH DEV '.$id,'khuVuc'=>'TP_BUT','sucChua'=>'1000.000','trangThai'=>'HOAT_DONG','maKho'=>$k]);
    }
    m37SeedRow($c,'ViTriKho',['maVTK'=>'M37_TP1_OFF'],['tenVTK'=>'DEV ngừng sử dụng','khuVuc'=>'TP_BUT','sucChua'=>'1000.000','trangThai'=>'NGUNG_SU_DUNG','maKho'=>'TP01']);
    foreach($accounts as $name=>$r){m37SeedRow($c,'TaiKhoan',['maTK'=>$r['maTK']],['tenDN'=>$name,'matKhau'=>$r['hash'],'trangThai'=>'HOAT_DONG','maVT'=>$r['maVT']]);}
    m37SeedRow($c,'PhanCongKho',['maTK'=>'M37_TK_KHO2','maKho'=>'TP02'],[]);
    m37SeedRow($c,'PhanCongXuong',['maTK'=>'M37_TK_DOC2','maX'=>'XG02'],[]);
    for($i=1;$i<=12;$i++){
        $id=sprintf('M37_%02d',$i);$dh='DH_'.$id;$kh='KH_'.$id;
        m37SeedRow($c,'DonHang',['maDH'=>$dh],['ngayDat'=>'2026-10-25','hanGiao'=>'2026-11-30','trangThai'=>'DEV_M2','ghiChu'=>'GIẢ ĐỊNH KIỂM THỬ M3–M7, không vận hành.','maKH'=>'DEV_M2_KH01']);
        m37SeedRow($c,'ChiTietDH',['maCTDH'=>'CD_'.$id],['maDH'=>$dh,'maMH'=>'SP01','slDat'=>'100.000','ghiChu'=>'DEV; dùng BOM giả định đã được duyệt ở M2.']);
        // Trạng thái sẽ được GD duyệt thật qua website, seed không giả phê duyệt sản xuất.
        $old=m15Doc($c,'SELECT maKHSX FROM KeHoachSX WHERE maKHSX=? FOR UPDATE',[$kh]);
        if(!$old){m37SeedRow($c,'KeHoachSX',['maKHSX'=>$kh],['ngayLap'=>'2026-10-25','ngayBD'=>'2026-11-01','ngayHT'=>'2026-11-10','trangThai'=>'CHO_DUYET','ghiChu'=>'GIẢ ĐỊNH KIỂM THỬ M3–M7, không phải kế hoạch thật.','maDH'=>$dh]);}
        m37SeedRow($c,'ChiTietKHSX',['maCTKHSX'=>'CT_'.$id],['maKHSX'=>$kh,'maMH'=>'SP01','maX'=>'XG01','slSX'=>'100.000','ghiChu'=>'Fixture DEV, Quản đốc phải xác nhận lượng thực tế khi lập yêu cầu.']);
    }
    $c->commit();$tx=false;echo "COMMIT fixture DEV idempotent. Không tạo LoHang/phiếu/điều phối/tồn; 6 tài khoản gốc giữ nguyên.\n";
}catch(Throwable $e){if($c&&$tx){$c->rollback();}fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);exit(1);}finally{if($c){$c->close();}}
