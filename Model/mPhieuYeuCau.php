<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMPhieuYeuCau
{
    public function layDuLieu($taiKhoan, $ma = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            if ($taiKhoan['maVT'] === 'ADMIN') {
                $dieuKien = '';
            } else {
                $dieuKien = ' AND EXISTS(SELECT 1 FROM PhanCongXuong pc WHERE pc.maX=ct.maX AND pc.maTK=?)';
            }
            if ($taiKhoan['maVT'] === 'ADMIN') {
                $thamSo = [];
            } else {
                $thamSo = [$taiKhoan['maTK']];
            }
            $sql = "SELECT ct.*,k.maDH,k.ngayBD,k.ngayHT,m.tenMH,x.tenX,
                COALESCE((SELECT SUM(y.slYC) FROM ChiTietYCNhap y JOIN PhieuYCNhapKho p ON p.maPYCN=y.maPYCN
                    WHERE p.maCTKHSX=ct.maCTKHSX AND p.loaiNhap='NHAP_THANH_PHAM'),0) daYC
                FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX JOIN MatHang m ON m.maMH=ct.maMH
                JOIN Xuong x ON x.maX=ct.maX WHERE k.trangThai='SAN_SANG_SX' AND x.trangThai='HOAT_DONG'" . $dieuKien . ' ORDER BY k.maKHSX,ct.maCTKHSX';
            $thamSoTruyVan1 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan1)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan1)), ... $thamSoTruyVan1);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $danhSach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $danhSach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = "SELECT p.maPYCN,p.trangThai,p.ngayLap,ct.maKHSX,ct.maX FROM PhieuYCNhapKho p
                JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX WHERE p.loaiNhap='NHAP_THANH_PHAM'" . $dieuKien . ' ORDER BY p.ngayLap DESC,p.maPYCN';
            $thamSoTruyVan2 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan2)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan2)), ... $thamSoTruyVan2);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $phieu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $phieu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = "SELECT DISTINCT l.* FROM LoHang l JOIN SanPham s ON s.maMH=l.maMH
                JOIN ChiTietKHSX ct ON ct.maKHSX=l.maKHSX AND ct.maMH=l.maMH
                WHERE l.trangThai='DANG_LUU_KHO'" . $dieuKien . ' ORDER BY l.maLo';
            $thamSoTruyVan3 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan3)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan3)), ... $thamSoTruyVan3);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $lots = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $lots[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return [
                'dsNoiDung' => $danhSach,
                'dsPhieu' => $phieu,
                'dsLo' => $lots,
                'phieu' => $ma !== '' ? layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan) : null
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function lapPhieuYeuCau($taiKhoan, $duLieuNhap)
    {
        $chiTiet = kiemTraMaChungTu($duLieuNhap['maCTKHSX'] ?? '');
        $lo = kiemTraMaChungTu($duLieuNhap['maLo'] ?? '');
        $soLuong = kiemTraSoLuongBut($duLieuNhap['slYC'] ?? '');
        if (($duLieuNhap['xacNhanHoanThanh'] ?? '') !== '1') {
            throw new InvalidArgumentException('Cần Quản đốc xác nhận lượng đã thực tế hoàn thành để bàn giao.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            // Kiểm tra chính sách môi trường trước khi bắt đầu ghi.
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $taiKhoan = kiemTraQuyenThanhPham($conn, $taiKhoan, ['QUAN_DOC']);
            $sql = "SELECT ct.*,k.trangThai FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
                JOIN Xuong x ON x.maX=ct.maX WHERE ct.maCTKHSX=? AND x.trangThai='HOAT_DONG' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $chiTiet);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dong = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dong[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$dong || $dong[0]['trangThai'] !== 'SAN_SANG_SX') {
                throw new InvalidArgumentException('Nội dung sản xuất không còn phù hợp.');
            }
            $dong = $dong[0];
            kiemTraPhanCongXuong($conn, $taiKhoan, $dong['maX']);
            $sql = 'SELECT * FROM LoHang WHERE maLo=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $lo);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $lot = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $lot[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$lot || $lot[0]['maMH'] !== $dong['maMH'] || $lot[0]['maKHSX'] !== $dong['maKHSX'] || $lot[0]['trangThai'] !== 'DANG_LUU_KHO') {
                throw new InvalidArgumentException('Lô không phù hợp sản phẩm/KHSX.');
            }
            if (!isset($lot[0]['slDuKien'])) {
                throw new InvalidArgumentException('Lô chưa có lượng khai báo được duyệt; không suy đoán giới hạn lô.');
            }
            $sql = "SELECT y.slYC FROM ChiTietYCNhap y JOIN PhieuYCNhapKho p ON p.maPYCN=y.maPYCN
                WHERE p.maCTKHSX=? AND p.loaiNhap='NHAP_THANH_PHAM' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $chiTiet);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan6 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan6[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $da = tinhTongSoLuong($duLieuTruyVan6, 'slYC');
            $sql = "SELECT y.slYC FROM ChiTietYCNhap y JOIN PhieuYCNhapKho p ON p.maPYCN=y.maPYCN
                WHERE y.maLo=? AND p.loaiNhap='NHAP_THANH_PHAM' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $lo);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan7 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan7[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $daLo = tinhTongSoLuong($duLieuTruyVan7, 'slYC');
            if (bccomp(bcadd($da, (string) $soLuong, 3), $dong['slSX'], 3) > 0 || bccomp(bcadd($daLo, (string) $soLuong,
            3), $lot[0]['slDuKien'], 3) > 0) {
                throw new InvalidArgumentException('Số lượng vượt phần kế hoạch/lô chưa được yêu cầu.');
            }
            $ma = taoMaTuanTu($conn, 'PhieuYCNhapKho', 'maPYCN', 'YCNTP');
            $cauSQL = "INSERT INTO PhieuYCNhapKho(maPYCN,ngayLap,loaiNhap,trangThai,ghiChu,maCTKHSX,maPYCNguon,maTKLap)
                VALUES(?,CURRENT_DATE,'NHAP_THANH_PHAM','CHO_KIEM_DINH',?,?,NULL,?)";
            $thamSoTruyVan8 = [
                $ma,
                'Quản đốc xác nhận đã hoàn thành và bàn giao ' . $soLuong . ' bút.',
                $chiTiet,
                $taiKhoan['maTK']
            ];
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan8[0], $thamSoTruyVan8[1], $thamSoTruyVan8[2], $thamSoTruyVan8[3]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $cauSQL = "INSERT INTO ChiTietYCNhap(maCTYN,slYC,slDat,slLoi,ketQuaKD,maPYCN,maLo)
                VALUES(?,?,NULL,NULL,'CHUA_KIEM_DINH',?,?)";
            $thamSoTruyVan9 = [
                taoMaChungTu('YN'),
                (string) $soLuong,
                $ma,
                $lo
            ];
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan9[0], $thamSoTruyVan9[1], $thamSoTruyVan9[2], $thamSoTruyVan9[3]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            $daBatDau = false;
            return $ma;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
