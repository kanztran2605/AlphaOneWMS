<?php
// Kiểm tra định dạng số/mã và render View mà không mở kết nối DB.
if(PHP_SAPI!=='cli'){exit;}
define('ALPHAONE',true);include_once __DIR__.'/../Model/mTPDungChung.php';
function ok($v,$name){if(!$v){throw new Exception('FAIL '.$name);}echo 'PASS '.$name.PHP_EOL;}
foreach(['0','-1','1.5','1e3','1 OR 1=1',[],true,'9999999999'] as $x){$rejected=false;try{tpSo($x);}catch(InvalidArgumentException $e){$rejected=true;}ok($rejected,'Chặn lượng không hợp lệ '.json_encode($x));}
ok(tpSo('100.000')===100&&tpSo('0',true)===0,'Đọc đúng DECIMAL nguồn SQL và lượng đạt bằng0');
foreach(['../x',"SP01' OR 1=1",[],str_repeat('a',21)] as $x){$rejected=false;try{tpMa($x);}catch(InvalidArgumentException $e){$rejected=true;}ok($rejected,'Chặn mã sai '.json_encode($x));}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrfToken(){return str_repeat('a',64);}
$taiKhoan=['maVT'=>'QUAN_DOC','tenDN'=>'quandoc'];$page='yeu_cau_nhap_thanh_pham';
$duLieu=['dsNoiDung'=>[['maKHSX'=>'KH_DEV','maCTKHSX'=>'CT_DEV','maDH'=>'DH_DEV','maMH'=>'SP01','maX'=>'XG01','tenMH'=>'<script>alert(1)</script>','ngayBD'=>'2026-11-01','ngayHT'=>'2026-11-10','slSX'=>'100.000','daYC'=>'0.000']],
 'dsLo'=>[['maLo'=>'LO_DEV','maKHSX'=>'KH_DEV','maMH'=>'SP01','slDuKien'=>'100.000']],'dsPhieu'=>[],'phieu'=>null,'khsxChon'=>'KH_DEV','post'=>[]];
ob_start();include __DIR__.'/../View/yeuCau/lapYeuCauNhapThanhPham.php';$html=ob_get_clean();
ok(!str_contains($html,'<script>alert(1)</script>')&&str_contains($html,'&lt;script&gt;alert(1)&lt;/script&gt;'),'Escape XSS tên hàng trong View M4');
ok(str_contains($html,'CT_DEV')&&str_contains($html,'LO_DEV'),'Render lựa chọn KHSX/nội dung/lô cùng nguồn');
$duLieu['khsxChon']='KH_KHONG_DUOC_PHEP';ob_start();include __DIR__.'/../View/yeuCau/lapYeuCauNhapThanhPham.php';$html=ob_get_clean();
ok(str_contains($html,'Kế hoạch không thuộc danh sách được phép'),'Kế hoạch chọn ngoài phạm vi không đưa vào form');
