<?php
// Chỉ thử một chuỗi DEMO mới qua HTTP thật, không chạy lại254 bài cũ.
include_once __DIR__.'/../SQL/demo/08_m10_common.php';
$a=getopt('',['phase:','credentials:','private-dir:','stdin']);$dir=d10dir($a['private-dir']??'');$phase=$a['phase']??'start';
if(isset($a['stdin'])){$common=json_decode(stream_get_contents(STDIN,65537),true,32,JSON_THROW_ON_ERROR)['password']??'';if(!is_string($common)||$common===''||strlen($common)>72){throw new Exception('Mật khẩu đầu vào sai.');}$pw=array_fill_keys(array_keys(d10representatives()),$common);unset($common);}else{$pw=m15DocMatKhau($a['credentials']??'');}
d10conn();$clients=[];$results=[];
function dc($v,$s){global $results;if(!$v){throw new Exception('FAIL '.$s);}echo 'PASS '.$s.PHP_EOL;$results[]=$s;}
function dh($h,$page,$action='view',$post=null){
 $url='http://localhost/AlphaOneWMS/demo/site/index.php?page='.$page.'&action='.$action;
 curl_setopt_array($h,[CURLOPT_URL=>$url,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20]);
 if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}else{curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($post));}
 $raw=curl_exec($h);if($raw===false){throw new Exception('DEMO HTTP không mở được: '.curl_error($h));}$n=curl_getinfo($h,CURLINFO_HEADER_SIZE);$body=substr($raw,$n);
 if(preg_match('/(?:Fatal error|Warning|Notice):/',$body)){throw new Exception('Lỗi PHP trong form DEMO');}
 return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'body'=>$body,'headers'=>substr($raw,0,$n)];
}
function dp($role,$page,$action,$data){global $clients;return dh($clients[$role]['h'],$page,$action,['csrf'=>$clients[$role]['csrf']]+$data);}
function di($r){if(!preg_match('/Location: [^\r\n]*[?&]id=([A-Z0-9_-]+)/i',$r['headers'],$m)){throw new Exception('Không redirect thành công HTTP'.$r['status']);}return $m[1];}
function dt($id){return md('SELECT * FROM ChiTietYCNhap WHERE maPYCN=?',[$id])[0];}
function stockDemo(){return md("SELECT COALESCE(SUM(slTon),0) n FROM TonKho WHERE maLo='LO0001'")[0]['n'];}
function enterDemo($role,$tk=null){global $clients,$pw;
 $tk=$tk??d10representatives()[$role];if(isset($clients[$role])){curl_close($clients[$role]['h']);}$h=curl_init();curl_setopt($h,CURLOPT_COOKIEFILE,'');$r=dh($h,'login');$token=token8($r['body']);$r=dh($h,'login','view',['csrf'=>$token,'tenDN'=>$tk['tenDN'],'matKhau'=>$pw[$role]]);
 dc($r['status']===303,'login thật '.$tk['tenDN']);$landing=in_array($role,['GD','ADMIN'],true)?'bao_cao_nxt':'trang_chu';$r=dh($h,$landing);dc($r['status']===200&&str_contains($r['body'],'DEMO'),'landing DEMO '.$role);
 $clients[$role]=['h'=>$h,'csrf'=>token8($r['body'])];return $r;
}
try{
 if($phase==='start'){
  foreach(['GD','NVDPK','QUAN_DOC'] as $r){enterDemo($r);}
  dc(md("SELECT trangThai FROM KeHoachSX WHERE maKHSX='KHSX0001'")[0]['trangThai']==='CHO_DUYET','KHSX mới đang chờ duyệt');
  $before=snapshot8('alphaone_demo')['tonkho'];$r=dp('GD','duyet_ke_hoach','approve',['maKHSX'=>'KHSX0001']);
  $k=md("SELECT * FROM KeHoachSX WHERE maKHSX='KHSX0001'")[0];dc($r['status']===303&&$k['trangThai']==='SAN_SANG_SX'&&$k['maTKXL']==='GD'&&!empty($k['tgXL']),'GD duyệt thật, có người/thời gian');dc(snapshot8('alphaone_demo')['tonkho']===$before,'duyệt không đổi tồn');
  $day=(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
  $r=dp('NVDPK','quan_ly_lo_hang','save',['maLo'=>'LO0001','maMH'=>'SP01','maKho'=>'TP01','maKHSX'=>'KHSX0001','ngayNhap'=>$day,'soLuong'=>'100']);dc($r['status']===303&&di($r)==='LO0001','thêm lô thật từ form');
  $r=dp('QUAN_DOC','yeu_cau_nhap_thanh_pham','save',['maCTKHSX'=>'CTKHSX0001','maLo'=>'LO0001','slYC'=>'100','xacNhanHoanThanh'=>'1']);$id=di($r);
  dc($r['status']===303&&md('SELECT trangThai FROM PhieuYCNhapKho WHERE maPYCN=?',[$id])[0]['trangThai']==='CHO_KIEM_DINH','Quản đốc lậpYC100');dc(snapshot8('alphaone_demo')['tonkho']===$before,'thêm lô/lậpYC không đổi tồn');
  d10save($dir.'/e2e-state.json',['id'=>$id,'ct'=>dt($id)['maCTYN'],'stockBefore'=>stockDemo()]);
 }elseif($phase==='finish'){
  foreach(['QC','NVDPK','NVQLK'] as $r){enterDemo($r);}$s=json_decode(file_get_contents($dir.'/e2e-state.json'),true);$id=$s['id'];$header=md('SELECT * FROM PhieuYCNhapKho WHERE maPYCN=?',[$id])[0];$before=snapshot8('alphaone_demo')['tonkho'];
  $groups=[];foreach([90,10] as $i=>$n){$groups[]=['ct'=>$s['ct'],'sl'=>$n,'loai'=>$i?'LOI':'DAT','checks'=>['NGOAI_QUAN'=>$i?'LOI':'DAT','NET_MUC'=>'DAT','CO_CHE'=>'DAT'],'maLoi'=>$i?'LOI_NQ01':'','moTa'=>$i?'DEMO vỏ trầy xước':''];}
  if($header['trangThai']==='CHO_KIEM_DINH'){
   $r=dp('QC','kiem_dinh_thanh_pham','draft',['id'=>$id,'version'=>$header['qcPhienBan'],'nhom'=>$groups,'ghiChuKD'=>'GIẢ ĐỊNH DEMO100 bút']);dc($r['status']===303,'QC lưu nháp bền vững');
   $header=md('SELECT * FROM PhieuYCNhapKho WHERE maPYCN=?',[$id])[0];$r=dh($clients['QC']['h'],'kiem_dinh_thanh_pham&id='.$id);dc($r['status']===200&&str_contains($r['body'],'LOI_NQ01'),'mở lại chi tiết nháp');
   $r=dp('QC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>$header['qcPhienBan'],'nhom'=>$groups,'confirmQC'=>'1']);dc($r['status']===303,'QC hoàn tất');
  }
  dc(dt($id)['slDat']==='90.000'&&dt($id)['slLoi']==='10.000'&&count(md('SELECT * FROM HangLoi WHERE maCTYN=?',[$s['ct']]))===1,'QC90/10 và hàng lỗi truy vết');dc(snapshot8('alphaone_demo')['tonkho']===$before,'QC không đổi tồn');
  $rows=[['ct'=>$s['ct'],'kho'=>'TP01','sl'=>'90']];$r=dp('NVDPK','dieu_phoi_nhap','preview',['id'=>$id,'phanBo'=>$rows]);dc($r['status']===200,'xem trước điều phối');$r=dp('NVDPK','dieu_phoi_nhap','allocate',['id'=>$id,'phanBo'=>$rows]);dc($r['status']===303,'điều phối90');$pb=md('SELECT * FROM PhanBoNhapKho WHERE maPYCN=?',[$id])[0];dc($pb['slDaNhap']==='0.000'&&$pb['maKho']==='TP01'&&snapshot8('alphaone_demo')['tonkho']===$before,'giao đúngkho, chưa tăng tồn');
  foreach([60,30] as $i=>$qty){$r=dp('NVQLK','lap_phieu_nhap','preview',['id'=>$pb['maNhomDP'],'nhap'=>[['pb'=>$pb['maPBN'],'vt'=>'VTTP0101','sl'=>$qty]]]);dc($r['status']===200,'xem trước nhập'.$qty);if(!preg_match('/name="ticket" value="([a-f0-9]{32})"/',$r['body'],$m)){throw new Exception('Không có ticket preview');}
   $r=dp('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$m[1]]);dc($r['status']===303,'xác nhận nhập'.$qty);$state=md('SELECT * FROM PhieuYCNhapKho WHERE maPYCN=?',[$id])[0];$got=md('SELECT slDaNhap FROM PhanBoNhapKho WHERE maPBN=?',[$pb['maPBN']])[0]['slDaNhap'];dc($got===($i?'90.000':'60.000')&&$state['trangThai']===($i?'DA_NHAP_KHO':'DA_DIEU_PHOI'),'trạng thái và lượng nhập lần'.($i+1));
  }
  dc(bcsub(stockDemo(),$s['stockBefore'],3)==='90.000','tồn lô tăng đúng90, không nhập10 lỗi');$s+=['allocation'=>$pb['maNhomDP'],'stockAfter'=>stockDemo(),'pass'=>true];d10save($dir.'/e2e-result.json',['state'=>$s,'checks'=>$results]);
 }elseif($phase==='logins'){
  $nav=(new clsCPhanQuyen())->layNavigation();
  // Chỉ GET sáu trang trong phạm vi DEMO để xác nhận cả quyền server.
  $pages=['duyet_ke_hoach','quan_ly_lo_hang','yeu_cau_nhap_thanh_pham','kiem_dinh_thanh_pham','dieu_phoi_nhap','lap_phieu_nhap'];
  $names=include __DIR__.'/../config/tai_khoan_hien_thi.php';
  foreach(d10profiles() as $profile){$role=$profile['maVT'];
   $r=enterDemo($role,$profile);dc(str_contains($r['body'],$names[$profile['maTK']])&&str_contains($r['body'],'image/avatar/'.strtolower($profile['maTK']).'.svg'),'tên hiển thị/avatar '.$profile['tenDN']);preg_match_all('/href="index.php\?page=([a-z_]+)&amp;action=view"/',$r['body'],$m);$expected=[];foreach($nav as $p=>$v){if(in_array($role,$v['quyen'],true)){$expected[]=$p;}}sort($expected);$actual=$m[1];sort($actual);dc($expected===$actual,'sidebar đúng '.$role);
   foreach($pages as $p){$r=dh($clients[$role]['h'],$p);$want=in_array($role,$nav[$p]['quyen'],true)?200:403;dc($r['status']===$want,$role.' '.$p.' HTTP'.$want);}
   foreach(['kho'=>['maKho','lap_phieu_nhap','TP01','TP02'],'xuong'=>['maX','yeu_cau_nhap_thanh_pham','XG01','XG02']] as $key=>$values){if(isset($profile[$key])){$own=$profile[$key];$wrong=$own===$values[2]?$values[3]:$values[2];dc(dh($clients[$role]['h'],$values[1].'&'.$values[0].'='.$own)['status']===200&&dh($clients[$role]['h'],$values[1].'&'.$values[0].'='.$wrong)['status']===403,'phân công server '.$profile['tenDN']);}}
   $r=dp($role,'logout','view',[]);dc($r['status']===303,'logout '.$role);
  }
  d10save($dir.'/login-after-reset.json',['pass'=>true,'checks'=>$results]);
 }else{throw new Exception('Phase không hợp lệ');}
}finally{foreach($clients as $cl){curl_close($cl['h']);}$c->close();}
