<?php
// Kiểm thử M2 độc lập; không seed định mức/đơn hàng và không sửa schema.
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
define('ALPHAONE',true);
include_once __DIR__.'/../Model/mKeHoachSX.php';
include_once __DIR__.'/../SQL/seeds/m15_cli.php';

function m2Assert($ok,$ten) {
    if (!$ok) { throw new RuntimeException('FAIL: '.$ten); }
    $GLOBALS['m2SoTest']++; echo 'PASS: '.$ten."\n";
}
function m2Loi($fn,$noiDung,$ten) {
    try { $fn(); } catch (clsLoiKHSX $e) {
        m2Assert(str_contains($e->getMessage().' '.implode(' ',$e->chiTiet),$noiDung),$ten); return;
    }
    throw new RuntimeException('FAIL: không từ chối '.$ten);
}
function m2Workbook($dir,$ten,$rows,$headers=null) {
    $b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('KHSX');
    $s->fromArray($headers??['maKHSX','maDH','ngayBD','ngayHT','maMH','maX','slSX','ghiChuKHSX','ghiChuChiTiet'],null,'A1');
    $s->fromArray($rows,null,'A2');
    $file=$dir.'/'.$ten.'.xlsx';(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($b))->save($file);$b->disconnectWorksheets();return $file;
}
function m2Http($curl,$url,$post=null) {
    curl_setopt_array($curl,[CURLOPT_URL=>$url,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>15]);
    if ($post===null) { curl_setopt($curl,CURLOPT_HTTPGET,true); }
    else { curl_setopt($curl,CURLOPT_POST,true);curl_setopt($curl,CURLOPT_POSTFIELDS,$post); }
    $raw=curl_exec($curl);if($raw===false){throw new RuntimeException('HTTP localhost không truy cập được.');}
    return ['status'=>curl_getinfo($curl,CURLINFO_RESPONSE_CODE),'body'=>substr($raw,curl_getinfo($curl,CURLINFO_HEADER_SIZE))];
}
function m2Token($body) {
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$body,$m)) { throw new RuntimeException('Thiếu CSRF.'); }
    return $m[1];
}

