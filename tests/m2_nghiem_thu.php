<?php
// Nghiệm thu M2 trên HTTP XAMPP. Chỉ ghi quyết định vào hai KHSX fixture được chỉ định.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/../SQL/seeds/m15_cli.php';
include_once __DIR__.'/../vendor/autoload.php';

function m2NtCheck($ok,$name) {
    if(!$ok){throw new RuntimeException('FAIL: '.$name);}
    $GLOBALS['ntCount']++;echo 'PASS: '.$name."\n";
}
function m2NtHttp($h,$query,$post=null) {
    curl_setopt_array($h,[CURLOPT_URL=>'http://localhost/AlphaOneWMS/index.php?'.$query,
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
    if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}
    else{curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,is_array($post)?$post:http_build_query($post));}
    $raw=curl_exec($h);if($raw===false){throw new RuntimeException('Không truy cập được website XAMPP.');}
    $n=curl_getinfo($h,CURLINFO_HEADER_SIZE);
    return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'body'=>substr($raw,$n),'header'=>substr($raw,0,$n)];
}
function m2NtToken($html) {
    if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$m)){throw new RuntimeException('Không tìm thấy CSRF.');}
    return $m[1];
}
function m2NtExcel($dir,$name,$rows,$headers=null) {
    $b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('KHSX');
    $s->fromArray($headers??['maKHSX','maDH','ngayBD','ngayHT','maMH','maX','slSX','ghiChuKHSX','ghiChuChiTiet'],null,'A1');
    $s->fromArray($rows,null,'A2');
    $path=$dir.'/'.$name.'.xlsx';(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($b))->save($path);
    $b->disconnectWorksheets();return $path;
}
function m2NtHash($conn,$table) {
    $rows=m15Doc($conn,'SELECT * FROM `'.$table.'`');
    $data=array_map(fn($row)=>json_encode($row,JSON_UNESCAPED_UNICODE),$rows);sort($data);
    return hash('sha256',implode("\n",$data));
}

