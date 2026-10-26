<?php
// Chỉ kiểm sáu nhánh M2 còn thiếu qua website bản sao. Không chạy lại 62 bài cũ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/../SQL/seeds/m15_cli.php';
include_once __DIR__.'/../vendor/autoload.php';
function m2fCheck($ok,$name){if(!$ok){throw new RuntimeException('FAIL: '.$name);}echo 'PASS: '.$name."\n";$GLOBALS['m2fResults'][]=$name;}
function m2fCode($p,$s){return $p.strtoupper(substr(hash('sha256',$s),0,20-strlen($p)));}
function m2fHttp($h,$query,$post=null){
    curl_setopt_array($h,[CURLOPT_URL=>'http://127.0.0.1:8096/index.php?'.$query,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>20]);
    if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}else{curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,$post);}
    $raw=curl_exec($h);if($raw===false){throw new RuntimeException('Không kết nối được website DEV.');}
    return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'body'=>substr($raw,curl_getinfo($h,CURLINFO_HEADER_SIZE))];
}
function m2fLogin($role,$password){
    $h=curl_init();$res=m2fHttp($h,'page=login');
    if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$res['body'],$m)){throw new RuntimeException('Không có token login DEV.');}
    $res=m2fHttp($h,'page=login',['csrf'=>$m[1],'tenDN'=>$role==='GD'?'giamdoc':'admin','matKhau'=>$password]);
    if($res['status']!==303){throw new RuntimeException('Không đăng nhập được tài khoản DEV.');}
    $res=m2fHttp($h,'page=duyet_ke_hoach');
    if($res['status']!==200 || !preg_match('/name="csrf" value="([a-f0-9]{64})"/',$res['body'],$m)){
        throw new RuntimeException('Không mở được M2 trên DEV.');
    }
    return [$h,$m[1]];
}
function m2fXlsx($file,$rows){
    $b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('KHSX');
    $s->fromArray(['maKHSX','maDH','ngayBD','ngayHT','maMH','maX','slSX','ghiChuKHSX','ghiChuChiTiet'],null,'A1');
    $s->fromArray($rows,null,'A2');(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($b))->save($file);$b->disconnectWorksheets();
}
function m2fHash($c,$table){$r=m15Doc($c,'SELECT * FROM `'.$table.'`');$h=array_map(fn($x)=>hash('sha256',json_encode($x)),$r);sort($h);return hash('sha256',json_encode($h));}