$m2SoTest=0;$conn=null;
try {
    $args=getopt('',['db','credentials:','output:']);
    $dir=isset($args['output'])?m15DuongDanRieng($args['output'],false):sys_get_temp_dir().'/alphaone-m2-'.bin2hex(random_bytes(6));
    if (!is_dir($dir) && !mkdir($dir,0700,true)) { throw new RuntimeException('Không tạo được thư mục test.'); }
    $model=new clsMKeHoachSX();
    $method=new ReflectionMethod($model,'docExcel');
    $read=fn($f,$name=null)=>$method->invoke($model,$f,$name??basename($f));
    $row=['M2_TEST_ONLY','DON_KHONG_CO','2026-11-01','2026-11-02','SP01','XG01','1.125','',''];
    // Workbook kiểm thử nằm ngoài webroot; không coi các dòng này là dữ liệu nghiệp vụ.
    $valid=m2Workbook($dir,'parser-valid',[$row]);$rows=$read($valid);
    m2Assert(count($rows)===1 && $rows[0]['slSX']==='1.125','parser .xlsx thật, đúng 7 cột bắt buộc');
    m2Loi(fn()=>$read($valid,'file.csv'),'định dạng','không nhận CSV đổi tên');
    $bad=m2Workbook($dir,'missing-columns',[$row],['maKHSX','maDH','ngayBD','ngayHT','maMH','maX']);
    m2Loi(fn()=>$read($bad),'Thiếu cột','thiếu cột slSX');
    $cases=[
        ['maKHSX trống',0,'','mã trống'],['mã injection',0,"A' OR 1=1",'sai cấu trúc'],
        ['mã quá dài',0,str_repeat('A',21),'sai cấu trúc'],['ngày đảo',3,'2026-10-30','trước ngày'],
        ['ngày không tồn tại',2,'2026-02-30','ngày không hợp lệ'],['serial không định dạng ngày',2,100,'ngày không hợp lệ'],
        ['số lượng 0',6,0,'slSX'],['số âm',6,-1,'slSX'],['số không hợp lệ',6,'abc','slSX'],
        ['4 chữ số thập phân',6,'1.0001','slSX'],['vượt DECIMAL',6,'1000000000000000','slSX'],
        ['công thức',6,'=1+1','công thức'],['ghi chú quá dài',7,str_repeat('x',501),'500 ký tự']
    ];
    foreach($cases as $i=>$case){[$ten,$cot,$value,$loi]=$case;$r=$row;$r[$cot]=$value;
        $file=m2Workbook($dir,'bad-'.$i,[$row,$r]);m2Loi(fn()=>$read($file),$loi,$ten.'; từ chối cả file');}
    $r=$row;$r[2]='01/11/2026';$r[3]='02/11/2026';$file=m2Workbook($dir,'vn-date',[$r]);
    m2Assert($read($file)[0]['ngayBD']==='2026-11-01','ngày dd/mm/yyyy');
    $file=m2Workbook($dir,'excel-date',[$row]);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $book->getActiveSheet()->setCellValue('C2',\PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new DateTime('2026-11-01')));
    $book->getActiveSheet()->getStyle('C2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);$book->disconnectWorksheets();
    m2Assert($read($file)[0]['ngayBD']==='2026-11-01','ngày Excel có định dạng hợp lệ');
    $so=new ReflectionMethod($model,'soLuong');
    m2Assert($so->invoke($model,'999999999999999.999')==='999999999999999.999','DECIMAL(18,3) không mất chữ số');
    m2Loi(fn()=>$model->tuChoi('KH','   ','TK'),'bắt buộc','từ chối cần lý do');
    m2Loi(fn()=>$model->tuChoi('KH',str_repeat('x',501),'TK'),'500','giới hạn lý do');
    if(isset($args['db'])) {
        $conn=(new clsKetnoi())->moketnoi();
        $snapshot=fn()=>m15Doc($conn,'SELECT (SELECT COUNT(*) FROM KeHoachSX) kh,(SELECT COUNT(*) FROM ChiTietKHSX) ct,
            (SELECT COUNT(*) FROM DonBoSungNL) dbs,(SELECT COUNT(*) FROM ChiTietBoSungNL) ctbs,(SELECT COUNT(*) FROM TonKho) ton');
        $before=$snapshot();
        // Chỉ chạy nhánh nguồn thiếu trên DB chưa có nghiệp vụ; không tự đặt định mức giả.
        if((int)m15Doc($conn,'SELECT COUNT(*) n FROM DonHang')[0]['n']===0){
            m2Loi(fn()=>$model->nhapExcel($valid,basename($valid),'DEV_TK_GD'),'đơn hàng không tồn tại','đơn không tồn tại -> không INSERT');
            $v=new ReflectionMethod($model,'kiemTraDuLieuNhap');$ds=$read($valid);$ds[]=$ds[0];
            m2Loi(fn()=>$v->invoke($model,$conn,$ds,false),'bị lặp','trùng dòng sản phẩm/xưởng');
            $ds[1]['maKHSX']=strtolower($ds[1]['maKHSX']);
            m2Loi(fn()=>$v->invoke($model,$conn,$ds,false),'bị lặp','mã khác hoa/thường không lách trùng');
        }
        if(!$model->daCoNguoiXuLy()){
            m2Loi(fn()=>$model->duyet('M2_TEST_ONLY','DEV_TK_GD'),'người xử lý','thiếu patch -> rollback duyệt');
            m2Loi(fn()=>$model->tuChoi('M2_TEST_ONLY','Kiểm thử chặn schema','DEV_TK_GD'),'người xử lý','thiếu patch -> rollback từ chối');
        }
        m2Assert($snapshot()===$before,'các kiểm thử ngoại lệ giữ nguyên 5 bảng ghi nghiệp vụ');
        m2Assert(is_array($model->layDanhSach()),'danh sách đọc được trước patch');
    }
    if(isset($args['credentials'])) {
        $passwords=m15DocMatKhau($args['credentials']);$base='http://localhost/AlphaOneWMS/index.php';
        foreach(['GD'=>'giamdoc','ADMIN'=>'admin','QC'=>'qc'] as $role=>$name){
            $curl=curl_init();try{
                $login=m2Http($curl,$base.'?page=login');$token=m2Token($login['body']);
                $res=m2Http($curl,$base.'?page=login',http_build_query(['csrf'=>$token,'tenDN'=>$name,'matKhau'=>$passwords[$role]]));
                m2Assert($res['status']===303,'đăng nhập cho kiểm thử M2 '.$role);
                $page=m2Http($curl,$base.'?page=duyet_ke_hoach');
                if($role==='QC'){m2Assert($page['status']===403,'QC bị chặn trang M2');continue;}
                m2Assert($page['status']===200 && str_contains($page['body'],'Nhập KHSX từ Excel'),'trang M2 '.$role);
                $token=m2Token($page['body']);
                m2Assert(m2Http($curl,$base.'?page=duyet_ke_hoach&action=approve')['status']===405,'GET không duyệt '.$role);
                m2Assert(m2Http($curl,$base.'?page=duyet_ke_hoach&action=reject','maKHSX=X')['status']===403,'POST thiếu CSRF '.$role);
                $res=m2Http($curl,$base.'?page=duyet_ke_hoach&action=template');
                $coExcel=$res['status']===200 && str_starts_with($res['body'],'PK');
                if($coExcel){
                    m2Assert(true,'tải mẫu .xlsx thật qua Apache '.$role);
                } else {echo 'BLOCKED: Apache chưa nạp zip hoặc không tải được template '.$role."\n";}
                $res=m2Http($curl,$base.'?page=duyet_ke_hoach&action=import',[
                    'csrf'=>$token,'file_excel'=>new CURLFile($bad,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','missing.xlsx')]);
                if ($coExcel) {
                    m2Assert($res['status']===422 && str_contains($res['body'],'Thiếu cột'),'upload sai cột bị từ chối '.$role);
                } else {
                    m2Assert($res['status']===422 && str_contains($res['body'],'extension zip'),'website báo thiếu zip đúng nguyên nhân '.$role);
                    echo 'BLOCKED: chưa kiểm upload thiếu cột qua Apache; CLI parser đã được kiểm.'.$role."\n";
                }
            } finally {curl_close($curl);}
        }
    }
    echo "ĐẠT $m2SoTest kiểm tra đã chạy. Nhánh duyệt đủ/thiếu và rollback sau INSERT cần dữ liệu nguồn thật và patch được duyệt.\n";
} catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
finally {if($conn){mysqli_close($conn);}}
