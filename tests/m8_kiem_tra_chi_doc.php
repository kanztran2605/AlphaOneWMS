<?php
// M8: chỉ đọc DB; HTTP chỉ GET và POST login/logout, tuyệt đối không gọi thao tác nghiệp vụ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
include_once __DIR__.'/../SQL/seeds/m15_cli.php';
include_once __DIR__.'/../Controller/cPhanQuyen.php';
if(!defined('M8_LIBRARY_ONLY')){
 $a=getopt('',['stage:','output:','credentials:']);$stage=$a['stage']??'before';$out=m15DuongDanRieng($a['output']??'',false);
 if(!is_dir($out)){mkdir($out,0700,true);}$cfg=include __DIR__.'/../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
 $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],'alphaone',$cfg['db_port']);$c->set_charset('utf8mb4');
}
function md($sql,$v=[]){global $c;return m15Doc($c,$sql,$v);}
function check8($v,$name){global $results;if(!$v){throw new Exception('FAIL '.$name);}echo 'PASS '.$name.PHP_EOL;$results[]=$name;}
function snapshot8($db){
 $tables=md("SELECT TABLE_NAME,ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=? AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME",[$db]);$s=[];
 foreach($tables as $t){$n=$t['TABLE_NAME'];if(!preg_match('/^[a-z0-9_]+$/iD',$n)){throw new Exception('Tên bảng không hợp lệ');}
  $rows=md('SELECT * FROM `'.$db.'`.`'.$n.'`');$hash=array_map(fn($r)=>hash('sha256',json_encode($r)),$rows);sort($hash);
  $ddl=md('SHOW CREATE TABLE `'.$db.'`.`'.$n.'`')[0]['Create Table'];
  $s[$n]=['engine'=>$t['ENGINE'],'n'=>count($rows),'data'=>hash('sha256',json_encode($hash)),'schema'=>hash('sha256',$ddl)];
 }return $s;
}
function meta8($db){return [
 'columns'=>md('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME,ORDINAL_POSITION',[$db]),
 'indexes'=>md('SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,INDEX_TYPE FROM information_schema.statistics WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX',[$db]),
 'fk'=>md('SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.key_column_usage k JOIN information_schema.referential_constraints r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.CONSTRAINT_SCHEMA=? ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION',[$db]),
 'checks'=>md("SELECT TABLE_NAME,CONSTRAINT_NAME,CHECK_CLAUSE FROM information_schema.check_constraints WHERE CONSTRAINT_SCHEMA=? ORDER BY TABLE_NAME,CONSTRAINT_NAME",[$db])
 ];}