$c=null;$gd=null;$admin=null;$m2fResults=[];
try{
    $a=getopt('',['credentials:','output:']);$pw=m15DocMatKhau($a['credentials']??'');
    $out=m15DuongDanRieng($a['output']??'',false);if(!is_dir($out)&&!mkdir($out,0700,true)){throw new RuntimeException('Không tạo được bằng chứng.');}
    $cfg=include __DIR__.'/../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_dev_m2final_20261025',$cfg['db_port']);mysqli_set_charset($c,'utf8mb4');
    if(m15Doc($c,'SELECT DATABASE() d')[0]['d']!=='alphaone_dev_m2final_20261025'){throw new RuntimeException('Sai DB.');}
    foreach(['M2D_OK','M2D_LOW','M2D_RBA','M2D_RBI'] as $id){
        if(m15Doc($c,'SELECT maKHSX FROM KeHoachSX WHERE maKHSX=?',[$id])){throw new RuntimeException('Ca test đã tồn tại: '.$id.'; không ghi đè.');}
    }
    $schemaBefore=[];foreach(m15Doc($c,"SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'") as $t){
        $schemaBefore[$t['TABLE_NAME']]=hash('sha256',m15Doc($c,'SHOW CREATE TABLE `'.$t['TABLE_NAME'].'`')[0]['Create Table']);
    }
    if(count($schemaBefore)!==41){throw new RuntimeException('Không đủ 41 bảng.');}
    $tonBefore=m2fHash($c,'TonKho');
    // Kiểm chứng số dư có đầy đủ biên bản, chênh lệch tự sinh, giải trình và người duyệt.
    $ledger=m15Doc($c,"SELECT t.maTon,t.slTon,ct.slHT,ct.slTT,ct.slLech,p.maTKDuyet,p.trangThai,k.trangThai AS trangThaiKK
        FROM TonKho t JOIN ChiTietKiemKe ct ON ct.maLo=t.maLo AND ct.maVTK=t.maVTK
        JOIN PhieuDieuChinhTon p ON p.maPKK=ct.maPKK JOIN PhieuKiemKe k ON k.maPKK=ct.maPKK WHERE t.maTon LIKE 'M2D_T_%'");
    $hopLe=count($ledger)===4;
    foreach($ledger as $r){$hopLe=$hopLe && $r['slHT']==='0.000' && $r['slTon']===$r['slTT']
        && $r['slLech']===$r['slTT'] && $r['trangThai']==='DA_PHE_DUYET' && $r['trangThaiKK']==='HOAN_TAT' && $r['maTKDuyet']==='DEV_TK_GD';}
    m2fCheck($hopLe,'Số dư DEV có chuỗi kiểm kê/giải trình/điều chỉnh được mô phỏng duyệt; không bơm tồn trần');
    [$gd,$token]=m2fLogin('GD',$pw['GD']);[$admin,$tokenAdmin]=m2fLogin('ADMIN',$pw['ADMIN']);
    $rows=[];
    foreach(['OK'=>100,'LOW'=>200,'RBA'=>300] as $kind=>$qty){
        $rows[]=['M2D_'.$kind,'M2D_DH_'.$kind,'2026-11-01','2026-11-10','SP01','XG01',$qty,'GIẢ ĐỊNH TEST DEV M2, không sản xuất thực',''];
    }
    $file=$out.'/m2-import-hop-le.xlsx';m2fXlsx($file,$rows);
    $res=m2fHttp($gd,'page=duyet_ke_hoach&action=import',['csrf'=>$token,
        'file_excel'=>new CURLFile($file,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','m2-hop-le.xlsx')]);
    file_put_contents($out.'/import-response.html',$res['body']);
    $headers=m15Doc($c,"SELECT maKHSX,trangThai FROM KeHoachSX WHERE maKHSX IN ('M2D_OK','M2D_LOW','M2D_RBA') ORDER BY maKHSX");
    $ct=m15Doc($c,"SELECT maCTKHSX FROM ChiTietKHSX WHERE maKHSX IN ('M2D_OK','M2D_LOW','M2D_RBA')");
    m2fCheck($res['status']===303 && count($headers)===3 && count($ct)===3
        && count(array_filter($headers,fn($r)=>$r['trangThai']==='CHO_DUYET'))===3,'Import Excel hợp lệ COMMIT 3 KHSX + 3 chi tiết');

    $res=m2fHttp($gd,'page=duyet_ke_hoach&action=approve',['csrf'=>$token,'maKHSX'=>'M2D_OK']);
    file_put_contents($out.'/approve-ok-response.html',$res['body']);
    $ok=m15Doc($c,"SELECT trangThai,maTKXL,tgXL FROM KeHoachSX WHERE maKHSX='M2D_OK'")[0];
    m2fCheck($res['status']===303 && $ok['trangThai']==='SAN_SANG_SX' && $ok['maTKXL']==='DEV_TK_GD'
        && !empty($ok['tgXL']) && !m15Doc($c,"SELECT maDBS FROM DonBoSungNL WHERE maKHSX='M2D_OK'"),
        'Duyệt đủ 100 bút -> SAN_SANG_SX, ghi người/thời gian, không tạo đơn bổ sung');

    $res=m2fHttp($admin,'page=duyet_ke_hoach&action=approve',['csrf'=>$tokenAdmin,'maKHSX'=>'M2D_LOW']);
    file_put_contents($out.'/approve-low-response.html',$res['body']);
    $low=m15Doc($c,"SELECT trangThai,maTKXL,tgXL FROM KeHoachSX WHERE maKHSX='M2D_LOW'")[0];
    $dbs=m15Doc($c,"SELECT maDBS,trangThai FROM DonBoSungNL WHERE maKHSX='M2D_LOW'");
    m2fCheck($res['status']===303 && $low['trangThai']==='CHO_BO_SUNG_NL' && $low['maTKXL']==='DEV_TK_ADMIN'
        && !empty($low['tgXL']) && count($dbs)===1 && $dbs[0]['trangThai']==='CHO_NHAP_NL',
        'Duyệt thiếu 200 bút -> CHO_BO_SUNG_NL và 1 DonBoSungNL');
    $details=m15Doc($c,'SELECT maMHNL,slCan,slTon,slThieu FROM ChiTietBoSungNL WHERE maDBS=? ORDER BY maMHNL',[$dbs[0]['maDBS']]);
    $expected=array_map(fn($id)=>['maMHNL'=>$id,'slCan'=>'200.000','slTon'=>'120.000','slThieu'=>'80.000'],['NL001','NL013','NL016']);
    m2fCheck($details===$expected,'ChiTietBoSungNL đúng 3 nguyên liệu; mỗi dòng cần 200, tồn 120, thiếu 80');

    $faultId=m2fCode('CT','M2D_RBI|SP01|XG01|0');$faultBefore=m15Doc($c,'SELECT * FROM ChiTietKHSX WHERE maCTKHSX=?',[$faultId]);
    $khBefore=m2fHash($c,'KeHoachSX');$ctBefore=m2fHash($c,'ChiTietKHSX');
    $rbfile=$out.'/m2-loi-sau-insert-header.xlsx';
    m2fXlsx($rbfile,[['M2D_RBI','M2D_DH_RBI','2026-11-01','2026-11-10','SP01','XG01',10,'GIẢ ĐỊNH TEST rollback sau INSERT header','']]);
    $res=m2fHttp($gd,'page=duyet_ke_hoach&action=import',['csrf'=>$token,
        'file_excel'=>new CURLFile($rbfile,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','rollback.xlsx')]);
    file_put_contents($out.'/rollback-import-response.html',$res['body']);
    m2fCheck($res['status']===503 && str_contains($res['body'],'hoàn tác') && $khBefore===m2fHash($c,'KeHoachSX')
        && $ctBefore===m2fHash($c,'ChiTietKHSX') && $faultBefore===m15Doc($c,'SELECT * FROM ChiTietKHSX WHERE maCTKHSX=?',[$faultId])
        && !m15Doc($c,"SELECT maKHSX FROM KeHoachSX WHERE maKHSX='M2D_RBI'"),
        'Rollback import: INSERT header thành công, INSERT chi tiết lỗi PK -> không còn header/chi tiết mới');

    $dbsBefore=m2fHash($c,'DonBoSungNL');$bsBefore=m2fHash($c,'ChiTietBoSungNL');
    $rbaBefore=m15Doc($c,"SELECT * FROM KeHoachSX WHERE maKHSX='M2D_RBA'");
    $res=m2fHttp($gd,'page=duyet_ke_hoach&action=approve',['csrf'=>$token,'maKHSX'=>'M2D_RBA']);
    file_put_contents($out.'/rollback-approve-response.html',$res['body']);
    $newDbs=m2fCode('DB','M2D_RBA');
    m2fCheck($res['status']===503 && str_contains($res['body'],'hoàn tác') && $dbsBefore===m2fHash($c,'DonBoSungNL')
        && $bsBefore===m2fHash($c,'ChiTietBoSungNL') && $rbaBefore===m15Doc($c,"SELECT * FROM KeHoachSX WHERE maKHSX='M2D_RBA'")
        && !m15Doc($c,'SELECT maDBS FROM DonBoSungNL WHERE maDBS=?',[$newDbs])
        && !m15Doc($c,'SELECT maCTBS FROM ChiTietBoSungNL WHERE maCTBS=?',[m2fCode('BS',$newDbs.'|NL001')]),
        'Rollback duyệt: đã INSERT đơn + chi tiết thứ nhất, lỗi PK chi tiết thứ hai -> hoàn tác tất cả, KHSX còn CHO_DUYET');
    m2fCheck($tonBefore===m2fHash($c,'TonKho'),'Hash toàn bộ TonKho giữ nguyên khi import/duyệt đủ/thiếu và hai lần rollback');
    $same=true;foreach($schemaBefore as $table=>$hash){$same=$same && $hash===hash('sha256',m15Doc($c,'SHOW CREATE TABLE `'.$table.'`')[0]['Create Table']);}
    m2fCheck($same,'Cấu trúc đủ 41 bảng DEV giữ nguyên, không trigger/migration phục vụ test');
    file_put_contents($out.'/ket-qua-moi.json',json_encode(['db'=>'alphaone_dev_m2final_20261025',
        'url'=>'http://127.0.0.1:8096','checks'=>$m2fResults,'ton_hash'=>$tonBefore,'schema'=>$schemaBefore],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    echo "PASS KỸ THUẬT M2 DEV: các nhánh còn thiếu đều đã thực thi; không chạy lại 62 bài cũ.\n";
}catch(Throwable $e){fwrite(STDERR,($e instanceof mysqli_sql_exception?'Lỗi SQL kiểm thử; xem trạng thái DEV, không công bố tham số.':$e->getMessage())."\n");exit(1);}
finally{if($gd){curl_close($gd);}if($admin){curl_close($admin);}if($c){mysqli_close($c);}}
