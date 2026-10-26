<?php
// Chỉ dùng trên bản sao DEV có tên cố định. Không bao giờ ghi alphaone.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/m15_cli.php';

function m2dMa($prefix,$text){return $prefix.strtoupper(substr(hash('sha256',$text),0,20-strlen($prefix)));}
function m2dInsert($c,$table,$row){
    $cols=array_keys($row);
    m15Doc($c,'INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')',array_values($row));
}
$c=null;$tx=false;$locked=false;
try{
    $args=getopt('',['apply','backup:']);$apply=isset($args['apply']);
    if($apply){$backup=m15DuongDanRieng($args['backup']??'');if(filesize($backup)<1024){throw new RuntimeException('Backup trống.');}}
    $cfg=include __DIR__.'/../../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db='alphaone_dev_m2final_20261025';
    $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],$db,$cfg['db_port']);mysqli_set_charset($c,'utf8mb4');
    if(m15Doc($c,'SELECT DATABASE() d')[0]['d']!==$db){throw new RuntimeException('Sai DB DEV.');}
    $doc=glob(__DIR__.'/../../docs/reference/Kho - *.docx');
    if(count($doc)!==1 || hash_file('sha256',$doc[0])!=='5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869'){
        throw new RuntimeException('Nguồn danh mục đã thay đổi.');
    }
    $tables=m15Doc($c,"SELECT TABLE_NAME,ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'");
    if(count($tables)!==41){throw new RuntimeException('Không đủ 41 bảng.');}
    foreach($tables as $table){if($table['ENGINE']!=='InnoDB'){throw new RuntimeException('Cần InnoDB.');}}
    $flags=m15Doc($c,'SELECT @@foreign_key_checks fk,@@check_constraint_checks ck')[0];
    if((int)$flags['fk']!==1 || (int)$flags['ck']!==1){throw new RuntimeException('FK/CHECK phải bật.');}
    $roles=[];
    foreach(['GD'=>'giamdoc','NVDPK'=>'dieuphoi','QC'=>'qc'] as $role=>$name){
        $tk=m15Doc($c,"SELECT t.maTK FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT
            WHERE t.tenDN=? AND t.maVT=? AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'",[$name,$role]);
        if(count($tk)!==1){throw new RuntimeException('Tài khoản DEV không hợp lệ: '.$role);}$roles[$role]=$tk[0]['maTK'];
    }
    // GIẢ ĐỊNH TEST: 1 vỏ, 1 đầu, 1 cơ chế và 0,005 chai mực đen/1 bút SP01.
    // Giả định 1 chai = 100 mL, 0,5 mL/bút. Không phải BOM thực tế của nhà máy.
    $bom=['NL001'=>['1.000','NL01','120.000','Vỏ'], 'NL013'=>['1.000','NL03','120.000','Cái'],
          'NL016'=>['1.000','NL04','120.000','Bộ'], 'NL023'=>['0.005','NL05','1.000','Chai/lọ']];
    echo 'DB='.$db."\n";foreach($bom as $nl=>$b){echo 'GIẢ ĐỊNH TEST SP01: '.$nl.'='.$b[0].' '.$b[3].'/bút; tồn giả định '.$b[2]."\n";}
    if(!$apply){echo "DRY-RUN: chưa ghi. Chạy --apply --backup=FILE sau khi đã sao chép DB.\n";exit;}
    $locked=(int)m15Doc($c,"SELECT GET_LOCK('alphaone_m2_final_dev',5) ok")[0]['ok']===1;
    if(!$locked){throw new RuntimeException('Fixture khác đang chạy.');}
    if(m15Doc($c,"SELECT maDot FROM DotKiemKe WHERE maDot='M2D_DOT'")){
        foreach($bom as $nl=>$b){
            $dm=m15Doc($c,'SELECT slCan,ghiChu FROM DinhMucNL WHERE maMHSP=? AND maMHNL=?',['SP01',$nl]);
            $ton=m15Doc($c,'SELECT slTon FROM TonKho WHERE maTon=?',['M2D_T_'.$nl]);
            if(count($dm)!==1 || $dm[0]['slCan']!==$b[0] || !str_starts_with($dm[0]['ghiChu'],'GIẢ ĐỊNH TEST')
                || count($ton)!==1 || $ton[0]['slTon']!==$b[2]){throw new RuntimeException('Fixture đã thay đổi; không ghi đè.');}
        }
        echo "GIỮ NGUYÊN: fixture đã có, không khởi tạo lại tồn.\n";exit;
    }
    if(m15Doc($c,"SELECT maDM FROM DinhMucNL WHERE maMHSP='SP01'") || m15Doc($c,'SELECT maTon FROM TonKho LIMIT 1')){
        throw new RuntimeException('Cần bản sao chưa có BOM SP01 hoặc tồn; không ghi đè dữ liệu đang có.');
    }
    mysqli_begin_transaction($c);$tx=true;
    $tag='GIẢ ĐỊNH TEST DEV M2; không phải chứng từ/định mức thực tế.';
    m2dInsert($c,'DotKiemKe',['maDot'=>'M2D_DOT','tenDot'=>'Kiểm kê khởi tạo fixture DEV M2','ngayBD'=>'2026-10-25',
        'ngayKT'=>null,'trangThai'=>'DANG_THUC_HIEN','ghiChu'=>$tag]);
    m2dInsert($c,'PhanCongKiemKe',['maDot'=>'M2D_DOT','maTK'=>$roles['QC']]);
    foreach($bom as $nl=>$b){
        if(!m15Doc($c,'SELECT m.maMH FROM MatHang m JOIN NguyenLieu n ON n.maMH=m.maMH WHERE m.maMH=? AND m.dvt=?',[$nl,$b[3]])){
            throw new RuntimeException('Nguyên liệu/đơn vị không đúng nguồn: '.$nl);
        }
        m2dInsert($c,'DinhMucNL',['maDM'=>'M2D_DM_'.$nl,'slCan'=>$b[0],
            'ghiChu'=>$tag.' '.$b[0].' '.$b[3].'/bút; chỉ chọn mực đen; chai giả định 100 mL.','maMHSP'=>'SP01','maMHNL'=>$nl]);
        if(!m15Doc($c,'SELECT maKho FROM KhoMatHang WHERE maKho=? AND maMH=?',[$b[1],$nl])){
            m2dInsert($c,'KhoMatHang',['maKho'=>$b[1],'maMH'=>$nl]);
        }
        $vt='M2D_V_'.$nl;$lo='M2D_L_'.$nl;$ton='M2D_T_'.$nl;$pkk='M2D_KK_'.$nl;$pdc='M2D_DC_'.$nl;
        m2dInsert($c,'ViTriKho',['maVTK'=>$vt,'tenVTK'=>'Vị trí TEST '.$nl,'khuVuc'=>'DEV_M2_TEST_ONLY',
            'sucChua'=>$nl==='NL023'?'10.000':'1000.000','trangThai'=>'HOAT_DONG','maKho'=>$b[1]]);
        m2dInsert($c,'LoHang',['maLo'=>$lo,'ngaySX'=>'2026-10-25','hsd'=>'2027-10-25','trangThai'=>'DANG_LUU_KHO',
            'ghiChu'=>$tag,'maMH'=>$nl,'maKHSX'=>null]);
        // Chỉ tạo dòng tồn bằng 0. Lượng dương chỉ phát sinh sau biên bản + giải trình + duyệt điều chỉnh.
        m2dInsert($c,'TonKho',['maTon'=>$ton,'slTon'=>'0.000','maLo'=>$lo,'maVTK'=>$vt]);
        m2dInsert($c,'PhieuKiemKe',['maPKK'=>$pkk,'ngayKK'=>'2026-10-25 12:00:00','trangThai'=>'CHO_GIAI_TRINH',
            'ghiChu'=>$tag,'maDot'=>'M2D_DOT','maKho'=>$b[1],'maTKKiemKe'=>$roles['QC']]);
        m2dInsert($c,'ChiTietKiemKe',['maCTKK'=>'M2D_CK_'.$nl,'slHT'=>'0.000','slTT'=>$b[2],
            'ghiChu'=>'Số đếm GIẢ ĐỊNH để khởi tạo fixture, không phải kiểm kê thực tế.','maPKK'=>$pkk,'maLo'=>$lo,'maVTK'=>$vt]);
        m2dInsert($c,'PhieuDieuChinhTon',['maPDC'=>$pdc,'ngayLap'=>'2026-10-25','lyDo'=>'Khởi tạo số dư DEV có chứng từ',
            'noiDungGT'=>$tag.' Giả định số đếm '.$b[2].' '.$b[3].' từ số dư 0.','trangThai'=>'CHO_PHE_DUYET',
            'lyDoTC'=>null,'tgXL'=>null,'ghiChu'=>'MÔ PHỎNG quyết định của tài khoản GD trong fixture, không phải duyệt vận hành.',
            'maPKK'=>$pkk,'maTKGiaiTrinh'=>$roles['NVDPK'],'maTKDuyet'=>null]);
        m15Doc($c,"UPDATE PhieuKiemKe SET trangThai='CHO_GD_XU_LY' WHERE maPKK=?",[$pkk]);
        $ct=m15Doc($c,'SELECT slHT,slTT,slLech FROM ChiTietKiemKe WHERE maPKK=? FOR UPDATE',[$pkk])[0];
        $hienTai=m15Doc($c,'SELECT slTon FROM TonKho WHERE maTon=? FOR UPDATE',[$ton])[0]['slTon'];
        if($ct['slHT']!==$hienTai || $ct['slTT']!==$b[2] || $ct['slLech']!==$b[2]){throw new RuntimeException('Biên bản không khớp tồn.');}
        m15Doc($c,"UPDATE PhieuDieuChinhTon SET trangThai='DA_PHE_DUYET',maTKDuyet=?,tgXL=NOW()
            WHERE maPDC=? AND maPKK=? AND trangThai='CHO_PHE_DUYET'",[$roles['GD'],$pdc,$pkk]);
        m15Doc($c,"UPDATE TonKho t JOIN ChiTietKiemKe ct ON ct.maLo=t.maLo AND ct.maVTK=t.maVTK
            JOIN PhieuDieuChinhTon p ON p.maPKK=ct.maPKK
            SET t.slTon=t.slTon+ct.slLech,t.ngayCN=NOW()
            WHERE p.maPDC=? AND p.trangThai='DA_PHE_DUYET' AND t.maTon=? AND t.slTon=ct.slHT",[$pdc,$ton]);
        if(m15Doc($c,'SELECT slTon FROM TonKho WHERE maTon=?',[$ton])[0]['slTon']!==$b[2]){throw new RuntimeException('Điều chỉnh tồn thất bại.');}
        m15Doc($c,"UPDATE PhieuKiemKe SET trangThai='HOAN_TAT' WHERE maPKK=?",[$pkk]);
    }
    m15Doc($c,"UPDATE DotKiemKe SET trangThai='HOAN_TAT',ngayKT='2026-10-25' WHERE maDot='M2D_DOT'");
    foreach(['OK'=>'100.000','LOW'=>'200.000','RBA'=>'300.000','RBI'=>'10.000','FAULT'=>'1000.000'] as $kind=>$qty){
        m2dInsert($c,'DonHang',['maDH'=>'M2D_DH_'.$kind,'ngayDat'=>'2026-10-25','hanGiao'=>'2026-11-30','trangThai'=>'DEV_M2',
            'ghiChu'=>$tag,'maKH'=>'DEV_M2_KH01']);
        m2dInsert($c,'ChiTietDH',['maCTDH'=>'M2D_CD_'.$kind,'slDat'=>$qty,'donGia'=>null,'ghiChu'=>$tag,'maDH'=>'M2D_DH_'.$kind,'maMH'=>'SP01']);
    }
    // Fault injection bằng xung đột PK có chủ đích, không tạo trigger/đổi schema hay thêm backdoor vào PHP.
    m2dInsert($c,'KeHoachSX',['maKHSX'=>'M2D_FAULT','ngayLap'=>'2026-10-25','ngayBD'=>'2026-11-01','ngayHT'=>'2026-11-10',
        'trangThai'=>'CHO_BO_SUNG_NL','lyDoTC'=>null,'tgXL'=>'2026-10-25 12:00:00','ghiChu'=>'DEV fault injection only; không dùng để sản xuất.',
        'maDH'=>'M2D_DH_FAULT','maTKXL'=>$roles['GD']]);
    m2dInsert($c,'ChiTietKHSX',['maCTKHSX'=>m2dMa('CT','M2D_RBI|SP01|XG01|0'),'slSX'=>'1.000',
        'ghiChu'=>'DEV: giữ PK để ép lỗi sau INSERT header import.','maKHSX'=>'M2D_FAULT','maMH'=>'SP01','maX'=>'XG01']);
    m2dInsert($c,'DonBoSungNL',['maDBS'=>'M2D_DBS_FAULT','ngayTao'=>'2026-10-25','trangThai'=>'CHO_NHAP_NL',
        'ghiChu'=>'DEV fault injection only; không đặt nguyên liệu.','maKHSX'=>'M2D_FAULT']);
    m2dInsert($c,'ChiTietBoSungNL',['maCTBS'=>m2dMa('BS',m2dMa('DB','M2D_RBA').'|NL013'),
        'slCan'=>'1.000','slTon'=>'0.000','slThieu'=>'1.000','ghiChu'=>'DEV: giữ PK ép lỗi chi tiết thứ hai; không phải nhu cầu thật.',
        'maDBS'=>'M2D_DBS_FAULT','maMHNL'=>'NL013']);
    mysqli_commit($c);$tx=false;
    echo "COMMIT DEV: 4 BOM giả định; 4 số dư có biên bản/điều chỉnh; 5 đơn; 2 điểm gây lỗi PK. Không đổi schema.\n";
}catch(Throwable $e){if($tx&&$c){mysqli_rollback($c);}fwrite(STDERR,'DỪNG: '.($e instanceof mysqli_sql_exception?'SQL lỗi, đã rollback.':$e->getMessage())."\n");exit(1);}
finally{if($c){if($locked){m15Doc($c,"SELECT RELEASE_LOCK('alphaone_m2_final_dev')");}mysqli_close($c);}}
