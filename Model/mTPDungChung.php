<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/mKetnoi.php';
include_once __DIR__.'/mChinhSachGhiNghiepVu.php';
// Hàm nhỏ dùng chung cho năm UC cùng chuỗi chứng từ, không phải framework.

function truyVanThanhPham($conn, $cauSQL, $thamSo = []) {
    $cauLenh = mysqli_prepare($conn, $cauSQL);
    try {
        if($thamSo) {
            mysqli_stmt_bind_param($cauLenh, str_repeat('s', count($thamSo)), ...$thamSo);
        }
        mysqli_stmt_execute($cauLenh);
        if (mysqli_stmt_field_count($cauLenh) > 0) {
            $ketQua = mysqli_stmt_get_result($cauLenh);
            return mysqli_fetch_all($ketQua, MYSQLI_ASSOC);
        }
        return mysqli_stmt_affected_rows($cauLenh);
    }
    finally {
        mysqli_stmt_close($cauLenh);
    }
}

function kiemTraSoLuongDuong($giaTri) {
    if(!is_scalar($giaTri) || is_bool($giaTri) || !preg_match('/^\d{1,12}(?:\.\d{1,3})?$/D', (string)$giaTri) || bccomp((string)$giaTri, '0', 3) <= 0) {
        throw new InvalidArgumentException('Số lượng phải dương, tối đa 3 số thập phân.');
    }
    return bcadd((string)$giaTri, '0', 3);
}

function kiemTraMaChungTu($giaTri) {
    if(!is_string($giaTri) || !preg_match('/^[a-zA-Z0-9_-]{1,20}$/D', $giaTri)) {
        throw new InvalidArgumentException('Mã không hợp lệ.');
    }
    return strtoupper($giaTri);
}

function kiemTraSoLuongBut($giaTri, $choPhepKhong = false) {
    if(!is_scalar($giaTri) || is_bool($giaTri) || !preg_match('/^\d{1,9}(?:\.0{1,3})?$/D', (string)$giaTri)) {
        throw new InvalidArgumentException('Số lượng phải là số nguyên không âm, tối đa 999999999.');
    }
    $tong = (int)$giaTri;
    if(!$choPhepKhong && $tong === 0) {
        throw new InvalidArgumentException('Số lượng phải lớn hơn 0.');
    }
    return $tong;
}

function kiemTraVanBan($giaTri, $gioiHan = 500) {
    if(!is_string($giaTri) || mb_strlen(trim($giaTri))>$gioiHan) {
        throw new InvalidArgumentException('Văn bản vượt giới hạn.');
    }
    return trim($giaTri);
}

function taoMaChungTu($tienTo) {
    return $tienTo.strtoupper(bin2hex(random_bytes(9)));
}

function tinhTongSoLuong($danhSachDong, $tenCot) {
    $tong = '0';
    foreach($danhSachDong as $dong) {
        $tong = bcadd($tong, $dong[$tenCot] ?? '0', 3);
    }
    return $tong;
}