function req8($h,$page,$post=null){
 curl_setopt_array($h,[CURLOPT_URL=>'http://localhost/AlphaOneWMS/index.php?page='.$page,CURLOPT_HEADER=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20]);
 if($post===null){curl_setopt($h,CURLOPT_HTTPGET,true);}else{if(!in_array($page,['login','logout'],true)){throw new Exception('Chặn POST nghiệp vụ trong M8');}curl_setopt($h,CURLOPT_POST,true);curl_setopt($h,CURLOPT_POSTFIELDS,http_build_query($post));}
 $raw=curl_exec($h);if($raw===false){throw new Exception('Không kết nối website chính');}$n=curl_getinfo($h,CURLINFO_HEADER_SIZE);
 return ['status'=>curl_getinfo($h,CURLINFO_RESPONSE_CODE),'headers'=>substr($raw,0,$n),'body'=>substr($raw,$n)];
}
function token8($html){if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$html,$m)){throw new Exception('Thiếu CSRF');}return $m[1];}
if(defined('M8_LIBRARY_ONLY')){return;}
$results=[];
try{
 check8(md('SELECT DATABASE() d')[0]['d']==='alphaone','đọc đúng alphaone');
 if($stage==='before'){
  if(is_file($out.'/main-before.json')){throw new Exception('Snapshot đã tồn tại, không ghi đè');}
  $main=snapshot8('alphaone');$dev=snapshot8('alphaone_dev_m3m7_20261025');$metaMain=meta8('alphaone');$metaDev=meta8('alphaone_dev_m3m7_20261025');
  file_put_contents($out.'/main-before.json',json_encode($main,JSON_PRETTY_PRINT));file_put_contents($out.'/dev-before.json',json_encode($dev,JSON_PRETTY_PRINT));
  $diff=[];foreach(array_keys($main) as $t){if($main[$t]['schema']!==($dev[$t]['schema']??null)){$diff[]=$t;}}
  $groups=[];foreach($metaMain['fk'] as $r){$groups[$r['TABLE_NAME'].'|'.$r['CONSTRAINT_NAME']][]=$r;}$orphans=[];
  foreach($groups as $key=>$rows){$join=[];$nn=[];foreach($rows as $r){$join[]='p.`'.$r['REFERENCED_COLUMN_NAME'].'`=c.`'.$r['COLUMN_NAME'].'`';$nn[]='c.`'.$r['COLUMN_NAME'].'` IS NOT NULL';}
   $r=$rows[0];$n=md('SELECT COUNT(*) n FROM `'.$r['TABLE_NAME'].'` c LEFT JOIN `'.$r['REFERENCED_TABLE_NAME'].'` p ON '.implode(' AND ',$join).' WHERE '.implode(' AND ',$nn).' AND p.`'.$r['REFERENCED_COLUMN_NAME'].'` IS NULL')[0]['n'];if((int)$n){$orphans[$key]=$n;}
  }
  $duplicates=['maPYCN'=>md('SELECT maPYCN,COUNT(*) n FROM PhieuYCNhapKho GROUP BY maPYCN HAVING COUNT(*)>1'),'maCTPN'=>md('SELECT maCTPN,COUNT(*) n FROM ChiTietPhieuNhap GROUP BY maCTPN HAVING COUNT(*)>1')];
  $r=['server'=>md('SELECT VERSION() version,@@foreign_key_checks fk,@@check_constraint_checks ck')[0],'differentTables'=>$diff,'mainMeta'=>$metaMain,'devMeta'=>$metaDev,'mainFkCount'=>count($groups),'orphans'=>$orphans,'duplicateNewPk'=>$duplicates,
   'counts'=>array_map(fn($t)=>$t['n'],$main),'roleCounts'=>md('SELECT maVT,trangThai,COUNT(*) n FROM TaiKhoan GROUP BY maVT,trangThai'),
   'existingPlans'=>md('SELECT maKHSX,trangThai,ghiChu FROM KeHoachSX ORDER BY maKHSX'),'warehouseAssignments'=>md('SELECT * FROM PhanCongKho ORDER BY maTK,maKho'),'workshopAssignments'=>md('SELECT * FROM PhanCongXuong ORDER BY maTK,maX')];
  file_put_contents($out.'/schema-review.json',json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
  echo json_encode(['tablesMain'=>count($main),'tablesDev'=>count($dev),'differentTables'=>$diff,'mainFk'=>count($groups),'orphans'=>$orphans,'duplicateNewPk'=>$duplicates,'nonempty'=>array_filter($r['counts'])],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
 }elseif($stage==='website'){
  $pw=m15DocMatKhau($a['credentials']??'');$nav=(new clsCPhanQuyen())->layNavigation();$pages=['duyet_ke_hoach','quan_ly_lo_hang','yeu_cau_nhap_thanh_pham','kiem_dinh_thanh_pham','dieu_phoi_nhap','lap_phieu_nhap'];$http=[];
  foreach(m15TaiKhoan() as $role=>$tk){$h=curl_init();curl_setopt($h,CURLOPT_COOKIEFILE,'');try{
   $r=req8($h,'login');$r=req8($h,'login',['csrf'=>token8($r['body']),'tenDN'=>$tk['tenDN'],'matKhau'=>$pw[$role]]);$landing=in_array($role,['GD','ADMIN'],true)?'bao_cao_nxt':'trang_chu';
   check8($r['status']===303&&str_contains($r['headers'],'page='.$landing),'login/chuyển trang '.$role);
   $r=req8($h,$landing);check8($r['status']===200,'trang mặc định '.$role);$csrf=token8($r['body']);
   preg_match_all('/<a class="menu-link[^\"]*"\s+(?:aria-current="page"\s+)?href="index.php\?page=([a-z_]+)&amp;action=view"/',$r['body'],$m);
   $actual=$m[1];$expected=[];foreach($nav as $p=>$v){if(in_array($role,$v['quyen'],true)){$expected[]=$p;}}sort($actual);sort($expected);check8($actual===$expected,'Navigation đúng CSV '.$role);
   foreach($pages as $page){$r=req8($h,$page);$want=in_array($role,$nav[$page]['quyen'],true)?200:403;
    check8($r['status']===$want&&!preg_match('/(?:Fatal error|Warning|Notice):/',$r['body']),$role.' '.$page.' HTTP'.$want);$http[$role][$page]=$r['status'];
   }
   $r=req8($h,'logout',['csrf'=>$csrf]);check8($r['status']===303,'logout '.$role);check8(req8($h,'trang_chu')['status']===302,'hết session '.$role);
  }finally{curl_close($h);}}
  file_put_contents($out.'/website-results.json',json_encode(['pass'=>$results,'http'=>$http],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
 }elseif($stage!=='after'){throw new Exception('Stage không hợp lệ');}
 if($stage!=='before'){
  check8(snapshot8('alphaone')===json_decode(file_get_contents($out.'/main-before.json'),true),'41 bảng alphaone không đổi schema/dữ liệu');
  check8(snapshot8('alphaone_dev_m3m7_20261025')===json_decode(file_get_contents($out.'/dev-before.json'),true),'DEV đã PASS không đổi schema/dữ liệu');
 }
}finally{$c->close();}
