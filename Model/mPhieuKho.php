<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/mTPDungChung.php';
class clsMPhieuKho {

    private function layNhomDieuPhoi($conn, $ma, $taiKhoan, $lock = false) {
        $danhSach = truyVanThanhPham($conn, 'SELECT pb.*,ct.maLo,l.maMH FROM PhanBoNhapKho pb JOIN ChiTietYCNhap ct
            ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN JOIN LoHang l ON l.maLo=ct.maLo
            WHERE pb.maNhomDP=? ORDER BY pb.maPBN'.($lock?' FOR UPDATE':''), [$ma]);
        if(!$danhSach || count(array_unique(array_column($danhSach, 'maKho'))) !== 1 || count(array_unique(array_column($danhSach, 'maPYCN'))) !== 1) {
            throw new InvalidArgumentException('Phần điều phối không tồn tại hoặc sai nguồn/kho.');
        }
        kiemTraPhanCongKho($conn, $taiKhoan, $danhSach[0]['maKho']);
        return $danhSach;
    }

    public function layDuLieu($taiKhoan, $ma = '') {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $thamSo = [];
            $dieuKien = '';
            if($taiKhoan['maVT'] !== 'ADMIN') {
                $dieuKien = ' AND EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=pb.maKho AND pc.maTK=?)';
                $thamSo[] = $taiKhoan['maTK'];
            }
            $danhSach = truyVanThanhPham($conn, "SELECT pb.*,ct.maLo,l.maMH,m.tenMH,k.maKHSX FROM PhanBoNhapKho pb
                JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN
                JOIN PhieuYCNhapKho p ON p.maPYCN=pb.maPYCN JOIN ChiTietKHSX k ON k.maCTKHSX=p.maCTKHSX
                JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
                WHERE p.loaiNhap='NHAP_THANH_PHAM' AND pb.trangThai='DA_DIEU_PHOI' AND pb.slDaNhap<pb.slDieuPhoi".$dieuKien.' ORDER BY pb.maNhomDP,pb.maPBN', $thamSo);
            $duLieuNhap = ['dsPhan' => $danhSach, 'nhom' => [], 'phieu' => null, 'phieuNhap' => null, 'dsViTri' => []];
            if($ma !== '') {
                $pn = truyVanThanhPham($conn, "SELECT * FROM PhieuNhapKho WHERE maPN=? AND loaiNhap='NHAP_THANH_PHAM'", [$ma]);
                if($pn) {
                    kiemTraPhanCongKho($conn, $taiKhoan, $pn[0]['maKho']);
                    $duLieuNhap['phieuNhap'] = $pn[0];
                    $duLieuNhap['chiTietNhap'] = truyVanThanhPham($conn, 'SELECT * FROM ChiTietPhieuNhap WHERE maPN=? ORDER BY maCTPN', [$ma]);
                }
                else {
                    $duLieuNhap['nhom'] = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan);
                    $dong = $duLieuNhap['nhom'][0];
                    $duLieuNhap['phieu'] = layPhieuYeuCauThanhPham($conn, $dong['maPYCN'], $taiKhoan);
                    $duLieuNhap['dsViTri'] = tinhSucChuaKho($conn, $dong['maKho'], $dong['maMH'])['viTri'];
                }
            }
            return $duLieuNhap;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function kiemTraNhapKho($conn, $taiKhoan, $ma, $danhSachDong) {
        if(!is_array($danhSachDong) || count($danhSachDong)>100) {
            throw new InvalidArgumentException('Bảng nhập không hợp lệ.');
        }
        $nguon = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan);
        $phieu = layPhieuYeuCauThanhPham($conn, $nguon[0]['maPYCN'], $taiKhoan, true);
        kiemTraNguonKiemDinh($phieu);
        $nhom = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan, true);
        $dongDau = $nhom[0];
        if($phieu['trangThai'] !== 'DA_DIEU_PHOI') {
            throw new InvalidArgumentException('Phiếu không còn được phép nhập.');
        }
        $cauSQL = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
        truyVanThanhPham($conn, $cauSQL, [$dongDau['maKho']]);
        $cap = tinhSucChuaKho($conn, $dongDau['maKho'], $dongDau['maMH']);
        if(bccomp($cap['trong'], $cap['giuCho'], 3)<0) {
            throw new InvalidArgumentException('Sức chứa đã thay đổi, không đủ cho lượng đang giữ chỗ.');
        }
        $phanBoTheoMa = [];
        foreach($nhom as $dong) {
            $phanBoTheoMa[$dong['maPBN']] = $dong;
        }
        $viTriTheoMa = [];
        foreach($cap['viTri'] as $ketQua) {
            $viTriTheoMa[$ketQua['maVTK']] = $ketQua;
        }
        $tongTheoPhanBo = [];
        $tongTheoViTri = [];
        $dongHopLe = [];
        foreach($danhSachDong as $row) {
            if(!is_array($row)) {
                throw new InvalidArgumentException('Dòng nhập sai cấu trúc.');
            }
            if(($row['sl'] ?? '') === '' || ($row['sl'] ?? '') === '0') {
                continue;
            }
            $maPhanBo = kiemTraMaChungTu($row['pb'] ?? '');
            $maViTri = kiemTraMaChungTu($row['vt'] ?? '');
            $soLuong = kiemTraSoLuongBut($row['sl'] ?? '');
            if(!isset($phanBoTheoMa[$maPhanBo]) || $phanBoTheoMa[$maPhanBo]['trangThai'] !== 'DA_DIEU_PHOI') {
                throw new InvalidArgumentException('Phần/lô không thuộc phần được giao hoặc đã hoàn tất.');
            }
            if(!isset($viTriTheoMa[$maViTri])) {
                throw new InvalidArgumentException('Vị trí sai kho/khu hoặc ngừng hoạt động.');
            }
            $tongTheoPhanBo[$maPhanBo] = ($tongTheoPhanBo[$maPhanBo] ?? 0)+$soLuong;
            $tongTheoViTri[$maViTri] = ($tongTheoViTri[$maViTri] ?? 0)+$soLuong;
            $key = $maPhanBo.'|'.$maViTri;
            if(!isset($dongHopLe[$key])) {
                $dongHopLe[$key] = ['pb' => $maPhanBo, 'vt' => $maViTri, 'sl' => 0, 'lo' => $phanBoTheoMa[$maPhanBo]['maLo']];
            }
            $dongHopLe[$key]['sl'] += $soLuong;
        }
        if(!$dongHopLe) {
            throw new InvalidArgumentException('Cần ít nhất một dòng có số thực nhập dương.');
        }
        foreach($tongTheoPhanBo as $maPhanBo => $soLuong) {
            if(bccomp((string)$soLuong, bcsub($phanBoTheoMa[$maPhanBo]['slDieuPhoi'], $phanBoTheoMa[$maPhanBo]['slDaNhap'], 3), 3)>0) {
                throw new InvalidArgumentException('Tổng các vị trí vượt số còn được nhập của đúng phần/lô.');
            }
            $chiTiet = [];
            foreach ($phieu['chiTiet'] as $dongChiTiet) {
                if ($dongChiTiet['maCTYN'] === $phanBoTheoMa[$maPhanBo]['maCTYN']) {
                    $chiTiet[] = $dongChiTiet;
                }
            }
            $all = tinhTongSoLuong(truyVanThanhPham($conn, 'SELECT slDieuPhoi FROM PhanBoNhapKho WHERE maPYCN=? AND maCTYN=? FOR UPDATE', [$phieu['maPYCN'], $phanBoTheoMa[$maPhanBo]['maCTYN']]), 'slDieuPhoi');
            if(!$chiTiet || bccomp($all, $chiTiet[0]['slDat'], 3)>0) {
                throw new InvalidArgumentException('Phân bổ vượt lượng QC đạt.');
            }
        }
        foreach($tongTheoViTri as $maViTri => $soLuong) {
            if(bccomp((string)$soLuong, $viTriTheoMa[$maViTri]['conLai'], 3)>0) {
                throw new InvalidArgumentException('Vị trí không đủ sức chứa.');
            }
        }
        return ['rows' => array_values($dongHopLe), 'sumPB' => $tongTheoPhanBo, 'nhom' => $nhom, 'phieu' => $phieu, 'kho' => $dongDau['maKho']];
    }

