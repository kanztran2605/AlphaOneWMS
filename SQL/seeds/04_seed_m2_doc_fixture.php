<?php
// Fixture M2 đã được yêu cầu: danh mục nguồn + đơn hàng DEV + kế hoạch chờ kiểm thử.
// Không tạo DinhMucNL, TonKho, vị trí, lô hoặc chứng từ nhập/xuất khi chưa có nguồn hợp lệ.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
include_once __DIR__.'/m15_cli.php';

function m2FixtureGhi($conn,$table,$keys,$rows,$apply,$boQua=[]) {
    $them=0;$giu=0;
    foreach($rows as $row) {
        $where=implode(' AND ',array_map(fn($k)=>'`'.$k.'`=?',$keys));
        $params=array_map(fn($k)=>$row[$k],$keys);
        $ds=m15Doc($conn,'SELECT * FROM `'.$table.'` WHERE '.$where,$params);
        if($ds) {
            foreach($row as $k=>$v) {
                if(!in_array($k,$boQua,true) && $ds[0][$k]!==$v) {
                    throw new RuntimeException('Xung đột fixture '.$table.'/'.implode('|',$params).'/'.$k.'; không ghi đè.');
                }
            }
            $giu++;continue;
        }
        if($apply) {
            $cols=array_keys($row);
            $sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';
            m15Doc($conn,$sql,array_values($row));
        }
        $them++;
    }
    echo ($apply?'SEED ':'KẾ HOẠCH ').$table.': thêm '.$them.', giữ '.$giu."\n";
    return $them;
}