function kiemTraQuyenThanhPham($conn, $taiKhoan, $vaiTro) {
    $dong = truyVanThanhPham($conn, "SELECT t.maTK,t.maVT FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT
        WHERE t.maTK=? AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'", [$taiKhoan['maTK']]);
    if(!$dong || !in_array($dong[0]['maVT'], array_merge($vaiTro, ['ADMIN']), true)) {
        throw new DomainException('Không có quyền thực hiện thao tác.');
    }
    return $dong[0];
}

function kiemTraPhanCongXuong($conn, $taiKhoan, $maXuong) {
    if($taiKhoan['maVT'] === 'ADMIN') {
        return;
    }
    if(!truyVanThanhPham($conn, "SELECT p.maX FROM PhanCongXuong p JOIN Xuong x ON x.maX=p.maX
        WHERE p.maTK=? AND p.maX=? AND x.trangThai='HOAT_DONG'", [$taiKhoan['maTK'], $maXuong])) {
        throw new DomainException('Xưởng ngoài phân công.');
    }
}

function kiemTraPhanCongKho($conn, $taiKhoan, $maKho) {
    if($taiKhoan['maVT'] === 'ADMIN') {
        return;
    }
    if(!truyVanThanhPham($conn, 'SELECT maKho FROM PhanCongKho WHERE maTK=? AND maKho=?', [$taiKhoan['maTK'], $maKho])) {
        throw new DomainException('Kho ngoài phân công.');
    }
}

function layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan, $khoaDong = false) {
    $dong = truyVanThanhPham($conn, "SELECT p.*,ct.maKHSX,ct.maMH,ct.maX,ct.slSX,k.maDH,k.trangThai AS trangThaiKHSX,
        m.tenMH,m.dvt,x.tenX,t.tenDN AS nguoiLap,q.tenDN AS nguoiQC
        FROM PhieuYCNhapKho p JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX
        JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX JOIN MatHang m ON m.maMH=ct.maMH
        JOIN Xuong x ON x.maX=ct.maX JOIN TaiKhoan t ON t.maTK=p.maTKLap
        LEFT JOIN TaiKhoan q ON q.maTK=p.maTKQC
        WHERE p.maPYCN=? AND p.loaiNhap='NHAP_THANH_PHAM'".($khoaDong?' FOR UPDATE':''), [$ma]);
    if(!$dong) {
        throw new InvalidArgumentException('Phiếu không tồn tại hoặc thiếu nguồn truy vết.');
    }
    $phieu = $dong[0];
    if($taiKhoan['maVT'] === 'QUAN_DOC') {
        kiemTraPhanCongXuong($conn, $taiKhoan, $phieu['maX']);
    }
    $phieu['chiTiet'] = truyVanThanhPham($conn, 'SELECT ct.*,l.maMH,l.maKHSX FROM ChiTietYCNhap ct JOIN LoHang l ON l.maLo=ct.maLo
        WHERE ct.maPYCN=? ORDER BY ct.maCTYN'.($khoaDong?' FOR UPDATE':''), [$ma]);
    if(!$phieu['chiTiet']) {
        throw new InvalidArgumentException('Phiếu chưa có chi tiết.');
    }
    foreach($phieu['chiTiet'] as $chiTiet) {
        if($chiTiet['maMH'] !== $phieu['maMH'] || $chiTiet['maKHSX'] !== $phieu['maKHSX']) {
            throw new InvalidArgumentException('Lô sai nội dung sản xuất.');
        }
    }
    return $phieu;
}

function tinhSucChuaKho($conn, $kho, $maMH) {
    // Chuẩn sức chứa thành phẩm bút: chỉ vị trí được khai báo TP_BUT (đơn vị bút).
    // Đọc có khóa để thấy dữ liệu mới nhất sau khi chờ phiên nhập/điều phối khác.
    $cauSQL = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
    truyVanThanhPham($conn, $cauSQL, [$kho]);
    if(!truyVanThanhPham($conn, "SELECT k.maKho FROM Kho k JOIN KhoMatHang h ON h.maKho=k.maKho JOIN MatHang m ON m.maMH=h.maMH
        WHERE k.maKho=? AND h.maMH=? AND m.dvt='Bút'
        AND k.loaiKho='THANH_PHAM' AND k.trangThai='HOAT_DONG'", [$kho, $maMH])) {
        throw new InvalidArgumentException('Kho sai loại, ngừng hoạt động hoặc không được lưu mặt hàng.');
    }
    if(!truyVanThanhPham($conn, "SELECT p.maTK FROM PhanCongKho p JOIN TaiKhoan t ON t.maTK=p.maTK JOIN VaiTro v ON v.maVT=t.maVT
        WHERE p.maKho=? AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'", [$kho])) {
        throw new InvalidArgumentException('Kho chưa có NVQLK đang hoạt động.');
    }
    $danhSachViTri = truyVanThanhPham($conn, "SELECT v.* FROM ViTriKho v WHERE v.maKho=? AND v.trangThai='HOAT_DONG'
        AND v.khuVuc='TP_BUT' AND v.sucChua IS NOT NULL ORDER BY v.maVTK FOR UPDATE", [$kho]);
    $ton = truyVanThanhPham($conn, "SELECT t.*,m.dvt,k.loaiKho FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK
        JOIN Kho k ON k.maKho=v.maKho JOIN LoHang l ON l.maLo=t.maLo JOIN MatHang m ON m.maMH=l.maMH
        WHERE v.maKho=? AND v.khuVuc='TP_BUT' FOR UPDATE", [$kho]);
    $daDungTheoViTri = [];
    foreach($ton as $tonKho) {
        if(bccomp($tonKho['slTon'], '0', 3)>0 && $tonKho['dvt'] !== 'Bút') {
            throw new InvalidArgumentException('Vị trí chứa hàng khác đơn vị; chưa thể quy đổi sức chứa bút.');
        }
        $daDungTheoViTri[$tonKho['maVTK']] = bcadd($daDungTheoViTri[$tonKho['maVTK']] ?? '0', $tonKho['slTon'], 3);
    }
    $trong = '0';
    foreach($danhSachViTri as &$viTri) {
        $viTri['daDung'] = $daDungTheoViTri[$viTri['maVTK']] ?? '0';
        $viTri['conLai'] = bcsub($viTri['sucChua'], $viTri['daDung'], 3);
        if(bccomp($viTri['conLai'], '0', 3)<0) {
            throw new InvalidArgumentException('Vị trí đã vượt sức chứa.');
        }
        $trong = bcadd($trong, $viTri['conLai'], 3);
    }
    unset($viTri);
    $phanChoNhap = truyVanThanhPham($conn, "SELECT pb.slDieuPhoi,pb.slDaNhap,m.dvt FROM PhanBoNhapKho pb
        JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN
        JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
        WHERE pb.maKho=? AND pb.trangThai='DA_DIEU_PHOI' FOR UPDATE", [$kho]);
    $giuCho = '0';
    foreach($phanChoNhap as $dong) {
        if($dong['dvt'] !== 'Bút') {
            throw new InvalidArgumentException('Phần chờ có đơn vị khác, không cộng chung sức chứa.');
        }
        $giuCho = bcadd($giuCho, bcsub($dong['slDieuPhoi'], $dong['slDaNhap'], 3), 3);
    }
    return ['viTri' => $danhSachViTri, 'trong' => $trong, 'giuCho' => $giuCho, 'khaDung' => bcsub($trong, $giuCho, 3)];
}

function kiemTraNguonKiemDinh($phieu) {
    $ketQuaQC = json_decode($phieu['qcDuLieu'] ?? '', true);
    if($phieu['trangThaiKHSX'] !== 'SAN_SANG_SX' || !$phieu['maTKQC'] || !$phieu['ngayKD'] || !is_array($ketQuaQC) || empty($ketQuaQC['hoanTat']) || empty($ketQuaQC['tieuChi']['approved'])) {
        throw new InvalidArgumentException('Thiếu kết quả QC hoàn tất/truy vết hoặc nguồn KHSX không còn hợp lệ.');
    }
    $tongTheoChiTiet = [];
    foreach($ketQuaQC['nhom'] ?? [] as $nhom) {
        if(!in_array($nhom['loai'] ?? '', ['DAT', 'LOI'], true)) {
            throw new InvalidArgumentException('Nhóm QC sai phân loại.');
        }
        $tongTheoChiTiet[$nhom['ct']][$nhom['loai']] = ($tongTheoChiTiet[$nhom['ct']][$nhom['loai']] ?? 0)+kiemTraSoLuongBut($nhom['sl']);
        foreach($ketQuaQC['tieuChi']['criteria'] as $tieuChi) {
            $danhGia = $nhom['checks'][$tieuChi['ma']] ?? '';
            if(!in_array($danhGia, ['DAT', 'LOI'], true) || ($nhom['loai'] === 'DAT' && $danhGia !== 'DAT')) {
                throw new InvalidArgumentException('Kết quả tiêu chí QC không hợp lệ.');
            }
        }
    }
    foreach($phieu['chiTiet'] as $chiTiet) {
        if($chiTiet['slDat'] === null || $chiTiet['slLoi'] === null || kiemTraSoLuongBut($chiTiet['slDat'], true)+kiemTraSoLuongBut($chiTiet['slLoi'], true) !== kiemTraSoLuongBut($chiTiet['slYC'])
         || !in_array($chiTiet['ketQuaKD'], ['DAT_TOAN_BO', 'DAT_MOT_PHAN', 'KHONG_DAT'], true)) {
            throw new InvalidArgumentException('Số lượng/kết quả QC không hợp lệ.');
        }
        if(($tongTheoChiTiet[$chiTiet['maCTYN']]['DAT'] ?? 0) !== kiemTraSoLuongBut($chiTiet['slDat'], true) || ($tongTheoChiTiet[$chiTiet['maCTYN']]['LOI'] ?? 0) !== kiemTraSoLuongBut($chiTiet['slLoi'], true)) {
            throw new InvalidArgumentException('Nhóm QC không khớp lượng đã hoàn tất.');
        }
    }
    return $ketQuaQC;
}

function doiChieuHangLoi($conn, $phieu) {
    $ketQuaQC = kiemTraNguonKiemDinh($phieu);
    $chiTietTheoMa = [];
    foreach($phieu['chiTiet'] as $chiTiet) {
        $chiTietTheoMa[$chiTiet['maCTYN']] = $chiTiet;
    }
    foreach($ketQuaQC['nhom'] as $i => $nhom) {
        if($nhom['loai'] !== 'LOI') {
            continue;
        }
        if(!isset($chiTietTheoMa[$nhom['ct']]) || empty($nhom['maLoi']) || empty($nhom['moTa'])) {
            throw new InvalidArgumentException('Thiếu truy vết nhóm hàng lỗi.');
        }
        $ma = 'HL'.strtoupper(substr(hash('sha256', $phieu['maPYCN'].'|'.$nhom['ct'].'|'.$i), 0, 18));
        $dong = truyVanThanhPham($conn, 'SELECT * FROM HangLoi WHERE maHL=? FOR UPDATE', [$ma]);
        if($dong) {
            if($dong[0]['maCTYN'] !== $nhom['ct'] || $dong[0]['maLo'] !== $chiTietTheoMa[$nhom['ct']]['maLo'] || bccomp($dong[0]['slLoi'], (string)$nhom['sl'], 3) !== 0) {
                throw new InvalidArgumentException('Hàng lỗi không khớp nguồn QC.');
            }
        }
        else {
            truyVanThanhPham($conn, "INSERT INTO HangLoi(maHL,slLoi,loaiLoi,moTaLoi,ngayPH,trangThai,maCTYN,maLo)
            VALUES(?,?,?,?,CURRENT_DATE,'CHO_XU_LY',?,?)", [$ma, (string)$nhom['sl'], $nhom['maLoi'], $nhom['moTa'], $nhom['ct'], $chiTietTheoMa[$nhom['ct']]['maLo']]);
        }
    }
    foreach($chiTietTheoMa as $chiTiet) {
        $tong = truyVanThanhPham($conn, 'SELECT COALESCE(SUM(slLoi),0) n FROM HangLoi WHERE maCTYN=? AND maLo=?', [$chiTiet['maCTYN'], $chiTiet['maLo']])[0]['n'];
        if(bccomp($tong, $chiTiet['slLoi'], 3) !== 0) {
            throw new InvalidArgumentException('Tổng hàng lỗi không khớp QC; không cộng thêm để che sai lệch.');
        }
    }
}
