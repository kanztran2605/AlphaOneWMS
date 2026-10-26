<?php
// HTTP login/logout và GET; không gọi hành động ghi nghiệp vụ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include_once __DIR__.'/m8_kiem_tra_chi_doc.php';include_once __DIR__.'/../SQL/seeds/11_tai_khoan_danh_sach.php';
$a=getopt('',['private-dir:']);$dir=m15DuongDanRieng($a['private-dir']??'',false);$pw=json_decode(stream_get_contents(STDIN,65537),true,32,JSON_THROW_ON_ERROR)['password']??'';
$cfg=include __DIR__.'/../config.php';$c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone',$cfg['db_port']);$c->set_charset('utf8mb4');
$names=include __DIR__.'/../config/tai_khoan_hien_thi.php';$nav=(new clsCPhanQuyen())->layNavigation();$testedRoles=[];$passed=[];
function verify11($ok,$message){if(!$ok){throw new Exception('FAIL '.$message);}}
function html11($r){verify11(!preg_match('/(?:Fatal error|Warning|Notice):/',$r['body']),'PHP');$txt=html_entity_decode(strip_tags($r['body']),ENT_QUOTES|ENT_HTML5,'UTF-8');verify11(!preg_match('/\bM[1-9]\b|DEV_|DEV M|fixture|\bpatch\b|nghiệm thu/u',$txt),'Còn chú thích kỹ thuật trên giao diện');return $txt;}
try{
 $before=snapshot8('alphaone');$csv=fopen(__DIR__.'/../docs/TAI_KHOAN_BAN_CHINH.csv','w');fwrite($csv,"\xEF\xBB\xBF");fputcsv($csv,['Mã TK','Tên đăng nhập','Tên hiển thị','Vai trò','Kho','Xưởng']);
 foreach(taiKhoanChinh11() as $r){$tk=md('SELECT t.maTK,t.tenDN,t.maVT,t.trangThai,v.tenVT FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT WHERE t.maTK=?',[$r['maTK']]);verify11(count($tk)===1&&$tk[0]['tenDN']===$r['tenDN']&&$tk[0]['maVT']===$r['maVT']&&$tk[0]['trangThai']==='HOAT_DONG','Định danh');
  $h=curl_init();curl_setopt($h,CURLOPT_COOKIEFILE,'');try{
   $res=req8($h,'login');$res=req8($h,'login',['csrf'=>token8($res['body']),'tenDN'=>$r['tenDN'],'matKhau'=>$pw]);$landing=in_array($r['maVT'],['GD','ADMIN'],true)?'bao_cao_nxt':'trang_chu';
   verify11($res['status']===303&&str_contains($res['headers'],'page='.$landing),'Login/chuyển trang');$res=req8($h,$landing);verify11($res['status']===200,'Trang mặc định');html11($res);
   $res=req8($h,'trang_chu');$txt=html11($res);verify11($res['status']===200&&str_contains($txt,'Chào Mừng Đến Với Alpha One')&&str_contains($txt,'Xin chào '.$names[$r['maTK']]),'Tên hiển thị/chào mừng');$csrf=token8($res['body']);
   preg_match_all('/<a class="menu-link[^\"]*"\s+(?:aria-current="page"\s+)?href="index.php\?page=([a-z_]+)&amp;action=view"/',$res['body'],$matches);$expected=[];foreach($nav as $page=>$v){if(in_array($r['maVT'],$v['quyen'],true)){$expected[]=$page;}}$actual=$matches[1];sort($actual);sort($expected);verify11($actual===$expected,'Menu');
   if(!isset($testedRoles[$r['maVT']])){foreach($nav as $page=>$v){$res=req8($h,$page);$want=in_array($r['maVT'],$v['quyen'],true)?200:403;verify11($res['status']===$want,'Quyền '.$page);html11($res);}$testedRoles[$r['maVT']]=true;}
   foreach(['kho'=>['maKho','PhanCongKho','lap_phieu_nhap','TP02'],'xuong'=>['maX','PhanCongXuong','yeu_cau_nhap_thanh_pham','XG02']] as $type=>$v){if(!isset($r[$type])){continue;}$rows=md('SELECT `'.$v[0].'` FROM `'.$v[1].'` WHERE maTK=?',[$r['maTK']]);verify11(array_column($rows,$v[0])===[$r[$type]],'Phân công đúng một kho/xưởng');
    verify11(req8($h,$v[2].'&'.$v[0].'='.$r[$type])['status']===200,'Vào phạm vi mình');$wrong=$r[$type]===$v[3]?($type==='kho'?'TP01':'XG01'):$v[3];verify11(req8($h,$v[2].'&'.$v[0].'='.$wrong)['status']===403,'Chặn phạm vi khác');
   }
   if(in_array($r['maVT'],['GD','ADMIN'],true)){foreach(['KHSX0001','KHSX0002','KHSX0003','KHSX0004'] as $id){$res=req8($h,'duyet_ke_hoach&maKHSX='.$id);verify11($res['status']===200,'Mở mã KHSX mới');html11($res);}}
   verify11(req8($h,'logout',['csrf'=>$csrf])['status']===303&&req8($h,'trang_chu')['status']===302,'Logout');
   fputcsv($csv,[$r['maTK'],$r['tenDN'],$names[$r['maTK']],$tk[0]['tenVT'],$r['kho']??'',$r['xuong']??'']);$passed[]=$r['tenDN'];echo 'PASS '.$r['tenDN'].' login/logout, tên chào, menu, phạm vi.'.PHP_EOL;
  }finally{curl_close($h);}
 }
 fclose($csv);
 foreach(['quanlykho','quandoc'] as $old){verify11(!md('SELECT maTK FROM TaiKhoan WHERE tenDN=?',[$old]),'Tên cũ đã chuyển, không nhân đôi');}
 verify11(md('SELECT maKHSX,trangThai FROM KeHoachSX ORDER BY maKHSX')===[['maKHSX'=>'KHSX0001','trangThai'=>'CHO_DUYET'],['maKHSX'=>'KHSX0002','trangThai'=>'TU_CHOI'],['maKHSX'=>'KHSX0003','trangThai'=>'TU_CHOI'],['maKHSX'=>'KHSX0004','trangThai'=>'CHO_DUYET']],'Bảo toàn trạng thái kế hoạch');
 $history=md("SELECT maKHSX,maTKXL,tgXL FROM KeHoachSX WHERE trangThai='TU_CHOI' ORDER BY maKHSX");verify11($history===[['maKHSX'=>'KHSX0002','maTKXL'=>'ADMIN','tgXL'=>'2026-10-25 17:03:16'],['maKHSX'=>'KHSX0003','maTKXL'=>'GD','tgXL'=>'2026-10-25 17:03:14']],'Bảo toàn người và thời gian xử lý');
 verify11(snapshot8('alphaone')===$before,'HTTP không ghi dữ liệu');verify11($before===json_decode(file_get_contents($dir.'/after.json'),true),'Dữ liệu sau seed không đổi');
 foreach(json_decode(file_get_contents($dir.'/other-before.json'),true) as $db=>$s){verify11(snapshot8($db)===$s,'Database khác giữ nguyên');}
 file_put_contents($dir.'/http-result.json',json_encode(['pass'=>true,'accounts'=>$passed,'roles'=>array_keys($testedRoles),'crossAssignmentDenied'=>true,'historyPreserved'=>true,'dataUnchanged'=>true],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo 'PASS20 tài khoản;6 vai trò/22 trang; mã mới và lịch sử; không ghi nghiệp vụ.'.PHP_EOL;
}finally{unset($pw);$c->close();}
