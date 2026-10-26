<?php
// Danh sách người dùng đã chốt; không chứa mật khẩu.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
function taiKhoanChinh11()
{
    $rows = [];
    foreach (['ADMIN'=>['admin','ADMIN'], 'GD'=>['giamdoc','GD'], 'NVDPK'=>['dieuphoi','NVDPK'], 'QC'=>['qc','QC']] as $id=>$v) {
        $rows[] = ['maTK'=>$id,'tenDN'=>$v[0],'maVT'=>$v[1],'old'=>'DEV_TK_'.$id];
    }
    for ($i=1; $i<=5; $i++) {
        $k='NL'.sprintf('%02d',$i);$rows[]=['maTK'=>'NVQLK'.$k,'tenDN'=>'quanlykhonl'.$i,'maVT'=>'NVQLK','kho'=>$k];
    }
    $rows[]=['maTK'=>'NVQLKXL01','tenDN'=>'quanlykholoi','maVT'=>'NVQLK','kho'=>'KXL01'];
    for ($i=1; $i<=5; $i++) {
        $k='TP'.sprintf('%02d',$i);$r=['maTK'=>'NVQLK'.$k,'tenDN'=>'quanlykhotp'.$i,'maVT'=>'NVQLK','kho'=>$k];
        if($i===1){$r['old']='DEV_TK_NVQLK';$r['oldLogin']='quanlykho';}$rows[]=$r;
    }
    for ($i=1; $i<=5; $i++) {
        $x='XG'.sprintf('%02d',$i);$r=['maTK'=>'QD'.$x,'tenDN'=>'quandocxg'.$i,'maVT'=>'QUAN_DOC','xuong'=>$x];
        if($i===1){$r['old']='DEV_TK_QUAN_DOC';$r['oldLogin']='quandoc';}$rows[]=$r;
    }
    return $rows;
}
function doiMaChinh11()
{
    return [
      ['KhachHang','maKH','DEV_M2_KH01','KH0001'],
      ['DonHang','maDH','DEV_M2_DH_NODM','DH0001'],
      ['DonHang','maDH','DEV_M2_DH_TC','DH0002'],
      ['DonHang','maDH','DEV_M2_DH_XLSX','DH0003'],
      ['ChiTietDH','maCTDH','DEV_M2_CT_NODM','CTDH0001'],
      ['ChiTietDH','maCTDH','DEV_M2_CT_TC','CTDH0002'],
      ['ChiTietDH','maCTDH','DEV_M2_CT_XLSX','CTDH0003'],
      ['KeHoachSX','maKHSX','DEV_M2_NODM','KHSX0001'],
      ['KeHoachSX','maKHSX','DEV_M2_TC_ADMIN','KHSX0002'],
      ['KeHoachSX','maKHSX','DEV_M2_TC_GD','KHSX0003'],
      ['KeHoachSX','maKHSX','DEV_M2_TC_USER','KHSX0004'],
      ['ChiTietKHSX','maCTKHSX','DEV_M2_C_NODM','CTKHSX0001'],
      ['ChiTietKHSX','maCTKHSX','DEV_M2_C_TC_ADMIN','CTKHSX0002'],
      ['ChiTietKHSX','maCTKHSX','DEV_M2_C_TC_GD','CTKHSX0003'],
      ['ChiTietKHSX','maCTKHSX','DEV_M2_C_TC_USER','CTKHSX0004'],
    ];
}