$conn=null;$tx=false;$locked=false;
try {
    $args=getopt('',['apply','backup:']);
    foreach(array_slice($argv,1) as $arg) {
        if($arg!=='--apply' && !str_starts_with($arg,'--backup=')) {throw new RuntimeException('Chỉ nhận --apply và --backup=FILE.');}
    }
    $apply=isset($args['apply']);
    if($apply) {
        $backup=m15DuongDanRieng($args['backup']??'');
        if(filesize($backup)<1024 || filemtime($backup)<time()-7200
            || !str_contains(file_get_contents($backup,false,null,0,4096),'Database: alphaone')) {
            throw new RuntimeException('Cần backup alphaone mới, không rỗng, nằm ngoài htdocs/Git.');
        }
    }
    $data=json_decode(file_get_contents(__DIR__.'/data/03_m16_catalog.json'),true,64,JSON_THROW_ON_ERROR);
    $docs=glob(__DIR__.'/../../docs/reference/Kho - *.docx');
    if(count($docs)!==1 || hash_file('sha256',$docs[0])!==$data['source']['sha256']) {
        throw new RuntimeException('Tài liệu Kho - Xưởng đã thay đổi, cần đối chiếu lại.');
    }
    $sp=array_values(array_filter($data['products'],fn($x)=>$x['maSP']==='SP01'))[0];
    $raw=[];foreach($data['materialsByWarehouse'] as $items){$raw+=$items;}
    // Các đơn vị dưới đây lấy theo bút/vỏ/cái/bộ/chai-lọ mô tả trong tài liệu.
    // Chưa xác định lượng nguyên liệu trên một sản phẩm và quy đổi mực: không tạo BOM.
    $units=['NL001'=>'Vỏ','NL013'=>'Cái','NL016'=>'Bộ','NL021'=>'Chai/lọ','NL022'=>'Chai/lọ','NL023'=>'Chai/lọ','NL024'=>'Chai/lọ'];
    $tag='DEV M2; nguồn danh mục Kho - Xưởng.docx; chưa có định mức được xác nhận.';
    $matHang=[['maMH'=>'SP01','tenMH'=>'Bút thân tròn trơn nhựa – Đầu bi tiêu chuẩn – Dầu','dvt'=>'Bút',
        'moTa'=>$tag,'trangThai'=>'DANG_KINH_DOANH','slTonToiThieu'=>'0.000']];
    foreach($units as $id=>$unit) {$matHang[]=['maMH'=>$id,'tenMH'=>$raw[$id],'dvt'=>$unit,
        'moTa'=>$tag,'trangThai'=>'DANG_KINH_DOANH','slTonToiThieu'=>'0.000'];}
    $sanPham=[['maMH'=>'SP01','kieuVo'=>$sp['kieuVo'],'loaiDau'=>$sp['loaiDau'],'loaiMuc'=>$sp['loaiMuc'],
        'coChe'=>$sp['coChe'],'loaiRuot'=>$data['commonProductProperties']['loaiRuot'],'mau'=>$data['commonProductProperties']['mau']]];
    $khach=[['maKH'=>'DEV_M2_KH01','tenKH'=>'Khách hàng thử nghiệm DEV M2','diaChi'=>null,'sdt'=>null,'email'=>null,'trangThai'=>'HOAT_DONG']];
    $don=[];$ctDon=[];
    foreach(['TC'=>'30.000','NODM'=>'10.000','XLSX'=>'100.000'] as $kind=>$sl) {
        $id='DEV_M2_DH_'.$kind;
        // DonHang chưa có miền CHECK; DEV_M2 là nhãn thử nghiệm, không khẳng định trạng thái vận hành thực.
        $don[]=['maDH'=>$id,'ngayDat'=>'2026-10-25','hanGiao'=>'2026-11-30','trangThai'=>'DEV_M2',
            'ghiChu'=>'DEV M2: đơn thử nghiệm, không giao dịch thực.','maKH'=>'DEV_M2_KH01'];
        $ctDon[]=['maCTDH'=>'DEV_M2_CT_'.$kind,'slDat'=>$sl,'donGia'=>null,'ghiChu'=>'Số lượng thử DEV, chưa có định mức.',
            'maDH'=>$id,'maMH'=>'SP01'];
    }
    $keHoach=[];$ctKeHoach=[];
    foreach(['TC_GD','TC_ADMIN','TC_USER','NODM'] as $kind) {
        $id='DEV_M2_'.$kind;
        // Kế hoạch có sẵn nhưng thiếu định mức: kiểm thử từ chối và chặn duyệt theo UC, không được sản xuất.
        $keHoach[]=['maKHSX'=>$id,'ngayLap'=>'2026-10-25','ngayBD'=>'2026-11-01','ngayHT'=>'2026-11-10',
            'trangThai'=>'CHO_DUYET','lyDoTC'=>null,'tgXL'=>null,
            'ghiChu'=>'DEV M2: CHƯA CÓ ĐỊNH MỨC; chỉ kiểm thử từ chối/chặn duyệt, chưa đủ điều kiện sản xuất.',
            'maDH'=>'DEV_M2_DH_'.($kind==='NODM'?'NODM':'TC'),'maTKXL'=>null];
        $ctKeHoach[]=['maCTKHSX'=>'DEV_M2_C_'.$kind,'slSX'=>'10.000','ghiChu'=>'Fixture ngoại lệ M2, không phải kế hoạch vận hành.',
            'maKHSX'=>$id,'maMH'=>'SP01','maX'=>'XG01'];
    }
    $conn=(new clsKetnoi())->moketnoi();
    if(m15Doc($conn,'SELECT DATABASE() d')[0]['d']!=='alphaone'){throw new RuntimeException('Sai database đích.');}
    if(!m15Doc($conn,"SELECT COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='kehoachsx' AND COLUMN_NAME='maTKXL'")){throw new RuntimeException('Chưa có patch maTKXL.');}
    $flags=m15Doc($conn,'SELECT @@foreign_key_checks fk,@@check_constraint_checks ck')[0];
    if((int)$flags['fk']!==1 || (int)$flags['ck']!==1){throw new RuntimeException('FK/CHECK phải bật.');}
    if(!m15Doc($conn,"SELECT maX FROM Xuong WHERE maX='XG01' AND trangThai='HOAT_DONG'")) {throw new RuntimeException('XG01 chưa hoạt động.');}
    if($apply) {
        $locked=(int)m15Doc($conn,"SELECT GET_LOCK('alphaone_m2_fixture',5) ok")[0]['ok']===1;
        if(!$locked){throw new RuntimeException('Fixture khác đang chạy.');}
        mysqli_begin_transaction($conn);$tx=true;
    }
    $count=0;
    $count+=m2FixtureGhi($conn,'MatHang',['maMH'],$matHang,$apply);
    $count+=m2FixtureGhi($conn,'SanPham',['maMH'],$sanPham,$apply);
    $count+=m2FixtureGhi($conn,'NguyenLieu',['maMH'],array_map(fn($id)=>['maMH'=>$id],array_keys($units)),$apply);
    $count+=m2FixtureGhi($conn,'XuongSanPham',['maX','maMH'],[['maX'=>'XG01','maMH'=>'SP01']],$apply);
    $count+=m2FixtureGhi($conn,'KhachHang',['maKH'],$khach,$apply);
    $count+=m2FixtureGhi($conn,'DonHang',['maDH'],$don,$apply);
    $count+=m2FixtureGhi($conn,'ChiTietDH',['maCTDH'],$ctDon,$apply);
    $count+=m2FixtureGhi($conn,'KeHoachSX',['maKHSX'],$keHoach,$apply,['trangThai','lyDoTC','tgXL','maTKXL']);
    $count+=m2FixtureGhi($conn,'ChiTietKHSX',['maCTKHSX'],$ctKeHoach,$apply);
    if($apply){mysqli_commit($conn);$tx=false;}
    echo ($apply?'COMMIT':'DRY-RUN').': '.$count." dòng mới. Không tạo định mức, tồn kho hay chứng từ.\n";
} catch(Throwable $e) {
    if($tx && $conn){mysqli_rollback($conn);}
    fwrite(STDERR,'DỪNG: '.($e instanceof mysqli_sql_exception?'Lỗi SQL, đã rollback.':$e->getMessage())."\n");exit(1);
} finally {
    if($conn){if($locked){m15Doc($conn,"SELECT RELEASE_LOCK('alphaone_m2_fixture')");}mysqli_close($conn);}
}
