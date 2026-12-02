<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMHangHoa
{
    public function xoa($taiKhoan, $maMH)
    {
        $maMH = kiemTraMaChungTu($maMH);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);

            // Khóa mặt hàng và phần thông tin chi tiết trước khi kiểm tra liên kết.
            $stmt = mysqli_prepare($conn, 'SELECT maMH FROM MatHang WHERE maMH=? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 's', $maMH);
            mysqli_stmt_execute($stmt);
            $hang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$hang) {
                throw new InvalidArgumentException('Mặt hàng không tồn tại hoặc đã được xóa.');
            }
            foreach (['SanPham', 'NguyenLieu'] as $bang) {
                $stmt = mysqli_prepare($conn, "SELECT maMH FROM $bang WHERE maMH=? FOR UPDATE");
                mysqli_stmt_bind_param($stmt, 's', $maMH);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                mysqli_stmt_close($stmt);
            }

            // Tồn và giao dịch được lưu theo lô; không xóa lô hoặc chứng từ.
            $stmt = mysqli_prepare($conn, 'SELECT 1 FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo WHERE l.maMH=? AND t.slTon>0 LIMIT 1');
            mysqli_stmt_bind_param($stmt, 's', $maMH);
            mysqli_stmt_execute($stmt);
            $conTon = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($conTon) {
                throw new DomainException('Không thể xóa mặt hàng đang còn tồn kho.');
            }
            $stmt = mysqli_prepare($conn, 'SELECT 1 FROM ChiTietPhieuNhap ct JOIN LoHang l ON l.maLo=ct.maLo WHERE l.maMH=?
                UNION ALL SELECT 1 FROM ChiTietPhieuXuat ct JOIN LoHang l ON l.maLo=ct.maLo WHERE l.maMH=? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'ss', $maMH, $maMH);
            mysqli_stmt_execute($stmt);
            $coGiaoDich = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($coGiaoDich) {
                throw new DomainException('Không thể xóa mặt hàng vì đã phát sinh giao dịch nhập/xuất kho liên quan.');
            }
            $stmt = mysqli_prepare($conn, 'SELECT 1 FROM LoHang WHERE maMH=? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 's', $maMH);
            mysqli_stmt_execute($stmt);
            $coLo = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($coLo) {
                throw new DomainException('Không thể xóa mặt hàng vì vẫn còn các lô hàng liên quan.');
            }

            // Danh sách cố định theo FK hiện hành; không lấy tên bảng/cột từ request.
            $lienKet = [
                ['ChiTietYCXuat', 'maMH', 'phiếu yêu cầu xuất kho'],
                ['KhoMatHang', 'maMH', 'cấu hình mặt hàng tại kho'],
                ['ChiTietBoSungNL', 'maMHNL', 'đơn bổ sung nguyên liệu'],
                ['CungCapNguyenLieu', 'maMHNL', 'danh mục nguyên liệu của nhà cung cấp'],
                ['DinhMucNL', 'maMHNL', 'định mức nguyên liệu (BOM)'],
                ['DinhMucNL', 'maMHSP', 'định mức sản phẩm (BOM)'],
                ['ChiTietDH', 'maMH', 'đơn hàng'],
                ['ChiTietKHSX', 'maMH', 'kế hoạch sản xuất'],
                ['XuongSanPham', 'maMH', 'cấu hình sản phẩm tại xưởng']
            ];
            foreach ($lienKet as $lk) {
                [$bang, $cot, $lyDo] = $lk;
                $stmt = mysqli_prepare($conn, "SELECT 1 FROM $bang WHERE $cot=? LIMIT 1");
                mysqli_stmt_bind_param($stmt, 's', $maMH);
                mysqli_stmt_execute($stmt);
                $coLienKet = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                if ($coLienKet) {
                    throw new DomainException('Không thể xóa mặt hàng vì còn liên kết với ' . $lyDo . '.');
                }
            }

            // Chỉ xóa thông tin của mặt hàng; mọi FK tới dữ liệu khác vẫn được giữ.
            foreach (['SanPham', 'NguyenLieu', 'MatHang'] as $bang) {
                $stmt = mysqli_prepare($conn, "DELETE FROM $bang WHERE maMH=?");
                mysqli_stmt_bind_param($stmt, 's', $maMH);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            return true;
        } catch (Throwable $loi) {
            mysqli_rollback($conn);
            if ($loi instanceof mysqli_sql_exception) {
                if ($loi->getCode() === 1451) {
                    throw new DomainException('Không thể xóa mặt hàng vì còn liên kết dữ liệu được bảo vệ bởi khóa ngoại. Vui lòng tải lại danh sách.');
                }
                throw new DomainException('Không thể thực hiện thao tác xóa. Thông tin mặt hàng được giữ nguyên.');
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function kiemTraDuLieu($duLieu, $choPhepSuaMa = true)
    {
        $ma = kiemTraMaChungTu($duLieu['maMH'] ?? '');
        $ten = kiemTraVanBan($duLieu['tenMH'] ?? '', 150);
        $dvt = kiemTraVanBan($duLieu['dvt'] ?? '', 30);
        $moTa = kiemTraVanBan($duLieu['moTa'] ?? '', 500);
        $loai = (string)($duLieu['loaiHang'] ?? '');
        $trangThai = (string)($duLieu['trangThai'] ?? '');
        $tonToiThieu = (string)($duLieu['slTonToiThieu'] ?? '0');
        if ($ten === '' || $dvt === '') {
            throw new InvalidArgumentException('Tên hàng hóa và đơn vị tính không được để trống.');
        }
        if (!in_array($loai, ['SAN_PHAM', 'NGUYEN_LIEU'], true) || !in_array($trangThai, ['DANG_KINH_DOANH', 'NGUNG_KINH_DOANH'],
        true)) {
            throw new InvalidArgumentException('Loại hàng hóa hoặc trạng thái không hợp lệ.');
        }
        if (!preg_match('/^\d{1,12}(?:\.\d{1,3})?$/D', $tonToiThieu)) {
            throw new InvalidArgumentException('Tồn tối thiểu phải là số không âm, tối đa 3 số thập phân.');
        }
        return [
            'maMH' => $ma,
            'tenMH' => $ten,
            'dvt' => $dvt,
            'moTa' => $moTa,
            'loaiHang' => $loai,
            'trangThai' => $trangThai,
            'slTonToiThieu' => bcadd($tonToiThieu, '0', 3),
            'kieuVo' => kiemTraVanBan($duLieu['kieuVo'] ?? '', 80),
            'loaiDau' => kiemTraVanBan($duLieu['loaiDau'] ?? '', 80),
            'loaiMuc' => kiemTraVanBan($duLieu['loaiMuc'] ?? '', 80),
            'coChe' => kiemTraVanBan($duLieu['coChe'] ?? '', 80),
            'loaiRuot' => kiemTraVanBan($duLieu['loaiRuot'] ?? '', 80),
            'mau' => kiemTraVanBan($duLieu['mau'] ?? '', 80)
        ];
    }

    public function layDuLieu($boLoc, $maChon = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $where = ['1=1'];
            $thamSo = [];
            if ($boLoc['tuKhoa'] !== '') {
                $where[] = '(m.maMH LIKE ? OR m.tenMH LIKE ?)';
                $tuKhoa = '%' . $boLoc['tuKhoa'] . '%';
                $thamSo[] = $tuKhoa;
                $thamSo[] = $tuKhoa;
            }
            if ($boLoc['loaiHang'] === 'SAN_PHAM') {
                $where[] = 'sp.maMH IS NOT NULL';
            } elseif ($boLoc['loaiHang'] === 'NGUYEN_LIEU') {
                $where[] = 'nl.maMH IS NOT NULL';
            }
            if ($boLoc['trangThai'] !== '') {
                $where[] = 'm.trangThai=?';
                $thamSo[] = $boLoc['trangThai'];
            }
            $cauSQL = "SELECT m.*,IF(sp.maMH IS NOT NULL,'SAN_PHAM','NGUYEN_LIEU') loaiHang,
                sp.kieuVo,sp.loaiDau,sp.loaiMuc,sp.coChe,sp.loaiRuot,sp.mau
                FROM MatHang m LEFT JOIN SanPham sp ON sp.maMH=m.maMH
                LEFT JOIN NguyenLieu nl ON nl.maMH=m.maMH
                WHERE " . implode(' AND ',
            $where) . ' ORDER BY m.maMH';
            $thamSoTruyVan1 = $thamSo;
            $stmt = mysqli_prepare($conn, $cauSQL);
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
            $chiTiet = null;
            if ($maChon !== '') {
                foreach ($danhSach as $dong) {
                    if ($dong['maMH'] === $maChon) {
                        $chiTiet = $dong;
                        break;
                    }
                }
                if (!$chiTiet) {
                    $sql = "SELECT m.*,
                        IF(sp.maMH IS NOT NULL,'SAN_PHAM','NGUYEN_LIEU') loaiHang,
                        sp.kieuVo,sp.loaiDau,sp.loaiMuc,sp.coChe,sp.loaiRuot,sp.mau
                        FROM MatHang m LEFT JOIN SanPham sp ON sp.maMH=m.maMH
                        LEFT JOIN NguyenLieu nl ON nl.maMH=m.maMH WHERE m.maMH=?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $maChon);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $dong = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $dong[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $chiTiet = $dong[0] ?? null;
                }
                if (!$chiTiet) {
                    throw new InvalidArgumentException('Hàng hóa không tồn tại.');
                }
            }
            return [
                'dsHangHoa' => $danhSach,
                'chiTiet' => $chiTiet
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function them($taiKhoan, $duLieuNhap)
    {
        $duLieu = $this->kiemTraDuLieu($duLieuNhap);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $sql = 'SELECT maMH FROM MatHang WHERE maMH=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $duLieu['maMH']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan3 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan3[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan3) {
                throw new InvalidArgumentException('Mã hàng hóa đã tồn tại.');
            }
            $sql = 'INSERT INTO MatHang(maMH,tenMH,dvt,moTa,trangThai,slTonToiThieu) VALUES(?,?,?,?,?,?)';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $duLieu['maMH'], $duLieu['tenMH'], $duLieu['dvt'], $duLieu['moTa'],
            $duLieu['trangThai'], $duLieu['slTonToiThieu']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($duLieu['loaiHang'] === 'SAN_PHAM') {
                $sql = 'INSERT INTO SanPham(maMH,kieuVo,loaiDau,loaiMuc,coChe,loaiRuot,mau) VALUES(?,?,?,?,?,?,?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $duLieu['maMH'], $duLieu['kieuVo'], $duLieu['loaiDau'],
                $duLieu['loaiMuc'], $duLieu['coChe'], $duLieu['loaiRuot'], $duLieu['mau']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $sql = 'INSERT INTO NguyenLieu(maMH) VALUES(?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $duLieu['maMH']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            return $duLieu['maMH'];
        } catch (Throwable $loi) {
            mysqli_rollback($conn);
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function capNhat($taiKhoan, $duLieuNhap)
    {
        $duLieu = $this->kiemTraDuLieu($duLieuNhap);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $sql = "SELECT m.maMH,IF(sp.maMH IS NOT NULL,'SAN_PHAM','NGUYEN_LIEU') loaiHang
                FROM MatHang m LEFT JOIN SanPham sp ON sp.maMH=m.maMH WHERE m.maMH=? FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $duLieu['maMH']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $cu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $cu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$cu) {
                throw new InvalidArgumentException('Hàng hóa không tồn tại.');
            }
            if ($cu[0]['loaiHang'] !== $duLieu['loaiHang']) {
                throw new InvalidArgumentException('Không thể đổi loại của hàng hóa đã tạo.');
            }
            $sql = 'UPDATE MatHang SET tenMH=?,dvt=?,moTa=?,trangThai=?,slTonToiThieu=? WHERE maMH=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $duLieu['tenMH'], $duLieu['dvt'], $duLieu['moTa'], $duLieu['trangThai'],
            $duLieu['slTonToiThieu'], $duLieu['maMH']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($duLieu['loaiHang'] === 'SAN_PHAM') {
                $sql = 'UPDATE SanPham SET kieuVo=?,loaiDau=?,loaiMuc=?,coChe=?,loaiRuot=?,mau=? WHERE maMH=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $duLieu['kieuVo'], $duLieu['loaiDau'], $duLieu['loaiMuc'],
                $duLieu['coChe'], $duLieu['loaiRuot'], $duLieu['mau'], $duLieu['maMH']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            return $duLieu['maMH'];
        } catch (Throwable $loi) {
            mysqli_rollback($conn);
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