    public function xemTruoc($taiKhoan, $duLieuNhap) {
        $ma = kiemTraMaChungTu($duLieuNhap['id'] ?? '');
        $danhSachDong = $duLieuNhap['nhap'] ?? [];
        $ghiChu = kiemTraVanBan($duLieuNhap['ghiChu'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $nguoiThucHien = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $ketQuaXemTruoc = $this->kiemTraNhapKho($conn, $nguoiThucHien, $ma, $danhSachDong);
            mysqli_commit($conn);
            $daBatDau = false;
        }
        catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
        $maXemTruoc = bin2hex(random_bytes(16));
        $_SESSION['tp_nhap'][$maXemTruoc] = ['owner' => $taiKhoan['maTK'], 'id' => $ma, 'rows' => $danhSachDong, 'note' => $ghiChu];
        // Giữ ít phiên xem trước gần nhất, không ghi chứng từ hay tồn kho tại bước này.
        if(count($_SESSION['tp_nhap'])>20) {
            array_shift($_SESSION['tp_nhap']);
        }
        return ['previewNhap' => $ketQuaXemTruoc+['ticket' => $maXemTruoc]];
    }

    public function xacNhan($taiKhoan, $duLieuNhap) {
        $maXemTruoc = $duLieuNhap['ticket'] ?? '';
        if(!is_string($maXemTruoc) || !preg_match('/^[a-f0-9]{32}$/D', $maXemTruoc) || !isset($_SESSION['tp_nhap'][$maXemTruoc])
         || $_SESSION['tp_nhap'][$maXemTruoc]['owner'] !== $taiKhoan['maTK']) {
            throw new DomainException('Bản xem trước không hợp lệ hoặc hết phiên.');
        }
        $banXemTruoc = $_SESSION['tp_nhap'][$maXemTruoc];
        $maPN = 'PN'.strtoupper(substr(hash('sha256', $maXemTruoc), 0, 18));
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            // Kiểm tra chính sách môi trường trước khi bắt đầu ghi.
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $nguoiThucHien = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $phieuDaLuu = truyVanThanhPham($conn, 'SELECT * FROM PhieuNhapKho WHERE maPN=? FOR UPDATE', [$maPN]);
            if($phieuDaLuu) {
                kiemTraPhanCongKho($conn, $nguoiThucHien, $phieuDaLuu[0]['maKho']);
                if($phieuDaLuu[0]['maTKLap'] !== $nguoiThucHien['maTK'] || $phieuDaLuu[0]['trangThai'] !== 'DA_XAC_NHAN') {
                    throw new DomainException('Mã phiếu đã được sử dụng.');
                }
                mysqli_commit($conn);
                $daBatDau = false;
                return $maPN;
            }
            $ketQua = $this->kiemTraNhapKho($conn, $nguoiThucHien, $banXemTruoc['id'], $banXemTruoc['rows']);
            $phieu = $ketQua['phieu'];
            $cauSQL = "INSERT INTO PhieuNhapKho(maPN,ngayNhap,loaiNhap,trangThai,ghiChu,maPYCN,maKho,maTKLap)
                VALUES(?,NOW(),'NHAP_THANH_PHAM','DA_XAC_NHAN',?,?,?,?)";
            truyVanThanhPham($conn, $cauSQL, [$maPN, $banXemTruoc['note'], $phieu['maPYCN'], $ketQua['kho'], $nguoiThucHien['maTK']]);
            foreach($ketQua['rows'] as $dong) {
                $cauSQL = 'INSERT INTO ChiTietPhieuNhap(maCTPN,slNhap,ghiChu,maPN,maLo,maVTK,maHL,maPBN) VALUES(?,?,?, ?,?,?,NULL,?)';
                truyVanThanhPham($conn, $cauSQL,
                [taoMaChungTu('IN'), (string)$dong['sl'], 'Nhập lượng QC đạt theo phần điều phối.', $maPN, $dong['lo'], $dong['vt'], $dong['pb']]);
                $cauSQL = 'INSERT INTO TonKho(maTon,slTon,ngayCN,maLo,maVTK) VALUES(?,?,NOW(),?,?)
                    ON DUPLICATE KEY UPDATE slTon=slTon+VALUES(slTon),ngayCN=NOW()';
                truyVanThanhPham($conn, $cauSQL,
                [taoMaChungTu('TK'), (string)$dong['sl'], $dong['lo'], $dong['vt']]);
            }
            foreach($ketQua['sumPB'] as $maPhanBo => $soLuong) {
                $updated = truyVanThanhPham($conn, "UPDATE PhanBoNhapKho SET slDaNhap=slDaNhap+?,
                    trangThai=IF(slDaNhap=slDieuPhoi,'DA_NHAP_KHO','DA_DIEU_PHOI')
                    WHERE maPBN=? AND maPYCN=? AND slDaNhap+?<=slDieuPhoi AND trangThai='DA_DIEU_PHOI'",
                [(string)$soLuong, $maPhanBo, $phieu['maPYCN'], (string)$soLuong]);
                if($updated !== 1) {
                    throw new InvalidArgumentException('Phần điều phối đã thay đổi; giao dịch được hoàn tác.');
                }
            }
            $con = truyVanThanhPham($conn, 'SELECT maPBN FROM PhanBoNhapKho WHERE maPYCN=? AND slDaNhap<slDieuPhoi FOR UPDATE', [$phieu['maPYCN']]);
            if(!$con) {
                truyVanThanhPham($conn, "UPDATE PhieuYCNhapKho SET trangThai='DA_NHAP_KHO' WHERE maPYCN=?", [$phieu['maPYCN']]);
            }
            mysqli_commit($conn);
            $daBatDau = false;
            return $maPN;
        }
        catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