$conn=null;$ntCount=0;
try {
    $args=getopt('',['credentials:','output:','write-dev','backup:']);
    $passwords=m15DocMatKhau($args['credentials']??'');
    $dir=m15DuongDanRieng($args['output']??'',false);
    if(!is_dir($dir) && !mkdir($dir,0700,true)){throw new RuntimeException('Không tạo được thư mục bằng chứng.');}
    if(isset($args['write-dev'])) {
        $backup=m15DuongDanRieng($args['backup']??'');
        if(filesize($backup)<1024 || filemtime($backup)<time()-7200){throw new RuntimeException('Cần backup mới trước test có ghi.');}
    }
    $conn=(new clsKetnoi())->moketnoi();
    if(m15Doc($conn,'SELECT DATABASE() d')[0]['d']!=='alphaone'){throw new RuntimeException('Sai DB đích.');}
    $stable=[];foreach(['TonKho','DinhMucNL','DonBoSungNL','ChiTietBoSungNL'] as $t){$stable[$t]=m2NtHash($conn,$t);}
    $results=['pass'=>[],'blocked'=>[]];
    foreach(m15TaiKhoan() as $role=>$tk) {
        $h=curl_init();
        try {
            $res=m2NtHttp($h,'page=login');$token=m2NtToken($res['body']);
            $res=m2NtHttp($h,'page=login',['csrf'=>$token,'tenDN'=>$tk['tenDN'],'matKhau'=>$passwords[$role]]);
            m2NtCheck($res['status']===303,'đăng nhập phục vụ M2 '.$role);
            $res=m2NtHttp($h,'page=duyet_ke_hoach');
            if(!in_array($role,['GD','ADMIN'],true)) {
                m2NtCheck($res['status']===403,'không có quyền M2: '.$role);
                $res=m2NtHttp($h,'page=duyet_ke_hoach&action=reject',['csrf'=>$token,'maKHSX'=>'DEV_M2_TC_USER','lyDoTC'=>'Không được ghi']);
                m2NtCheck($res['status']===403,'POST trái quyền bị chặn trước ghi: '.$role);
                if(in_array($role,['NVDPK','QUAN_DOC'],true)) {
                    $inbox=m2NtHttp($h,'page=xem_ke_hoach');
                    m2NtCheck($inbox['status']===200 && str_contains($inbox['body'],'DEV_M2_TC_GD'),
                        'thông báo kết quả đã commit hiển thị cho '.$role);
                }
                continue;
            }
            m2NtCheck($res['status']===200 && str_contains($res['body'],'DEV_M2_NODM'),'danh sách và fixture '.$role);
            $token=m2NtToken($res['body']);
            $detail=m2NtHttp($h,'page=duyet_ke_hoach&maKHSX=DEV_M2_NODM');
            m2NtCheck($detail['status']===200 && str_contains($detail['body'],'SP01') && str_contains($detail['body'],'XG01'),'chi tiết sản phẩm/xưởng '.$role);
            m2NtCheck(m2NtHttp($h,'page=duyet_ke_hoach&action=approve')['status']===405,'GET không được duyệt '.$role);
            m2NtCheck(m2NtHttp($h,'page=duyet_ke_hoach&action=reject',['maKHSX'=>'DEV_M2_TC_USER'])['status']===403,'POST thiếu CSRF '.$role);
            $template=m2NtHttp($h,'page=duyet_ke_hoach&action=template');
            $coExcel=$template['status']===200 && str_starts_with($template['body'],'PK');
            if($coExcel) {
                $templateFile=$dir.'/mau_nhap_khsx_'.$role.'.xlsx';file_put_contents($templateFile,$template['body']);
                $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($templateFile);
                m2NtCheck($book->getSheetByName('KHSX')!==null && $book->getSheetByName('KHSX')->getCell('A1')->getValue()==='maKHSX',
                    'tải mẫu .xlsx thật qua XAMPP '.$role);$book->disconnectWorksheets();
                $row=['DEV_M2_EXCEL01','DEV_M2_DH_XLSX','2026-11-01','2026-11-10','SP01','XG01',10,'DEV M2 import test',''];
                $valid=m2NtExcel($dir,'cau-truc-hop-le-'.$role,[$row]);
                $postFile=fn($file,$name)=>m2NtHttp($h,'page=duyet_ke_hoach&action=import',[
                    'csrf'=>$token,'file_excel'=>new CURLFile($file,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',$name)]);
                $res=$postFile($valid,'khong-phai-excel.csv');
                m2NtCheck($res['status']===422 && str_contains($res['body'],'định dạng'),'sai định dạng '.$role);
                $file=m2NtExcel($dir,'thieu-cot-'.$role,[$row],['maKHSX','maDH','ngayBD','ngayHT','maMH','maX']);
                $res=$postFile($file,'thieu-cot.xlsx');
                m2NtCheck($res['status']===422 && str_contains($res['body'],'Thiếu cột'),'Excel thiếu cột '.$role);
                foreach(['so-luong'=>[6,-1,'slSX'],'ngay'=>[3,'2026-10-30','trước ngày'],
                    'don-hang'=>[1,'KHONG_TON_TAI','đơn hàng không tồn tại'],
                    'san-pham'=>[4,'SP_KHONG_CO','sản phẩm không tồn tại'],
                    'xuong'=>[5,'XG02','xưởng không tồn tại']] as $name=>$change) {
                    $bad=$row;$bad[$change[0]]=$change[1];$bad[0]='DEV_M2_BAD01';
                    $file=m2NtExcel($dir,$name.'-'.$role,[$row,$bad]);
                    $res=$postFile($file,$name.'.xlsx');
                    m2NtCheck($res['status']===422 && str_contains($res['body'],$change[2]),'lỗi '.$name.' từ chối cả file '.$role);
                }
                $dupe=$row;$dupe[0]='DEV_M2_NODM';$dupe[1]='DEV_M2_DH_NODM';
                $res=$postFile(m2NtExcel($dir,'trung-ma-'.$role,[$dupe]),'trung-ma.xlsx');
                m2NtCheck($res['status']===422 && str_contains($res['body'],'Mã kế hoạch sản xuất đã tồn tại')
                    && str_contains($res['body'],'Mở kế hoạch đã có'),'mã KHSX trùng và link bản cũ '.$role);
                if((int)m15Doc($conn,"SELECT COUNT(*) n FROM DinhMucNL WHERE maMHSP='SP01'")[0]['n']===0) {
                    $res=$postFile($valid,'hop-le-cau-truc.xlsx');
                    m2NtCheck($res['status']===422 && str_contains($res['body'],'định mức'),'file đúng cấu trúc bị chặn đúng do chưa có định mức '.$role);
                    $results['blocked'][]='Import lưu thành công: thiếu định mức SP01 ('.$role.').';
                }
                m2NtCheck(!m15Doc($conn,"SELECT maKHSX FROM KeHoachSX WHERE maKHSX IN ('DEV_M2_EXCEL01','DEV_M2_BAD01')"),
                    'không lưu một phần KHSX trong các file lỗi '.$role);
            } else {
                echo 'BLOCKED: XAMPP chưa tải được mẫu .xlsx '.$role."\n";
                $results['blocked'][]='Apache chưa nạp zip/gd hoặc template lỗi ('.$role.').';
            }
            if(isset($args['write-dev'])) {
                $ma=$role==='GD'?'DEV_M2_TC_GD':'DEV_M2_TC_ADMIN';
                $before=m15Doc($conn,'SELECT * FROM KeHoachSX WHERE maKHSX=?',[$ma]);
                if(!$before || !str_starts_with($before[0]['ghiChu']??'','DEV M2:')){throw new RuntimeException('Sai fixture, không gửi POST ghi.');}
                if($before[0]['trangThai']==='CHO_DUYET') {
                    $res=m2NtHttp($h,'page=duyet_ke_hoach&action=reject',['csrf'=>$token,'maKHSX'=>$ma,'lyDoTC'=>'  ']);
                    m2NtCheck($res['status']===422 && str_contains($res['body'],'bắt buộc'),'từ chối thiếu lý do không ghi '.$role);
                    $reason='DEV M2: kiểm thử từ chối có lý do và lưu người xử lý '.$role.'.';
                    $res=m2NtHttp($h,'page=duyet_ke_hoach&action=reject',['csrf'=>$token,'maKHSX'=>$ma,'lyDoTC'=>$reason]);
                    m2NtCheck($res['status']===303,'POST từ chối COMMIT '.$role);
                }
                $after=m15Doc($conn,'SELECT * FROM KeHoachSX WHERE maKHSX=?',[$ma])[0];
                m2NtCheck($after['trangThai']==='TU_CHOI' && $after['maTKXL']===$tk['maTK'] && !empty($after['tgXL'])
                    && !empty($after['lyDoTC']),'MySQL lưu trạng thái/lý do/người/thời gian '.$role);
                $res=m2NtHttp($h,'page=duyet_ke_hoach&action=reject',['csrf'=>$token,'maKHSX'=>$ma,'lyDoTC'=>'Không được ghi đè']);
                m2NtCheck($res['status']===422 && str_contains($res['body'],'trạng thái đã thay đổi'),'chống từ chối lại '.$role);
                $res=m2NtHttp($h,'page=duyet_ke_hoach&action=approve',['csrf'=>$token,'maKHSX'=>$ma]);
                m2NtCheck($res['status']===422 && str_contains($res['body'],'trạng thái đã thay đổi'),'không duyệt kế hoạch đã xử lý '.$role);
                m2NtCheck(m15Doc($conn,'SELECT * FROM KeHoachSX WHERE maKHSX=?',[$ma])[0]===$after,'kết quả xử lý không bị ghi đè '.$role);
                $beforeNoDm=m15Doc($conn,"SELECT * FROM KeHoachSX WHERE maKHSX='DEV_M2_NODM'")[0];
                $res=m2NtHttp($h,'page=duyet_ke_hoach&action=approve',['csrf'=>$token,'maKHSX'=>'DEV_M2_NODM']);
                m2NtCheck($res['status']===422 && str_contains($res['body'],'định mức'),'duyệt thiếu định mức bị chặn '.$role);
                m2NtCheck(m15Doc($conn,"SELECT * FROM KeHoachSX WHERE maKHSX='DEV_M2_NODM'")[0]===$beforeNoDm,
                    'rollback giữ nguyên kế hoạch khi validation trong transaction thất bại '.$role);
            }
            $results['pass'][]=$role.': quyền, danh sách/chi tiết, CSRF và quyết định fixture đã kiểm.';
        } finally {curl_close($h);}
    }
    foreach($stable as $t=>$hash){m2NtCheck(m2NtHash($conn,$t)===$hash,$t.' không đổi trong toàn bộ test');}
    $results['checks']=$ntCount;
    $results['blocked'][]='Duyệt đủ/thiếu và rollback sau INSERT bổ sung: chưa có định mức xác nhận và tồn/chứng từ hợp lệ.';
    file_put_contents($dir.'/ket-qua.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    echo "ĐẠT $ntCount kiểm tra thực thi. M2 vẫn BLOCKED nếu còn dữ liệu/ca thành công chưa được xác minh.\n";
} catch(Throwable $e) {
    fwrite(STDERR,($e instanceof mysqli_sql_exception?'Lỗi truy vấn kiểm thử; không công bố SQL.':$e->getMessage())."\n");exit(1);
} finally {if($conn){mysqli_close($conn);}}
