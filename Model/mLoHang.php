<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/mTPDungChung.php';
class clsMLoHang {

    public function layDuLieu($taiKhoan, $id = '') {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $cauSQL = 'SELECT l.*,m.tenMH,m.dvt FROM LoHang l JOIN MatHang m ON m.maMH=l.maMH ORDER BY l.maLo';
            $dsLo = truyVanThanhPham($conn, $cauSQL);

            $cauSQL = "SELECT m.maMH,m.tenMH,m.dvt,CASE WHEN s.maMH IS NULL THEN 0 ELSE 1 END laTP
                FROM MatHang m LEFT JOIN SanPham s ON s.maMH=m.maMH WHERE m.trangThai='DANG_KINH_DOANH' ORDER BY m.maMH";
            $dsHang = truyVanThanhPham($conn, $cauSQL);

            $cauSQL = "SELECT maKho,tenKho,loaiKho FROM Kho WHERE trangThai='HOAT_DONG' ORDER BY maKho";
            $dsKho = truyVanThanhPham($conn, $cauSQL);

            $cauSQL = "SELECT k.maKHSX,ct.maMH,SUM(ct.slSX) slSX FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
                WHERE k.trangThai='SAN_SANG_SX' GROUP BY k.maKHSX,ct.maMH ORDER BY k.maKHSX";
            $dsKeHoach = truyVanThanhPham($conn, $cauSQL);

            return ['dsLo' => $dsLo, 'dsHang' => $dsHang, 'dsKho' => $dsKho, 'dsKH' => $dsKeHoach];
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function themLoHang($taiKhoan, $duLieuNhap) {
        $maLo = kiemTraMaChungTu($duLieuNhap['maLo'] ?? '');
        $maMatHang = kiemTraMaChungTu($duLieuNhap['maMH'] ?? '');
        $maKho = kiemTraMaChungTu($duLieuNhap['maKho'] ?? '');
        $maKHSX = ($duLieuNhap['maKHSX'] ?? '') === ''?null:kiemTraMaChungTu($duLieuNhap['maKHSX']);
        $soLuong = kiemTraSoLuongDuong($duLieuNhap['soLuong'] ?? '');
        $ngayKhaiBao = kiemTraVanBan($duLieuNhap['ngayNhap'] ?? '', 10);
        $ngayHopLe = DateTime::createFromFormat('!Y-m-d', $ngayKhaiBao);
        if(!$ngayHopLe || $ngayHopLe->format('Y-m-d') !== $ngayKhaiBao || $ngayKhaiBao>date('Y-m-d')) {
            throw new InvalidArgumentException('Ngày khai báo không hợp lệ hoặc sau hiện tại.');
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
            $taiKhoan = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            if(!truyVanThanhPham($conn, "SELECT COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE()
                AND TABLE_NAME='lohang' AND COLUMN_NAME='slDuKien'")) {
                throw new InvalidArgumentException('Chưa duyệt patch lưu thông tin khai báo lô; không lưu giả thành công.');
            }
            if(truyVanThanhPham($conn, 'SELECT maLo FROM LoHang WHERE maLo=? FOR UPDATE', [$maLo])) {
                throw new InvalidArgumentException('Mã lô đã tồn tại.');
            }
            $matHang = truyVanThanhPham($conn, "SELECT m.maMH,s.maMH laTP FROM MatHang m LEFT JOIN SanPham s ON s.maMH=m.maMH
                WHERE m.maMH=? AND m.trangThai='DANG_KINH_DOANH' FOR UPDATE", [$maMatHang]);
            if(!$matHang) {
                throw new InvalidArgumentException('Hàng hóa không tồn tại hoặc ngừng kinh doanh.');
            }
            $loaiKho = $matHang[0]['laTP']?'THANH_PHAM':'NGUYEN_LIEU';
            if(!truyVanThanhPham($conn, "SELECT k.maKho FROM Kho k JOIN KhoMatHang h ON h.maKho=k.maKho
                WHERE k.maKho=? AND h.maMH=? AND k.loaiKho=? AND k.trangThai='HOAT_DONG' FOR UPDATE", [$maKho, $maMatHang, $loaiKho])) {
                throw new InvalidArgumentException('Kho không phù hợp mặt hàng/loại kho hoặc ngừng hoạt động.');
            }
            if($matHang[0]['laTP']) {
                $soBut = kiemTraSoLuongBut($soLuong);
                if(!$maKHSX) {
                    throw new InvalidArgumentException('Lô thành phẩm cần KHSX nguồn.');
                }
                $keHoach = truyVanThanhPham($conn, "SELECT maKHSX FROM KeHoachSX WHERE maKHSX=? AND trangThai='SAN_SANG_SX' FOR UPDATE", [$maKHSX]);
                $soLuongKeHoach = tinhTongSoLuong(truyVanThanhPham($conn, 'SELECT slSX FROM ChiTietKHSX WHERE maKHSX=? AND maMH=? FOR UPDATE', [$maKHSX, $maMatHang]), 'slSX');
                $soLuongDaKhaiBao = tinhTongSoLuong(truyVanThanhPham($conn, 'SELECT slDuKien FROM LoHang WHERE maKHSX=? AND maMH=? FOR UPDATE', [$maKHSX, $maMatHang]), 'slDuKien');
                if(!$keHoach || bccomp(bcadd($soLuongDaKhaiBao, (string)$soBut, 3), $soLuongKeHoach, 3)>0) {
                    throw new InvalidArgumentException('KHSX/sản phẩm sai nguồn hoặc lượng khai báo lô vượt nội dung sản xuất.');
                }
            }
            elseif($maKHSX !== null) {
                throw new InvalidArgumentException('Lô nguyên liệu không gán KHSX thành phẩm.');
            }
            $cauSQL = "INSERT INTO LoHang(maLo,ngaySX,hsd,trangThai,ghiChu,maMH,maKHSX,ngayKhaiBao,slDuKien,maKhoDuKien)
                VALUES(?,NULL,NULL,'DANG_LUU_KHO',?,?,?,?,?,?)";
            $thamSo = [$maLo, 'Khai báo nhận dạng/dự kiến; chưa phải nhập kho thực tế.',
                $maMatHang, $maKHSX, $ngayKhaiBao, $soLuong, $maKho];
            truyVanThanhPham($conn, $cauSQL, $thamSo);
            mysqli_commit($conn);
            $daBatDau = false;
            return $maLo;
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
