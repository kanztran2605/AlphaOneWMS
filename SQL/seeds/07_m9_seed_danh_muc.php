<?php
// M9: chỉ seed danh mục có nguồn trên DEV riêng; không thay account/role/schema/tồn/chứng từ.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('M8_LIBRARY_ONLY',true);include __DIR__.'/../../tests/m8_kiem_tra_chi_doc.php';
function req9($v,$s){if(!$v){throw new RuntimeException($s);}}
$c=null;$tx=false;
try{
 $a=getopt('',['database:','apply','rollback-test','backup:','output:']);$db=$a['database']??'alphaone_dev_m9_catalog_20261025';
 req9($db==='alphaone_dev_m9_catalog_20261025','M9 không cho phép ghi database khác DEV riêng, kể cả alphaone');
 req9(!(isset($a['apply'])&&isset($a['rollback-test'])),'Chọn apply hoặc rollback-test');$write=isset($a['apply'])||isset($a['rollback-test']);
 $out=m15DuongDanRieng($a['output']??'',false);
 if($write){$backup=m15DuongDanRieng($a['backup']??'');req9(filesize($backup)>10000&&str_contains(file_get_contents($backup,false,null,0,4096),'Database: '.$db),'Cần backup đúng DEV trước seed');}
 $file=__DIR__.'/data/07_m9_catalog.json';$data=json_decode(file_get_contents($file),true,64,JSON_THROW_ON_ERROR);
 $docs=glob(__DIR__.'/../../docs/reference/Kho - *.docx');req9(count($docs)===1&&hash_file('sha256',$docs[0])===$data['source']['sha256'],'Nguồn DOCX đã thay đổi, phải đọc lại');
 $sql=file_get_contents(__DIR__.'/07_m9_seed_danh_muc.sql');req9(str_contains($sql,'-- JSON SHA256: '.hash_file('sha256',$file)),'SQL và JSON không cùng phiên bản');
 $expected=['MatHang'=>47,'SanPham'=>15,'NguyenLieu'=>32,'KhoMatHang'=>47,'XuongSanPham'=>15];foreach($expected as $t=>$n){req9(count($data['rows'][$t])===$n,'Sai số danh mục '.$t);}
 $cfg=include __DIR__.'/../../config.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
 $c=new mysqli($cfg['db_host'],$cfg['db_user'],$cfg['db_password'],$db,$cfg['db_port']);$c->set_charset('utf8mb4');req9(md('SELECT DATABASE() d')[0]['d']===$db,'Sai DB thực tế');
 $schema=meta8($db);req9($schema===json_decode(file_get_contents($out.'/main-meta.json'),true),'Schema không đúng M8 đã kiểm tra');
 $before=snapshot8($db);req9(count($before)===41,'Không đủ41 bảng');$flags=md('SELECT @@foreign_key_checks fk,@@check_constraint_checks ck')[0];req9((int)$flags['fk']===1&&(int)$flags['ck']===1,'FK/CHECK phải bật');
 if($write){$c->begin_transaction();$tx=true;}
 $keys=['MatHang'=>['maMH'],'SanPham'=>['maMH'],'NguyenLieu'=>['maMH'],'KhoMatHang'=>['maKho','maMH'],'XuongSanPham'=>['maX','maMH']];$old=[];$missing=[];
 foreach($data['rows'] as $t=>$rows){$missing[$t]=0;foreach($rows as $r){$params=[];$where=[];foreach($keys[$t] as $k){$where[]='`'.$k.'`=?';$params[]=$r[$k];}
   $found=md('SELECT * FROM `'.$t.'` WHERE '.implode(' AND ',$where).($write?' FOR UPDATE':''),$params);
   if(!$found){$missing[$t]++;continue;}$old[$t][]=$found[0];
   foreach($r as $k=>$v){if($t==='MatHang'&&in_array($k,['moTa','trangThai'],true)){continue;}req9($found[0][$k]===$v,'Xung đột nguồn '.$t.'/'.implode('|',$params).'/'.$k.'; không ghi đè');}
 }}
 foreach(['KhoMatHang'=>'maKho','XuongSanPham'=>'maX'] as $t=>$parent){$byProduct=[];foreach($data['rows'][$t] as $r){$byProduct[$r['maMH']][]=$r[$parent];}
  foreach(md('SELECT * FROM `'.$t.'`') as $r){if(isset($byProduct[$r['maMH']])){req9(in_array($r[$parent],$byProduct[$r['maMH']],true),'Quan hệ hiện có sai tài liệu; không tự đổi '.$t.'/'.$r['maMH']);}}
 }
 foreach(['NL01','NL02','NL03','NL04','NL05','TP01','TP02','TP03','TP04','TP05','KXL01'] as $k){req9(count(md('SELECT maKho FROM Kho WHERE maKho=?',[$k]))===1,'Thiếu kho nguồn '.$k);}
 foreach(['XG01','XG02','XG03','XG04','XG05'] as $x){req9(count(md('SELECT maX FROM Xuong WHERE maX=?',[$x]))===1,'Thiếu xưởng nguồn '.$x);}
 echo json_encode(['database'=>$db,'missing'=>$missing,'mode'=>$write?(isset($a['rollback-test'])?'ROLLBACK_TEST':'APPLY'):'DRY_RUN'],JSON_UNESCAPED_UNICODE).PHP_EOL;
 if(!$write){exit;}
 $c->query('SET @M9_SEED_ALLOWED=1');$affected=0;$n=0;
 foreach(explode(';',preg_replace('/^\s*--[^\r\n]*/m','',$sql)) as $stmt){$stmt=trim($stmt);if($stmt===''){continue;}
  req9((bool)preg_match('/^INSERT INTO `(MatHang|SanPham|NguyenLieu|KhoMatHang|XuongSanPham)`\s/',$stmt),'Câu lệnh ngoài danh mục');
  req9(str_contains($stmt,"DATABASE()='alphaone_dev_m9_catalog_20261025'"),'Thiếu chốt DB');$c->query($stmt);$affected+=$c->affected_rows;$n++;
 }
 req9($n===156&&$affected===array_sum($missing),'Số dòng thực ghi không khớp preflight');
 $after=snapshot8($db);req9(meta8($db)===$schema,'Không được thay schema');
 req9($affected!==0||$after===$before,'Seed lần hai phải giữ nguyên hash41 bảng');
 foreach($after as $t=>$v){if(!in_array($t,array_map('strtolower',array_keys($keys)),true)){req9($v===$before[$t],'Đã đổi bảng ngoài danh mục '.$t);}}
 foreach($old as $t=>$rows){foreach($rows as $r){$where=[];$params=[];foreach($keys[$t] as $k){$where[]='`'.$k.'`=?';$params[]=$r[$k];}req9(md('SELECT * FROM `'.$t.'` WHERE '.implode(' AND ',$where),$params)[0]===$r,'Đã thay bản ghi cũ '.$t);}}
 if(isset($a['rollback-test'])){$c->rollback();$tx=false;req9(snapshot8($db)===$before,'Rollback seed không khôi phục toàn bộ');echo 'PASS rollback '.$affected.' dòng, không lưu phần nào'.PHP_EOL;}
 else{$c->commit();$tx=false;echo 'PASS COMMIT '.$affected.' dòng mới; giữ schema/tài khoản/phân công/tồn'.PHP_EOL;}
 $record=['affected'=>$affected,'statementCount'=>$n,'missing'=>$missing,'rollback'=>isset($a['rollback-test']),'schemaUnchanged'=>true,'protectedTablesUnchanged'=>true];
 file_put_contents($out.'/seed-'.(isset($a['rollback-test'])?'rollback':($affected?'first':'second')).'.json',json_encode($record,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}catch(Throwable $e){if($c&&$tx){$c->rollback();}fwrite(STDERR,'BLOCKED: '.$e->getMessage().PHP_EOL);exit(1);}finally{if($c){$c->close();}}
