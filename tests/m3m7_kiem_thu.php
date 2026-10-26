<?php
// Kiểm thử HTTP thật, dùng mật khẩu cục bộ ngoài Git; không giả Session/quyền.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/../SQL/seeds/m15_cli.php';
$a=getopt('',['credentials:','output:','phase:']);$phase=$a['phase']??'setup';
$out=m15DuongDanRieng($a['output']??'',false);if(!is_dir($out)){mkdir($out,0700,true);}
$stateFile=$out.'/test-state.json';$st=is_file($stateFile)?json_decode(file_get_contents($stateFile),true):['results'=>[],'cases'=>[]];
$c=null;$clients=[];
function ck($ok,$name){global $st,$stateFile;if(!$ok){throw new RuntimeException('FAIL: '.$name);}echo 'PASS '.$name.PHP_EOL;$st['results'][$name]='PASS';file_put_contents($stateFile,json_encode($st,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));}
function q($sql,$params=[]){global $c;return m15Doc($c,$sql,$params);}
function hashTables($names){$out=[];foreach($names as $t){$rows=q('SELECT * FROM `'.$t.'`');$h=array_map(fn($r)=>hash('sha256',json_encode($r)),$rows);sort($h);$out[$t]=hash('sha256',json_encode($h));}return $out;}
function http($client,$query,$post=null,$port=8097){
    $h=$client['h'];curl_setopt_array($h,[CURLOPT_URL=>'http://127.0.0.1:'.$port.'/index.php?'.$query,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>30]);
    if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}else{curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query(['csrf'=>$client['csrf']]+$post));}
    $raw=curl_exec($h);if($raw===false){throw new RuntimeException('HTTP: '.curl_error($h));}$n=curl_getinfo($h,CURLINFO_HEADER_SIZE);
    return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'body'=>substr($raw,$n),'header'=>substr($raw,0,$n)];
}
function login($name,$pw,$port=8097){
    $cl=['h'=>curl_init(),'csrf'=>''];curl_setopt($cl['h'],CURLOPT_COOKIEFILE,'');$r=http($cl,'page=login',null,$port);
    if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$r['body'],$m)){throw new Exception('Không có form login');}$cl['csrf']=$m[1];
    $r=http($cl,'page=login',['tenDN'=>$name,'matKhau'=>$pw],$port);
    ck($r['status']===303,'Đăng nhập thật '.$name);
    $r=http($cl,'page=trang_chu',null,$port);preg_match('/name="csrf" value="([a-f0-9]{64})"/',$r['body'],$m);$cl['csrf']=$m[1]??'';
    ck($r['status']===200&&strlen($cl['csrf'])===64,'Session/CSRF '.$name);return $cl;
}
function post($role,$page,$action,$data){global $clients;return http($clients[$role],'page='.$page.'&action='.$action,$data);}
function idRedirect($r){if(!preg_match('/Location: [^\r\n]*[?&]id=([A-Z0-9_-]+)/i',$r['header'],$m)){throw new Exception('Thiếu redirect, HTTP '.$r['status'].' '.strip_tags(substr($r['body'],-2500)));}return $m[1];}
function yc($id){return q('SELECT * FROM PhieuYCNhapKho WHERE maPYCN=?',[$id])[0];}
function ct($id){return q('SELECT * FROM ChiTietYCNhap WHERE maPYCN=? ORDER BY maCTYN',[$id])[0];}
function lotData($lo,$i,$qty){return ['maLo'=>$lo,'maMH'=>'SP01','maKho'=>'TP01','ngayNhap'=>'2026-10-25','soLuong'=>(string)$qty,'maKHSX'=>sprintf('KH_M37_%02d',$i)];}
function makeCase($key,$i,$qty){
    global $st,$stateFile;$lo='M37_LO_'.$key;$b=hashTables(['TonKho']);
    if(!q('SELECT maLo FROM LoHang WHERE maLo=?',[$lo])){$r=post('NVDPK','quan_ly_lo_hang','save',lotData($lo,$i,$qty));ck($r['status']===303&&idRedirect($r)===$lo,'M3 lưu lô '.$key);}
    if(empty($st['cases'][$key])){
        $r=post('QUAN_DOC','yeu_cau_nhap_thanh_pham','save',['maCTKHSX'=>sprintf('CT_M37_%02d',$i),'maLo'=>$lo,'slYC'=>(string)$qty,'xacNhanHoanThanh'=>'1']);
        $id=idRedirect($r);$st['cases'][$key]=['id'=>$id,'lo'=>$lo,'i'=>$i,'qty'=>$qty];file_put_contents($stateFile,json_encode($st,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        ck($r['status']===303&&yc($id)['trangThai']==='CHO_KIEM_DINH'&&ct($id)['slYC']===number_format($qty,3,'.',''),'M4 lưu phiếu '.$key);
    }ck($b===hashTables(['TonKho']),'M3/M4 không đổi tồn '.$key);return $st['cases'][$key];
}
function groups($id,$nums){$ct=ct($id)['maCTYN'];$g=[];foreach($nums as $i=>$n){$bad=$i>0;$g[]=['ct'=>$ct,'loai'=>$bad?'LOI':'DAT','sl'=>(string)$n,'checks'=>['NGOAI_QUAN'=>$bad?'LOI':'DAT','NET_MUC'=>'DAT','CO_CHE'=>'DAT'],'maLoi'=>$bad?'DEV_LOI_'.$i:'','moTa'=>$bad?'GIẢ ĐỊNH DEV nhóm lỗi '.$i:''];}return $g;}
function qcComplete($key,$nums){global $st;$id=$st['cases'][$key]['id'];$b=hashTables(['TonKho']);$r=post('QC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>yc($id)['qcPhienBan'],'nhom'=>groups($id,$nums),'confirmQC'=>'1','ghiChuKD'=>'GIẢ ĐỊNH QC DEV, không vận hành.']);
    ck($r['status']===303&&yc($id)['trangThai']==='CHO_DIEU_PHOI','M5 hoàn tất '.$key);ck($b===hashTables(['TonKho']),'M5 không đổi tồn '.$key);}
function allocate($key,$rows){global $st;$id=$st['cases'][$key]['id'];$r=post('NVDPK','dieu_phoi_nhap','allocate',['id'=>$id,'phanBo'=>$rows]);return $r;}
function allocation($key,$kho,$sl){global $st;return ['ct'=>ct($st['cases'][$key]['id'])['maCTYN'],'kho'=>$kho,'sl'=>(string)$sl];}
function pbs($key){global $st;return q('SELECT * FROM PhanBoNhapKho WHERE maPYCN=? ORDER BY maKho,maPBN',[$st['cases'][$key]['id']]);}
function preview($role,$pb,$qty,$pos='M37_TP1_A',$more=[]){$r=post($role,'lap_phieu_nhap','preview',['id'=>$pb['maNhomDP'],'nhap'=>array_merge([['pb'=>$pb['maPBN'],'vt'=>$pos,'sl'=>(string)$qty]],$more),'ghiChu'=>'DEV nhập thử']);return $r;}
function ticket($r){if(!preg_match('/name="ticket" value="([a-f0-9]{32})"/',$r['body'],$m)){throw new Exception('Không có bản xem trước HTTP '.$r['status'].' '.strip_tags(substr($r['body'],-2500)));}return $m[1];}
function receipt($role,$pb,$qty,$pos='M37_TP1_A',$more=[]){$r=preview($role,$pb,$qty,$pos,$more);$t=ticket($r);$r=post($role,'lap_phieu_nhap','confirm',['ticket'=>$t]);ck($r['status']===303,'M7 xác nhận '.$qty.' tại '.$pos);return ['id'=>idRedirect($r),'ticket'=>$t];}
function fault($table,$event,$condition,$fn,$name){
 global $c;$tr='m37_fault_guard';if(q("SELECT DATABASE() d")[0]['d']!=='alphaone_dev_m3m7_20261025'){throw new Exception('Sai DEV');}
 if(q("SELECT TRIGGER_NAME FROM information_schema.triggers WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME=?",[$tr])){throw new Exception('Trigger cũ chưa dọn');}
 $names=['LoHang','PhieuYCNhapKho','ChiTietYCNhap','HangLoi','PhanBoNhapKho','PhieuNhapKho','ChiTietPhieuNhap','TonKho'];$before=hashTables($names);
 $c->query("CREATE TRIGGER `$tr` AFTER $event ON `$table` FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='M37 DEV fault after write'; END IF; END");
 try{$r=$fn();ck($r['status']===503&&str_contains($r['body'],'hoàn tác')&&$before===hashTables($names),$name);}
 finally{$c->query("DROP TRIGGER `$tr`");}
}
try{
 $pw=m15DocMatKhau($a['credentials']??'');$cfg=include __DIR__.'/../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
 $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone_dev_m3m7_20261025',$cfg['db_port']);$c->set_charset('utf8mb4');
 ck(q('SELECT DATABASE() d')[0]['d']==='alphaone_dev_m3m7_20261025','Đích DB DEV chính xác');
 foreach(m15TaiKhoan() as $role=>$tk){$clients[$role]=login($tk['tenDN'],$pw[$role]);}
 $scope=json_decode(file_get_contents($out.'/scope-accounts-private.json'),true);
 foreach(['KHO2'=>'m37_kho2','DOC2'=>'m37_doc2'] as $r=>$name){$clients[$r]=login($name,$scope[$name]['password']);}
 if($phase==='setup'){
  foreach(range(1,12) as $i){$id=sprintf('KH_M37_%02d',$i);if(q('SELECT trangThai FROM KeHoachSX WHERE maKHSX=?',[$id])[0]['trangThai']==='CHO_DUYET'){$r=post('GD','duyet_ke_hoach','approve',['maKHSX'=>$id]);ck($r['status']===303,'GD duyệt fixture '.$id);}
   ck(q('SELECT trangThai FROM KeHoachSX WHERE maKHSX=?',[$id])[0]['trangThai']==='SAN_SANG_SX','Fixture SAN_SANG_SX '.$id);}
  foreach(['NVDPK'=>['quan_ly_lo_hang','dieu_phoi_nhap'],'QUAN_DOC'=>['yeu_cau_nhap_thanh_pham'],'QC'=>['kiem_dinh_thanh_pham'],'NVQLK'=>['lap_phieu_nhap']] as $role=>$pages){foreach($pages as $p){$r=http($clients[$role],'page='.$p);ck($r['status']===200&&!str_contains($r['body'],'Fatal error'),'Trang '.$p.' HTTP200');}}
 }
 if($phase==='m34'){
  foreach(['E2E'=>[1,100],'GOOD'=>[2,100],'BAD'=>[3,20],'MULTI'=>[4,40],'FAULT'=>[5,20],'RACE'=>[6,20],'MANUAL'=>[7,20]] as $key=>$v){makeCase($key,$v[0],$v[1]);}
  $b=hashTables(['LoHang','TonKho']);$data=lotData('M37_LO_E2E',1,1);$r=post('NVDPK','quan_ly_lo_hang','save',$data);ck($r['status']===422&&$b===hashTables(['LoHang','TonKho']),'M3 mã lô trùng không ghi');
  foreach(['maMH'=>'','maKho'=>'NL01','ngayNhap'=>'2099-01-01','soLuong'=>'0','maKHSX'=>'M2D_LOW'] as $k=>$v){$r=post('NVDPK','quan_ly_lo_hang','save',array_replace(lotData('M37_BADINPUT',8,10),[$k=>$v]));ck($r['status']===422&&!q("SELECT maLo FROM LoHang WHERE maLo='M37_BADINPUT'"),'M3 chặn sai '.$k);}
  $d=['maCTKHSX'=>'CT_M37_01','maLo'=>'M37_LO_E2E','slYC'=>'1','xacNhanHoanThanh'=>'1'];
  $r=post('QUAN_DOC','yeu_cau_nhap_thanh_pham','save',$d);ck($r['status']===422,'M4 chặn vượt phần đã yêu cầu');
  $r=post('DOC2','yeu_cau_nhap_thanh_pham','save',array_replace($d,['maCTKHSX'=>'CT_M37_08']));ck($r['status']===403,'M4 chặn Quản đốc khác xưởng');
  foreach(['slYC'=>'1.5','maLo'=>'M2D_LO_NL001','xacNhanHoanThanh'=>'0'] as $k=>$v){$r=post('QUAN_DOC','yeu_cau_nhap_thanh_pham','save',array_replace($d,[$k=>$v]));ck($r['status']===422,'M4 chặn sai '.$k);}
 }
 if($phase==='m5'){
  $id=$st['cases']['E2E']['id'];$b=hashTables(['TonKho','HangLoi']);$g=groups($id,[90,6,4]);
  $v=(string)yc($id)['qcPhienBan'];$r=post('QC','kiem_dinh_thanh_pham','draft',['id'=>$id,'version'=>$v,'nhom'=>$g,'ghiChuKD'=>'Nháp QC DEV bền vững']);
  ck($r['status']===303&&yc($id)['trangThai']==='CHO_KIEM_DINH'&&(int)yc($id)['qcPhienBan']===(int)$v+1&&$b===hashTables(['TonKho','HangLoi']),'M5 lưu nháp không tạo hàng lỗi/tồn');
  $r=http($clients['QC'],'page=kiem_dinh_thanh_pham&id='.$id);ck($r['status']===200&&str_contains($r['body'],'Nháp QC DEV bền vững')&&str_contains($r['body'],'DEV_LOI_2'),'M5 mở lại nháp nhóm/tiêu chí/ghi chú');
  $r=post('QC','kiem_dinh_thanh_pham','draft',['id'=>$id,'version'=>$v,'nhom'=>$g]);ck($r['status']===422&&(int)yc($id)['qcPhienBan']===(int)$v+1,'M5 chống ghi đè phiên bản cũ');
  foreach(['sum'=>groups($id,[89,6,4]),'missing'=>array_replace_recursive($g,[1=>['maLoi'=>'','moTa'=>'']]),'criterion'=>array_replace_recursive($g,[0=>['checks'=>['NET_MUC'=>'LOI']]])] as $name=>$bad){$r=post('QC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>yc($id)['qcPhienBan'],'nhom'=>$bad,'confirmQC'=>'1']);ck($r['status']===422&&yc($id)['trangThai']==='CHO_KIEM_DINH','M5 chặn '.$name);}
  $r=post('QUAN_DOC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>'1','nhom'=>$g,'confirmQC'=>'1']);ck($r['status']===403,'M5 Quản đốc không sửa QC');
  foreach(['E2E'=>[90,6,4],'GOOD'=>[100],'BAD'=>[0,20],'MULTI'=>[40],'FAULT'=>[20],'RACE'=>[20]] as $key=>$nums){qcComplete($key,$nums);}
  ck(count(q('SELECT maHL FROM HangLoi WHERE maCTYN=?',[ct($id)['maCTYN']]))===2&&ct($id)['slDat']==='90.000'&&ct($id)['slLoi']==='10.000','M5 nhiều loại lỗi đúng tổng 90+6+4');
  $b=hashTables(['HangLoi','PhieuYCNhapKho','TonKho']);$r=post('QC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>'2','nhom'=>$g,'confirmQC'=>'1']);ck($r['status']===422&&$b===hashTables(['HangLoi','PhieuYCNhapKho','TonKho']),'M5 khóa hoàn tất/chống hàng lỗi trùng');
 }
 if($phase==='m6'){
  $id=$st['cases']['E2E']['id'];$b=hashTables(['PhanBoNhapKho','TonKho']);
  foreach([['TP01',89],['TP01',91],['NL01',90],['TP03',90],['TP05',90]] as $v){$r=allocate('E2E',[allocation('E2E',$v[0],$v[1])]);ck($r['status']===422&&$b===hashTables(['PhanBoNhapKho','TonKho']),'M6 chặn phân bổ '.$v[0].'/'.$v[1]);}
  $r=post('NVDPK','dieu_phoi_nhap','preview',['id'=>$id,'phanBo'=>[allocation('E2E','TP01',90)]]);ck($r['status']===200&&$b===hashTables(['PhanBoNhapKho','TonKho']),'M6 xem trước không ghi');
  foreach(['E2E'=>90,'GOOD'=>100,'FAULT'=>20,'RACE'=>20] as $key=>$n){$before=hashTables(['TonKho']);$r=allocate($key,[allocation($key,'TP01',$n)]);ck($r['status']===303&&count(pbs($key))===1&&$before===hashTables(['TonKho']),'M6 điều phối không đổi tồn '.$key);}
  $r=allocate('BAD',[]);ck($r['status']===303&&yc($st['cases']['BAD']['id'])['trangThai']==='KHONG_CO_HANG_DAT'&&!pbs('BAD'),'M6 toàn lỗi không tạo phân bổ TP');
  $b=hashTables(['HangLoi','PhanBoNhapKho','TonKho']);$r=allocate('E2E',[allocation('E2E','TP01',90)]);ck($r['status']===422&&$b===hashTables(['HangLoi','PhanBoNhapKho','TonKho']),'M6 chặn điều phối lại/chống lỗi trùng');
 }
 if($phase==='m7'){
  $pb=pbs('E2E')[0];$id=$st['cases']['E2E']['id'];$b=hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']);
  foreach([['0','M37_TP1_A'],['-1','M37_TP1_A'],['1.5','M37_TP1_A'],['91','M37_TP1_A'],['1','M37_TP2_A'],['1','M37_TP1_OFF']] as $v){$r=preview('NVQLK',$pb,$v[0],$v[1]);ck($r['status']===422&&$b===hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']),'M7 chặn lượng/vị trí '.$v[0].'/'.$v[1]);}
  $r=preview('KHO2',$pb,1);ck($r['status']===403,'M7 NVQLK TP02 không nhập TP01');
  $r=preview('NVQLK',$pb,60);$t=ticket($r);ck($r['status']===200&&$b===hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']),'M7 xem trước không ghi chứng từ/tồn');
  $r=post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]);$pn=idRedirect($r);$st['cases']['E2E']['pn60']=$pn;
  ck($r['status']===303&&pbs('E2E')[0]['slDaNhap']==='60.000'&&pbs('E2E')[0]['trangThai']==='DA_DIEU_PHOI'&&yc($id)['trangThai']==='DA_DIEU_PHOI','M7 nhập một phần 60/90');
  $b=hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']);$r=post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]);ck($r['status']===303&&idRedirect($r)===$pn&&$b===hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']),'M7 xác nhận hai lần không cộng trùng');
  receipt('NVQLK',$pb,10,'M37_TP1_A',[['pb'=>$pb['maPBN'],'vt'=>'M37_TP1_B','sl'=>'20']]);
  ck(pbs('E2E')[0]['slDaNhap']==='90.000'&&pbs('E2E')[0]['trangThai']==='DA_NHAP_KHO'&&yc($id)['trangThai']==='DA_NHAP_KHO','M7 nhập nốt 30 chia 2 vị trí; nguồn hoàn tất');
  $ton=q('SELECT SUM(slTon) n FROM TonKho WHERE maLo=?',[$st['cases']['E2E']['lo']])[0]['n'];ck($ton==='90.000','E2E tồn tăng đúng 90 đạt; 10 lỗi không nhập TP');
  $pb=pbs('GOOD')[0];receipt('NVQLK',$pb,60);ck(pbs('GOOD')[0]['slDaNhap']==='60.000','M7 mẫu 100 nhập60 còn40');receipt('NVQLK',$pb,40);ck(pbs('GOOD')[0]['slDaNhap']==='100.000'&&yc($st['cases']['GOOD']['id'])['trangThai']==='DA_NHAP_KHO','M7 mẫu 100 nhập nốt40');
  $r=preview('NVQLK',$pb,1);ck($r['status']===422,'M7 phần đã đủ không nhập lại');
 }
 if($phase==='security'){
  foreach(['GD'=>['quan_ly_lo_hang','kiem_dinh_thanh_pham','lap_phieu_nhap'],'QUAN_DOC'=>['dieu_phoi_nhap'],'QC'=>['yeu_cau_nhap_thanh_pham'],'NVQLK'=>['quan_ly_lo_hang']] as $role=>$pages){foreach($pages as $p){ck(http($clients[$role],'page='.$p)['status']===403,'RBAC chặn '.$role.'/'.$p);}}
  foreach(['quan_ly_lo_hang','yeu_cau_nhap_thanh_pham','kiem_dinh_thanh_pham','dieu_phoi_nhap','lap_phieu_nhap'] as $p){ck(http($clients['ADMIN'],'page='.$p)['status']===200,'ADMIN truy cập '.$p);}
  $r=http($clients['NVDPK'],'page=quan_ly_lo_hang&action=save');ck($r['status']===405,'Chặn GET ghi');
  $bad=$clients['NVDPK'];$bad['csrf']='bad';$r=http($bad,'page=quan_ly_lo_hang&action=save',lotData('M37_CSRF',8,1));ck($r['status']===403&&!q("SELECT maLo FROM LoHang WHERE maLo='M37_CSRF'"),'CSRF sai không ghi');
  foreach(['quan_ly_lo_hang','yeu_cau_nhap_thanh_pham','kiem_dinh_thanh_pham','dieu_phoi_nhap','lap_phieu_nhap'] as $p){ck(http($clients['ADMIN'],'page='.$p.'&action=hack')['status']===400,'Whitelist action '.$p);}
 }
 if($phase==='rollback'){
  // Trigger chỉ phục vụ fault injection trên DEV; dọn trong finally, không thay code ứng dụng.
  $lo='M37_LO_RB4';if(!q('SELECT maLo FROM LoHang WHERE maLo=?',[$lo])){$r=post('NVDPK','quan_ly_lo_hang','save',lotData($lo,8,20));ck($r['status']===303,'Fixture lô rollback M4');}
  fault('ChiTietYCNhap','INSERT',"NEW.maLo='M37_LO_RB4'",fn()=>post('QUAN_DOC','yeu_cau_nhap_thanh_pham','save',['maCTKHSX'=>'CT_M37_08','maLo'=>$lo,'slYC'=>'20','xacNhanHoanThanh'=>'1']),'M4 rollback sau INSERT chi tiết');
  $x=makeCase('RB5',9,20);$id=$x['id'];$cid=ct($id)['maCTYN'];
  fault('HangLoi','INSERT',"NEW.maCTYN='$cid'",fn()=>post('QC','kiem_dinh_thanh_pham','complete',['id'=>$id,'version'=>yc($id)['qcPhienBan'],'nhom'=>groups($id,[10,10]),'confirmQC'=>'1']),'M5 rollback sau INSERT hàng lỗi và UPDATE chi tiết');
  $x=makeCase('RB6',10,20);qcComplete('RB6',[20]);$id=$x['id'];
  fault('PhieuYCNhapKho','UPDATE',"NEW.maPYCN='$id' AND NEW.trangThai='DA_DIEU_PHOI'",fn()=>allocate('RB6',[allocation('RB6','TP01',20)]),'M6 rollback sau INSERT phân bổ khi UPDATE nguồn lỗi');
  $pb=pbs('FAULT')[0];$id=$pb['maPYCN'];$pid=$pb['maPBN'];$lo=$st['cases']['FAULT']['lo'];
  foreach(['PhieuNhapKho'=>'INSERT','ChiTietPhieuNhap'=>'INSERT','TonKho'=>'INSERT'] as $table=>$event){
   $t=ticket(preview('NVQLK',$pb,1));$cond=$table==='PhieuNhapKho'?"NEW.maPYCN='$id'":"NEW.maLo='$lo'";
   fault($table,$event,$cond,fn()=>post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]),'M7 rollback sau INSERT '.$table);
  }
  receipt('NVQLK',$pb,1);ck(pbs('FAULT')[0]['slDaNhap']==='1.000','M7 tạo số dư bằng phiếu xác nhận hợp lệ');
  foreach(['TonKho'=>"NEW.maLo='$lo'",'PhanBoNhapKho'=>"NEW.maPBN='$pid'"] as $table=>$cond){
   $t=ticket(preview('NVQLK',$pb,5));fault($table,'UPDATE',$cond,fn()=>post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]),'M7 rollback sau UPDATE '.$table);
  }
  $t=ticket(preview('NVQLK',$pb,19));fault('PhieuYCNhapKho','UPDATE',"NEW.maPYCN='$id' AND NEW.trangThai='DA_NHAP_KHO'",fn()=>post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]),'M7 rollback trạng thái cuối sau cập nhật tồn/phân bổ');
  receipt('NVQLK',$pb,19);ck(pbs('FAULT')[0]['slDaNhap']==='20.000'&&yc($id)['trangThai']==='DA_NHAP_KHO','M7 tiếp tục thành công sau rollback');
  ck(!q('SELECT TRIGGER_NAME FROM information_schema.triggers WHERE TRIGGER_SCHEMA=DATABASE()'),'Không còn trigger fault injection');
 }
 if($phase==='race'){
  $key='RACE';if(pbs($key)[0]['slDaNhap']!=='0.000'){
   $n=2;while(isset($st['cases']['RACE'.$n])&&pbs('RACE'.$n)&&pbs('RACE'.$n)[0]['slDaNhap']!=='0.000'){$n++;}
   if($n>6){throw new Exception('Đã hết lượng fixture race; không sửa kế hoạch cũ.');}
   $key='RACE'.$n;makeCase($key,11,20);$id=$st['cases'][$key]['id'];
   if(yc($id)['trangThai']==='CHO_KIEM_DINH'){qcComplete($key,[20]);}
   if(yc($id)['trangThai']==='CHO_DIEU_PHOI'){ck(allocate($key,[allocation($key,'TP01',20)])['status']===303,'Fixture race lần hai');}
  }
  $pb=pbs($key)[0];$id=$pb['maPYCN'];$cl2=login('quanlykho',$pw['NVQLK'],8098);$r=http($cl2,'page=lap_phieu_nhap&action=preview',['id'=>$pb['maNhomDP'],'nhap'=>[['pb'=>$pb['maPBN'],'vt'=>'M37_TP1_A','sl'=>'20']]],8098);$t2=ticket($r);$t1=ticket(preview('NVQLK',$pb,20));
  $before=hashTables(['TonKho']);$c->query("CREATE TRIGGER m37_race_sleep AFTER INSERT ON PhieuNhapKho FOR EACH ROW BEGIN IF NEW.maPYCN='$id' THEN DO SLEEP(2); END IF; END");
  $mh=curl_multi_init();$jobs=[[$clients['NVQLK'],$t1,8097],[$cl2,$t2,8098]];$lockSeen=false;$codes=[];$barrier=true;$waiting=[];$deadline=microtime(true)+8;
  // Khóa ngoài ứng dụng chỉ để đồng bộ điểm bắt đầu, không giả Session hay bỏ kiểm tra quyền.
  $c->begin_transaction();q('SELECT maPYCN FROM PhieuYCNhapKho WHERE maPYCN=? FOR UPDATE',[$id]);
  try{
   foreach($jobs as [$cl,$t,$port]){curl_setopt_array($cl['h'],[CURLOPT_URL=>'http://127.0.0.1:'.$port.'/index.php?page=lap_phieu_nhap&action=confirm',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['csrf'=>$cl['csrf'],'ticket'=>$t]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true]);curl_multi_add_handle($mh,$cl['h']);}
   do{curl_multi_exec($mh,$running);if($running){
    $locks=q("SELECT w.requesting_trx_id,t.trx_mysql_thread_id FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX t ON t.trx_id=w.requesting_trx_id JOIN information_schema.PROCESSLIST p ON p.ID=t.trx_mysql_thread_id WHERE p.DB=DATABASE()");
    $lockSeen=$lockSeen||count($locks)>0;
    if($barrier){$waiting=q("SELECT ID,STATE,INFO FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND ID<>CONNECTION_ID() AND UPPER(INFO) LIKE '%FOR UPDATE%'");
     if(count($waiting)>=2){file_put_contents($out.'/race-waiting.json',json_encode(['requests'=>$waiting,'locks'=>$locks],JSON_PRETTY_PRINT));$c->commit();$barrier=false;}
     elseif(microtime(true)>$deadline){file_put_contents($out.'/race-debug.json',json_encode(['process'=>q("SELECT ID,DB,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST WHERE DB=DATABASE()"),'trx'=>q('SELECT trx_id,trx_state,trx_mysql_thread_id,trx_query FROM information_schema.INNODB_TRX'),'locks'=>$locks],JSON_PRETTY_PRINT));$c->rollback();$barrier=false;throw new Exception('Chưa thấy hai phiên cùng chờ khóa nguồn');}}
    curl_multi_select($mh,0.05);
   }}while($running);
   foreach($jobs as [$cl,$t,$port]){$codes[]=curl_getinfo($cl['h'],CURLINFO_RESPONSE_CODE);curl_multi_remove_handle($mh,$cl['h']);}
   $status=q('SHOW ENGINE INNODB STATUS')[0]['Status'];file_put_contents($out.'/innodb-race.txt',$status);
   // Deadlock có thể bị InnoDB giải quyết nhanh hơn chu kỳ lấy mẫu LOCK_WAITS.
   $deadlock=explode('TRANSACTIONS',explode('LATEST DETECTED DEADLOCK',$status,2)[1]??'',2)[0];
   $lockSeen=$lockSeen||(str_contains($deadlock,'alphaone_dev_m3m7_20261025')&&str_contains($deadlock,$id));
   $st['race']=['codes'=>$codes,'observedLockOrDeadlock'=>$lockSeen,'simultaneousWaiting'=>count($waiting),'source'=>$id];
  }finally{if($barrier){$c->rollback();}curl_multi_close($mh);curl_close($cl2['h']);$c->query('DROP TRIGGER m37_race_sleep');}
  sort($codes);ck($codes[0]===303&&in_array($codes[1],[422,503],true),'M7 hai phiên đồng thời chỉ một COMMIT');
  // MariaDB hiển thị câu prepared với dấu ?, hai connection cùng dừng ở SELECT FOR UPDATE
  // khi transaction quan sát còn giữ khóa nguồn là bằng chứng đồng thời; không giả rằng
  // INNODB_LOCK_WAITS luôn lấy mẫu được một tranh chấp ngắn.
  ck(count(array_unique(array_column($waiting,'ID')))===2,'M7 hai connection cùng tại điểm khóa nguồn trước khi nhả barrier');
  ck(pbs($key)[0]['slDaNhap']==='20.000'&&count(q('SELECT maPN FROM PhieuNhapKho WHERE maPYCN=?',[$id]))===1&&q('SELECT SUM(slTon) n FROM TonKho WHERE maLo=?',[$st['cases'][$key]['lo']])[0]['n']==='20.000','M7 race không nhập/tồn/chứng từ trùng');
 }
 if($phase==='multi'){
  // Ngoại lệ SP01–TP02 đã được người dùng duyệt CHỈ để test. Luôn gỡ trong finally.
  if(q("SELECT maMH FROM KhoMatHang WHERE maKho='TP02' AND maMH='SP01'")){throw new Exception('Quan hệ thử đã có, cần kiểm tra trước khi chạy');}
  $c->query("INSERT INTO KhoMatHang(maKho,maMH) VALUES('TP02','SP01')");
  try{
   $id=$st['cases']['MULTI']['id'];$b=hashTables(['TonKho']);$r=allocate('MULTI',[allocation('MULTI','TP01',20),allocation('MULTI','TP02',20)]);
   ck($r['status']===303&&count(pbs('MULTI'))===2&&$b===hashTables(['TonKho']),'M6 nhiều kho có 2 nhóm, tồn chưa đổi');
   $pb=pbs('MULTI');ck($pb[0]['maNhomDP']!==$pb[1]['maNhomDP'],'M6 mỗi kho một maNhomDP riêng');
   ck(preview('NVQLK',$pb[1],1,'M37_TP2_A')['status']===403,'M7 NVQLK TP01 không nhập TP02');
   ck(preview('KHO2',$pb[0],1,'M37_TP1_A')['status']===403,'M7 NVQLK TP02 không sửa TP01');
   receipt('NVQLK',$pb[0],20);ck(yc($id)['trangThai']==='DA_DIEU_PHOI','M7 nguồn chưa xong khi kho thứ hai còn chờ');
   receipt('KHO2',$pb[1],20,'M37_TP2_A');ck(yc($id)['trangThai']==='DA_NHAP_KHO','M7 nguồn hoàn tất sau cả hai kho');
  }finally{$c->query("DELETE FROM KhoMatHang WHERE maKho='TP02' AND maMH='SP01'");}
  ck(!q("SELECT maMH FROM KhoMatHang WHERE maKho='TP02' AND maMH='SP01'"),'Đã gỡ ngoại lệ DEV SP01–TP02');
 }
 if($phase==='capacity'){
  $x=makeCase('CAP',12,20);$id=$x['id'];if(yc($id)['trangThai']==='CHO_KIEM_DINH'){qcComplete('CAP',[20]);}
  $positions=q("SELECT v.maVTK,v.sucChua,COALESCE(SUM(t.slTon),0) used FROM ViTriKho v LEFT JOIN TonKho t ON t.maVTK=v.maVTK
   WHERE v.maVTK IN ('M37_TP1_A','M37_TP1_B') GROUP BY v.maVTK,v.sucChua ORDER BY v.maVTK");
  $stock=hashTables(['TonKho','PhanBoNhapKho']);
  try{
   foreach($positions as $v){$s=$c->prepare('UPDATE ViTriKho SET sucChua=? WHERE maVTK=?');$cap=bcadd($v['used'],'5',3);$s->bind_param('ss',$cap,$v['maVTK']);$s->execute();$s->close();}
   $r=allocate('CAP',[allocation('CAP','TP01',20)]);ck($r['status']===422&&$stock===hashTables(['TonKho','PhanBoNhapKho']),'M6 thiếu sức chứa không ghi phân bổ');
  }finally{foreach($positions as $v){$s=$c->prepare('UPDATE ViTriKho SET sucChua=? WHERE maVTK=?');$s->bind_param('ss',$v['sucChua'],$v['maVTK']);$s->execute();$s->close();}}
  // Chỉ tạm tháo đúng một phân công DEV rồi khôi phục; không đổi tài khoản/mật khẩu.
  $s=$c->prepare("DELETE FROM PhanCongKho WHERE maTK='DEV_TK_NVQLK' AND maKho='TP01'");$s->execute();$removed=$s->affected_rows;$s->close();
  try{if($removed!==1){throw new Exception('Phân công nguồn không đúng fixture');}$r=allocate('CAP',[allocation('CAP','TP01',20)]);ck($r['status']===422&&$stock===hashTables(['TonKho','PhanBoNhapKho']),'M6 kho chưa có NVQLK không nhận phân bổ');}
  finally{if($removed===1){$c->query("INSERT INTO PhanCongKho(maTK,maKho) VALUES('DEV_TK_NVQLK','TP01')");}}
  ck(allocate('CAP',[allocation('CAP','TP01',20)])['status']===303,'M6 CAP điều phối sau khôi phục điều kiện');$pb=pbs('CAP')[0];
  $b=hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']);
  $r=preview('NVQLK',$pb,11,'M37_TP1_A',[['pb'=>$pb['maPBN'],'vt'=>'M37_TP1_B','sl'=>'10']]);ck($r['status']===422,'M7 cộng dồn nhiều vị trí để chặn vượt phần');
  $wrong=pbs('E2E')[0];$r=preview('NVQLK',$pb,1,'M37_TP1_A',[['pb'=>$wrong['maPBN'],'vt'=>'M37_TP1_A','sl'=>'1']]);ck($r['status']===422,'M7 chặn dòng/lô của nhóm khác');
  $t=ticket(preview('NVQLK',$pb,10));$c->query("UPDATE ViTriKho SET trangThai='NGUNG_SU_DUNG' WHERE maVTK='M37_TP1_A'");
  try{$r=post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]);ck($r['status']===422&&$b===hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']),'M7 vị trí ngừng sau xem trước được kiểm lại');}
  finally{$c->query("UPDATE ViTriKho SET trangThai='HOAT_DONG' WHERE maVTK='M37_TP1_A'");}
  $t=ticket(preview('NVQLK',$pb,10));$used=q("SELECT COALESCE(SUM(slTon),0) used FROM TonKho WHERE maVTK='M37_TP1_A'")[0]['used'];$newCap=bcadd($used,'5',3);
  $s=$c->prepare("UPDATE ViTriKho SET sucChua=? WHERE maVTK='M37_TP1_A'");$s->bind_param('s',$newCap);$s->execute();$s->close();
  try{$r=post('NVQLK','lap_phieu_nhap','confirm',['ticket'=>$t]);ck($r['status']===422&&$b===hashTables(['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho']),'M7 sức chứa đổi sau xem trước được kiểm lại');}
  finally{$old=$positions[0]['sucChua'];$s=$c->prepare("UPDATE ViTriKho SET sucChua=? WHERE maVTK='M37_TP1_A'");$s->bind_param('s',$old);$s->execute();$s->close();}
 }
 if($phase==='disconnect'){
  // Chỉ KILL đúng kết nối đang xử lý phần DEV đã chỉ định; không ngắt MySQL/server hay phiên khác.
  $key='CAP';if(pbs($key)[0]['slDaNhap']!=='0.000'){
   $key='CONN';$n=2;while(isset($st['cases'][$key])&&pbs($key)&&pbs($key)[0]['slDaNhap']!=='0.000'){$key='CONN'.$n++;}
   if($n>5){throw new Exception('Hết lượng fixture kết nối, không sửa kế hoạch cũ');}
   makeCase($key,12,20);$id=$st['cases'][$key]['id'];
   if(yc($id)['trangThai']==='CHO_KIEM_DINH'){qcComplete($key,[20]);}
   if(yc($id)['trangThai']==='CHO_DIEU_PHOI'){ck(allocate($key,[allocation($key,'TP01',20)])['status']===303,'Fixture mất kết nối mới');}
  }
  $pb=pbs($key)[0];$pid=$pb['maPBN'];$id=$pb['maPYCN'];$t=ticket(preview('NVQLK',$pb,20));
  $names=['TonKho','PhieuNhapKho','ChiTietPhieuNhap','PhanBoNhapKho','PhieuYCNhapKho'];$before=hashTables($names);
  if(q("SELECT IS_USED_LOCK('alphaone_dev_m3m7_disconnect_guard') owner")[0]['owner']!==null){throw new Exception('Advisory lock test đã có chủ, không KILL phiên không rõ nguồn');}
  // Named lock do đúng trigger/maPBN nắm giữ giúp định danh connection, không dò giá trị '?' của prepared SQL.
  $c->query("CREATE TRIGGER m37_disconnect_sleep BEFORE UPDATE ON PhanBoNhapKho FOR EACH ROW BEGIN IF NEW.maPBN='$pid' THEN
   SET @m37_guard=GET_LOCK('alphaone_dev_m3m7_disconnect_guard',0);
   IF @m37_guard<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='M37 guard busy'; END IF;
   DO SLEEP(4); DO RELEASE_LOCK('alphaone_dev_m3m7_disconnect_guard'); END IF; END");
  $cl=$clients['NVQLK'];$mh=curl_multi_init();$killed=false;
  try{
   curl_setopt_array($cl['h'],[CURLOPT_URL=>'http://127.0.0.1:8097/index.php?page=lap_phieu_nhap&action=confirm',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['csrf'=>$cl['csrf'],'ticket'=>$t]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true]);curl_multi_add_handle($mh,$cl['h']);
   do{curl_multi_exec($mh,$running);if($running&&!$killed){
     $owner=q("SELECT IS_USED_LOCK('alphaone_dev_m3m7_disconnect_guard') owner")[0]['owner'];
     if($owner!==null){$rows=q("SELECT ID,DB,STATE,INFO FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND ID=? AND ID<>CONNECTION_ID()",[(string)$owner]);
      foreach($rows as $r){file_put_contents($out.'/disconnect-observed.json',json_encode($r,JSON_PRETTY_PRINT));if($r['DB']==='alphaone_dev_m3m7_20261025'&&strtolower($r['STATE']??'')==='user sleep'){
       file_put_contents($out.'/disconnect-target.json',json_encode(['source'=>$id,'allocation'=>$pid,'connection'=>$r],JSON_PRETTY_PRINT));
       $c->query('KILL CONNECTION '.(int)$r['ID']);$killed=true;break;}}
     }
    }if($running){curl_multi_select($mh,0.05);}}while($running);
   $status=curl_getinfo($cl['h'],CURLINFO_RESPONSE_CODE);curl_multi_remove_handle($mh,$cl['h']);
  }finally{curl_multi_close($mh);$c->query('DROP TRIGGER m37_disconnect_sleep');}
  $after=hashTables($names);file_put_contents($out.'/disconnect-result.json',json_encode(['source'=>$id,'killed'=>$killed,'httpStatus'=>$status,'before'=>$before,'after'=>$after],JSON_PRETTY_PRINT));
  ck($killed&&$status===503&&$before===$after,'M7 mất kết nối sau ghi tồn rollback mọi bảng');
  ck(q("SELECT IS_USED_LOCK('alphaone_dev_m3m7_disconnect_guard') owner")[0]['owner']===null,'Named lock tự giải phóng khi connection mất');
  receipt('NVQLK',$pb,20);ck(yc($id)['trangThai']==='DA_NHAP_KHO','M7 phục hồi nhập sau lỗi kết nối');
 }
 if($phase==='reservation'){
  $x=makeCase('HOLD',8,20);$id=$x['id'];if(yc($id)['trangThai']==='CHO_KIEM_DINH'){qcComplete('HOLD',[20]);}
  $positions=q("SELECT v.maVTK,v.sucChua,COALESCE(SUM(t.slTon),0) used FROM ViTriKho v LEFT JOIN TonKho t ON t.maVTK=v.maVTK WHERE v.maVTK IN ('M37_TP1_A','M37_TP1_B') GROUP BY v.maVTK,v.sucChua ORDER BY v.maVTK");
  $b=hashTables(['TonKho']);
  try{
   foreach($positions as $v){$s=$c->prepare('UPDATE ViTriKho SET sucChua=? WHERE maVTK=?');$cap=bcadd($v['used'],'15',3);$s->bind_param('ss',$cap,$v['maVTK']);$s->execute();$s->close();}
   ck(allocate('HOLD',[allocation('HOLD','TP01',20)])['status']===303&&$b===hashTables(['TonKho']),'M6 giữ chỗ20 trong30 chỗ trống, không tăng tồn');
   $before=hashTables(['TonKho','PhanBoNhapKho','PhieuYCNhapKho']);$r=allocate('RB6',[allocation('RB6','TP01',20)]);
   ck($r['status']===422&&$before===hashTables(['TonKho','PhanBoNhapKho','PhieuYCNhapKho']),'M6 trừ20 giữ chỗ: còn10 nên không nhận thêm20');
   $pb=pbs('HOLD')[0];receipt('NVQLK',$pb,10,'M37_TP1_A',[['pb'=>$pb['maPBN'],'vt'=>'M37_TP1_B','sl'=>'10']]);
   ck(yc($id)['trangThai']==='DA_NHAP_KHO','M7 nhập đúng lượng giữ chỗ, giải phóng phần chờ');
  }finally{foreach($positions as $v){$s=$c->prepare('UPDATE ViTriKho SET sucChua=? WHERE maVTK=?');$s->bind_param('ss',$v['sucChua'],$v['maVTK']);$s->execute();$s->close();}}
 }
 if($phase==='smoke'){
  foreach(['QUAN_DOC'=>'yeu_cau_nhap_thanh_pham&id=YCFA010A9BD41E6D7BA8&khsx=KH_M37_07','QC'=>'kiem_dinh_thanh_pham&id=YCFA010A9BD41E6D7BA8','NVDPK'=>'dieu_phoi_nhap&id='.$st['cases']['MULTI']['id'],'NVQLK'=>'lap_phieu_nhap'] as $role=>$query){
   $r=http($clients[$role],'page='.$query);ck($r['status']===200&&!preg_match('/(?:Fatal error|Warning|Notice):/',$r['body']),'Smoke View hiện tại '.$role);
   if($role==='QUAN_DOC'){ck(str_contains($r['body'],'M37_LO_MANUAL')&&str_contains($r['body'],'KH_M37_07')&&!str_contains($r['body'],'action=draft'),'M4 chọn đúng KHSX/lô và không có quyền sửa QC');}
   if($role==='QC'){ck(str_contains($r['body'],'action=draft')&&str_contains(mb_strtolower($r['body']),'giả định dev'),'M5 dùng chung chi tiết và form QC giả định');}
  }
  $pn=q('SELECT maPN,maKho FROM PhieuNhapKho WHERE maPYCN=? ORDER BY maKho',[$st['cases']['MULTI']['id']]);
  ck(http($clients['NVQLK'],'page=lap_phieu_nhap&id='.$pn[1]['maPN'])['status']===403,'NVQLK TP01 không đọc phiếu nhập TP02 qua URL');
  ck(http($clients['KHO2'],'page=lap_phieu_nhap&id='.$pn[0]['maPN'])['status']===403,'NVQLK TP02 không đọc phiếu nhập TP01 qua URL');
 }
 if($phase==='invariants'){
  $b=q("SELECT p.maPYCN FROM PhieuYCNhapKho p JOIN ChiTietYCNhap ct ON ct.maPYCN=p.maPYCN
   WHERE p.loaiNhap='NHAP_THANH_PHAM' AND p.trangThai<>'CHO_KIEM_DINH' AND (ct.slDat IS NULL OR ct.slLoi IS NULL OR ct.slDat+ct.slLoi<>ct.slYC)");ck(!$b,'SQL bất biến tổng QC');
  $b=q("SELECT pb.maPBN FROM PhanBoNhapKho pb LEFT JOIN ChiTietPhieuNhap ct ON ct.maPBN=pb.maPBN
   LEFT JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN AND pn.trangThai='DA_XAC_NHAN'
   GROUP BY pb.maPBN,pb.slDaNhap HAVING pb.slDaNhap<>COALESCE(SUM(IF(pn.maPN IS NOT NULL,ct.slNhap,0)),0)");ck(!$b,'SQL số đã nhập bằng chứng từ xác nhận');
  $b=q("SELECT t.maLo,t.maVTK,t.slTon FROM TonKho t WHERE t.maLo LIKE 'M37_%' AND t.slTon<>(SELECT COALESCE(SUM(ct.slNhap),0)
   FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN WHERE ct.maLo=t.maLo AND ct.maVTK=t.maVTK AND pn.trangThai='DA_XAC_NHAN')");ck(!$b,'SQL tồn thử bằng tổng nhập xác nhận theo lô/vị trí');
  $b=q("SELECT p.maPYCN FROM PhieuYCNhapKho p WHERE p.trangThai='DA_NHAP_KHO' AND EXISTS(SELECT 1 FROM PhanBoNhapKho pb WHERE pb.maPYCN=p.maPYCN AND pb.slDaNhap<>pb.slDieuPhoi)");ck(!$b,'SQL không hoàn tất nguồn trước các phần');
  $b=q("SELECT maLo,maVTK,COUNT(*) n FROM TonKho GROUP BY maLo,maVTK HAVING COUNT(*)>1");ck(!$b,'SQL không trùng cặp lô/vị trí');
  $b=q("SELECT maPN,COUNT(*) n FROM PhieuNhapKho GROUP BY maPN HAVING COUNT(*)>1");ck(!$b,'SQL không trùng mã phiếu nhập');
  $b=q("SELECT maCTYN,maLo,loaiLoi,moTaLoi,COUNT(*) n FROM HangLoi GROUP BY maCTYN,maLo,loaiLoi,moTaLoi HAVING COUNT(*)>1");ck(!$b,'SQL không hàng lỗi trùng');
  ck(!q('SELECT TRIGGER_NAME FROM information_schema.triggers WHERE TRIGGER_SCHEMA=DATABASE()'),'SQL không trigger test còn sót');
  $st['tonThanhPham']=q("SELECT t.maLo,t.maVTK,t.slTon FROM TonKho t WHERE t.maLo LIKE 'M37_%' ORDER BY t.maLo,t.maVTK");
  ck(count(q("SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'"))===41,'Vẫn 41 bảng');
 }
 file_put_contents($stateFile,json_encode($st,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo 'Phase '.$phase.' xong; tổng '.count($st['results'])." PASS duy nhất.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}finally{foreach($clients as $cl){curl_close($cl['h']);}if($c){$c->close();}}
