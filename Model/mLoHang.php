<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMLoHang
{
    private function kiemTraDieuKienXoa($conn, $maLo, $khoaDong = false)
    {
        $khoa = $khoaDong ? ' FOR UPDATE' : '';
        $stmt = mysqli_prepare($conn, 'SELECT 1 FROM TonKho WHERE maLo=? AND slTon>0 LIMIT 1' . $khoa);
        mysqli_stmt_bind_param($stmt, 's', $maLo);
        mysqli_stmt_execute($stmt);
        $conTon = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($conTon) {
            throw new DomainException('Lô hàng đang còn tồn kho, không thể xóa.');
        }
        // Bao phủ toàn bộ 6 FK hiện hành; giữ cả lịch sử và phiếu chưa xác nhận.
        $lienKet = [
            ['ChiTietPhieuNhap', 'Lô hàng đã phát sinh ghi nhận nhập kho, không thể xóa.'],
            ['ChiTietPhieuXuat', 'Lô hàng đã phát sinh ghi nhận xuất kho, không thể xóa.'],
            ['ChiTietYCNhap', 'Lô hàng còn liên kết với phiếu yêu cầu nhập kho, không thể xóa.'],
            ['ChiTietKiemKe', 'Lô hàng còn liên kết với phiếu kiểm kê, không thể xóa.'],
            ['HangLoi', 'Lô hàng còn liên kết với dữ liệu hàng lỗi, không thể xóa.'],
            ['TonKho', 'Lô hàng còn bản ghi tồn kho (kể cả số lượng bằng 0), không thể xóa.']
        ];
        foreach ($lienKet as [$bang, $thongBao]) {
            // Tên bảng cố định trong code; mã lô luôn được bind bằng tham số.
            $stmt = mysqli_prepare($conn, "SELECT 1 FROM $bang WHERE maLo=? LIMIT 1" . $khoa);
            mysqli_stmt_bind_param($stmt, 's', $maLo);
            mysqli_stmt_execute($stmt);
            $coLienKet = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($coLienKet) {
                throw new DomainException($thongBao);
            }
        }
    }

    public function layLoChoXoa($maLo)
    {
        $maLo = kiemTraMaChungTu($maLo);
        $lo = $this->layChiTiet($maLo);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            // Trả cả thông tin và lý do bị chặn để người dùng vẫn xem được lô.
            $lo['lyDoChanXoa'] = '';
            try {
                $this->kiemTraDieuKienXoa($conn, $maLo);
            } catch (DomainException $loi) {
                $lo['lyDoChanXoa'] = $loi->getMessage();
            }
            return $lo;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function xoaLoHang($taiKhoan, $maLo)
    {
        $maLo = kiemTraMaChungTu($maLo);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            // Khóa lô ngăn thao tác cập nhật/xóa và việc tạo FK mới đồng thời.
            $stmt = mysqli_prepare($conn, 'SELECT maLo FROM LoHang WHERE maLo=? FOR UPDATE');
            mysqli_stmt_bind_param($stmt, 's', $maLo);
            mysqli_stmt_execute($stmt);
            $lo = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$lo) {
                throw new InvalidArgumentException('Lô hàng không tồn tại hoặc đã được xóa.');
            }
            $this->kiemTraDieuKienXoa($conn, $maLo, true);
            $stmt = mysqli_prepare($conn, 'DELETE FROM LoHang WHERE maLo=?');
            mysqli_stmt_bind_param($stmt, 's', $maLo);
            mysqli_stmt_execute($stmt);
            $soDong = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($soDong !== 1) {
                throw new RuntimeException('Không xóa được đúng một lô hàng.');
            }
            mysqli_commit($conn);
            $daBatDau = false;
            return true;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            if ($loi instanceof mysqli_sql_exception && $loi->getCode() === 1451) {
                throw new DomainException('Lô hàng còn liên kết dữ liệu được bảo vệ bởi khóa ngoại, không thể xóa.');
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function layDanhSach($boLoc = [])
    {
        $boLoc += ['maLo' => '', 'maMH' => '', 'maKho' => '', 'tuNgay' => '', 'denNgay' => ''];
        $trangThai = array_key_exists('trangThai', $boLoc) ? $boLoc['trangThai'] : '';
        if (!is_string($trangThai) || !in_array($trangThai, ['', 'DANG_LUU_KHO', 'DA_XUAT_HET'], true)) {
            throw new InvalidArgumentException('Trạng thái tìm kiếm không hợp lệ. Chỉ chấp nhận Tất cả, Đang lưu kho hoặc Đã xuất hết.');
        }
        foreach (['tuNgay', 'denNgay'] as $cot) {
            $ngay = $boLoc[$cot];
            if ($ngay !== '' && (!is_string($ngay) || !preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $ngay, $phan)
                || !checkdate((int) $phan[2], (int) $phan[3], (int) $phan[1]))) {
                throw new InvalidArgumentException('Định dạng ngày tìm kiếm không hợp lệ.');
            }
        }
        if ($boLoc['tuNgay'] !== '' && $boLoc['denNgay'] !== '' && $boLoc['tuNgay'] > $boLoc['denNgay']) {
            throw new InvalidArgumentException('Ngày bắt đầu không được sau ngày kết thúc.');
        }
        foreach (['maLo', 'maMH', 'maKho'] as $cot) {
            if (!is_string($boLoc[$cot]) || mb_strlen($boLoc[$cot]) > 20) {
                throw new InvalidArgumentException('Mã tìm kiếm tối đa 20 ký tự.');
            }
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $where = ['1=1'];
            $thamSo = [];
            $tuKhoa = trim((string)($boLoc['tuKhoa'] ?? ''));
            if ($tuKhoa !== '') {
                $where[] = '(l.maLo LIKE ? OR l.maMH LIKE ? OR m.tenMH LIKE ? OR l.maKHSX LIKE ?)';
                for ($i = 0; $i < 4; $i++) {
                    $thamSo[] = '%' . $tuKhoa . '%';
                }
            }
            if (in_array($trangThai, ['DANG_LUU_KHO', 'DA_XUAT_HET'], true)) {
                $where[] = 'l.trangThai=?';
                $thamSo[] = $trangThai;
            }
            foreach (['maLo', 'maMH'] as $cot) {
                if ($boLoc[$cot] !== '') {
                    $where[] = "l.$cot LIKE ?";
                    $thamSo[] = '%' . $boLoc[$cot] . '%';
                }
            }
            if ($boLoc['maKho'] !== '') {
                $where[] = '(l.maKhoDuKien=? OR EXISTS (SELECT 1 FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN
                    WHERE ct.maLo=l.maLo AND pn.maKho=? AND pn.trangThai=\'DA_XAC_NHAN\'))';
                $thamSo[] = $boLoc['maKho'];
                $thamSo[] = $boLoc['maKho'];
            }
            if ($boLoc['tuNgay'] !== '' || $boLoc['denNgay'] !== '') {
                $dieuKienNgay = ["ct.maLo=l.maLo", "pn.trangThai='DA_XAC_NHAN'"];
                if ($boLoc['tuNgay'] !== '') {
                    $dieuKienNgay[] = 'pn.ngayNhap>=?';
                    $thamSo[] = $boLoc['tuNgay'] . ' 00:00:00';
                }
                if ($boLoc['denNgay'] !== '') {
                    $dieuKienNgay[] = 'pn.ngayNhap<=?';
                    $thamSo[] = $boLoc['denNgay'] . ' 23:59:59';
                }
                $where[] = 'EXISTS (SELECT 1 FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN WHERE '
                    . implode(' AND ', $dieuKienNgay) . ')';
            }
            $cauSQL = "SELECT l.*,m.tenMH,m.dvt,k.tenKho AS tenKhoDuKien,
                (SELECT MIN(pn.ngayNhap) FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN
                    WHERE ct.maLo=l.maLo AND pn.trangThai='DA_XAC_NHAN') AS ngayNhapDauTien,
                (SELECT GROUP_CONCAT(DISTINCT CONCAT(pn.maKho,' — ',kn.tenKho) ORDER BY pn.maKho SEPARATOR '; ')
                    FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN JOIN Kho kn ON kn.maKho=pn.maKho
                    WHERE ct.maLo=l.maLo AND pn.trangThai='DA_XAC_NHAN') AS khoDaNhap
                FROM LoHang l JOIN MatHang m ON m.maMH=l.maMH
                LEFT JOIN Kho k ON k.maKho=l.maKhoDuKien
                WHERE " . implode(' AND ',
            $where) . ' ORDER BY l.maLo';
            $thamSoTruyVan1 = $thamSo;
            $stmt = mysqli_prepare($conn, $cauSQL);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan1)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan1)), ... $thamSoTruyVan1);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dsLo = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dsLo[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return $dsLo;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function layChiTiet($maLo)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = "SELECT l.*,m.tenMH,m.dvt,k.tenKho AS tenKhoDuKien,
            (SELECT MIN(pn.ngayNhap) FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN
                WHERE ct.maLo=l.maLo AND pn.trangThai='DA_XAC_NHAN') AS ngayNhapDauTien,
            (SELECT GROUP_CONCAT(DISTINCT CONCAT(pn.maKho,' — ',kn.tenKho) ORDER BY pn.maKho SEPARATOR '; ')
                FROM ChiTietPhieuNhap ct JOIN PhieuNhapKho pn ON pn.maPN=ct.maPN JOIN Kho kn ON kn.maKho=pn.maKho
                WHERE ct.maLo=l.maLo AND pn.trangThai='DA_XAC_NHAN') AS khoDaNhap
            FROM LoHang l JOIN MatHang m ON m.maMH=l.maMH
            LEFT JOIN Kho k ON k.maKho=l.maKhoDuKien WHERE l.maLo=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maLo);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($kq);
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        if (!$row) throw new InvalidArgumentException('Lô hàng không tồn tại.');
        return $row;
    }

    public function layDuLieuForm()
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            // Chức năng này chỉ tạo lô thành phẩm. Hàng hóa, lượng và kho đều lấy từ KHSX.
            $cauSQL = "SELECT k.maKHSX,ct.maMH,m.tenMH,m.dvt,SUM(ct.slSX) slSX,
                COALESCE(lo.slDaKhaiBao,0) slDaKhaiBao,
                (SELECT COUNT(*) FROM LoHang l2 WHERE l2.maKHSX=k.maKHSX) soLo,
                khoMacDinh.maKho,kho.tenKho
                FROM KeHoachSX k
                JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
                JOIN SanPham sp ON sp.maMH=ct.maMH
                JOIN MatHang m ON m.maMH=sp.maMH AND m.trangThai='DANG_KINH_DOANH'
                JOIN (
                    SELECT h.maMH,MIN(h.maKho) maKho
                    FROM KhoMatHang h JOIN Kho k ON k.maKho=h.maKho
                    WHERE k.loaiKho='THANH_PHAM' AND k.trangThai='HOAT_DONG'
                    GROUP BY h.maMH
                ) khoMacDinh ON khoMacDinh.maMH=ct.maMH
                JOIN Kho kho ON kho.maKho=khoMacDinh.maKho
                LEFT JOIN (
                    SELECT maKHSX,maMH,SUM(slDuKien) slDaKhaiBao
                    FROM LoHang WHERE maKHSX IS NOT NULL GROUP BY maKHSX,maMH
                ) lo ON lo.maKHSX=k.maKHSX AND lo.maMH=ct.maMH
                WHERE k.trangThai='SAN_SANG_SX'
                GROUP BY k.maKHSX,ct.maMH,m.tenMH,m.dvt,lo.slDaKhaiBao,khoMacDinh.maKho,kho.tenKho
                HAVING SUM(ct.slSX)>COALESCE(lo.slDaKhaiBao,0)
                ORDER BY k.maKHSX,ct.maMH";
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dsKeHoach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dsKeHoach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($dsKeHoach as & $keHoach) {
                $keHoach['slConLai'] = bcsub($keHoach['slSX'], $keHoach['slDaKhaiBao'], 3);
                $keHoach['maLoDeXuat'] = taoMaTuanTu($conn, 'LoHang', 'maLo', 'LHTP', false);
                $keHoach['nguon'] = $keHoach['maKHSX'] . '|' . $keHoach['maMH'];
            }
            unset($keHoach);
            $sql = "SELECT m.maMH,m.tenMH,m.dvt FROM MatHang m JOIN NguyenLieu n ON n.maMH=m.maMH WHERE m.trangThai='DANG_KINH_DOANH' ORDER BY m.maMH";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $nguyenLieu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $nguyenLieu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return [
                'dsKH' => $dsKeHoach,
                'dsNguyenLieu' => $nguyenLieu
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function themLoHang($taiKhoan, $duLieuNhap)
    {
        $nguon = explode('|', (string)($duLieuNhap['nguonKHSX'] ?? ''), 2);
        if (count($nguon) !== 2) {
            throw new InvalidArgumentException('Vui lòng chọn KHSX nguồn.');
        }
        $maKHSX = kiemTraMaChungTu($nguon[0]);
        $maMatHang = kiemTraMaChungTu($nguon[1]);
        $ngayKhaiBao = date('Y-m-d');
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
            $sql = "SELECT COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE()
                AND TABLE_NAME='lohang' AND COLUMN_NAME='slDuKien'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan5 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan5[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan5) {
                throw new InvalidArgumentException('Chưa duyệt patch lưu thông tin khai báo lô; không lưu giả thành công.');
            }
            $sql = "SELECT k.maKHSX,ct.maMH,ct.slSX
                FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
                JOIN SanPham sp ON sp.maMH=ct.maMH JOIN MatHang m ON m.maMH=sp.maMH
                WHERE k.maKHSX=? AND ct.maMH=? AND k.trangThai='SAN_SANG_SX'
                  AND m.trangThai='DANG_KINH_DOANH'
                FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $maKHSX, $maMatHang);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $keHoach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $keHoach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$keHoach) {
                throw new InvalidArgumentException('KHSX nguồn không hợp lệ hoặc chưa sẵn sàng sản xuất.');
            }
            $sql = 'SELECT maLo,maMH,slDuKien FROM LoHang WHERE maKHSX=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $cacLo = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $cacLo[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $soLuongDaKhaiBao = '0.000';
            foreach ($cacLo as $lo) {
                if ($lo['maMH'] === $maMatHang) {
                    $soLuongDaKhaiBao = bcadd($soLuongDaKhaiBao, $lo['slDuKien'], 3);
                }
            }
            $soLuongKeHoach = tinhTongSoLuong($keHoach, 'slSX');
            $soLuong = bcsub($soLuongKeHoach, $soLuongDaKhaiBao, 3);
            if (bccomp($soLuong, '0', 3) <= 0) {
                throw new InvalidArgumentException('KHSX này đã khai báo đủ số lượng lô thành phẩm.');
            }
            $soLuong = (string) kiemTraSoLuongBut($soLuong);
            $sql = "SELECT k.maKho FROM Kho k JOIN KhoMatHang h ON h.maKho=k.maKho
                WHERE h.maMH=? AND k.loaiKho='THANH_PHAM' AND k.trangThai='HOAT_DONG'
                ORDER BY k.maKho LIMIT 1 FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maMatHang);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $kho = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $kho[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$kho) {
                throw new InvalidArgumentException('Sản phẩm chưa có kho thành phẩm phù hợp đang hoạt động.');
            }
            $maKho = $kho[0]['maKho'];
            $maLo = taoMaTuanTu($conn, 'LoHang', 'maLo', 'LHTP');
            $sql = 'SELECT maLo FROM LoHang WHERE maLo=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maLo);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan9 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan9[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan9) {
                throw new InvalidArgumentException('Mã lô tự sinh đã tồn tại. Vui lòng tải lại trang và thử lại.');
            }
            $cauSQL = "INSERT INTO LoHang(maLo,ngaySX,hsd,trangThai,ghiChu,maMH,maKHSX,ngayKhaiBao,slDuKien,maKhoDuKien)
                VALUES(?,NULL,NULL,'DANG_LUU_KHO',?,?,?,?,?,?)";
            $thamSo = [
                $maLo,
                'Lô thành phẩm được tạo tự động từ kế hoạch sản xuất.',
                $maMatHang,
                $maKHSX,
                $ngayKhaiBao,
                $soLuong,
                $maKho
            ];
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_bind_param($stmt, 'sssssss',
                $thamSo[0], $thamSo[1], $thamSo[2], $thamSo[3],
                $thamSo[4], $thamSo[5], $thamSo[6]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            $daBatDau = false;
            return $maLo;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function themLoNguyenLieu($taiKhoan, $data)
    {
        $mh = kiemTraMaChungTu($data['maMH'] ?? '');
        $sl = kiemTraSoLuongDuong($data['soLuong'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = "SELECT m.maMH,m.dvt FROM NguyenLieu n JOIN MatHang m ON m.maMH=n.maMH WHERE n.maMH=? AND m.trangThai='DANG_KINH_DOANH' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $mh);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan11 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan11[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $hang = $duLieuTruyVan11;
            if (!$hang) {
                throw new InvalidArgumentException('Nguyên liệu không hợp lệ.');
            }
            kiemTraSoLuongTheoDonVi($sl, $hang[0]['dvt']);
            $id = taoMaTuanTu($conn, 'LoHang', 'maLo', 'LHNL');
            $sql = "INSERT INTO LoHang(maLo,maMH,trangThai,ngayKhaiBao,slDuKien,ghiChu) VALUES(?,?,'DANG_LUU_KHO',CURRENT_DATE,?,?)";
            $thamSoTruyVan12 = [
                $id,
                $mh,
                $sl,
                kiemTraVanBan($data['ghiChu'] ?? '')
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan12[0], $thamSoTruyVan12[1], $thamSoTruyVan12[2],
            $thamSoTruyVan12[3]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function capNhatLoHang($taiKhoan, $duLieuNhap)
    {
        $maLo = kiemTraMaChungTu($duLieuNhap['maLo'] ?? '');
        $ngaySX = trim((string)($duLieuNhap['ngaySX'] ?? ''));
        $hsd = trim((string)($duLieuNhap['hsd'] ?? ''));
        $trangThai = (string)($duLieuNhap['trangThai'] ?? '');
        $ghiChu = kiemTraVanBan($duLieuNhap['ghiChu'] ?? '');
        foreach ([$ngaySX, $hsd] as $ngay) {
            if ($ngay !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $ngay)) {
                throw new InvalidArgumentException('Ngày sản xuất hoặc hạn sử dụng không hợp lệ.');
            }
        }
        if ($ngaySX !== '' && $hsd !== '' && $hsd < $ngaySX) {
            throw new InvalidArgumentException('Hạn sử dụng không được trước ngày sản xuất.');
        }
        if (!in_array($trangThai, ['DANG_LUU_KHO', 'DA_XUAT_HET'], true)) {
            throw new InvalidArgumentException('Trạng thái lô không hợp lệ.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = 'SELECT maLo FROM LoHang WHERE maLo=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maLo);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan13 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan13[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan13) {
                throw new InvalidArgumentException('Lô hàng không tồn tại.');
            }
            if ($trangThai === 'DA_XUAT_HET') {
                $sql = 'SELECT COALESCE(SUM(slTon),0) tong FROM TonKho WHERE maLo=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maLo);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $ton = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $ton[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if (bccomp($ton[0]['tong'], '0', 3) > 0) {
                    throw new DomainException('Lô vẫn còn tồn kho nên chưa thể chuyển sang Đã xuất hết.');
                }
            }
            $sql = 'UPDATE LoHang SET ngaySX=NULLIF(?,\'\'),hsd=NULLIF(?,\'\'),trangThai=?,ghiChu=? WHERE maLo=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssss', $ngaySX, $hsd, $trangThai, $ghiChu, $maLo);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $maLo;
        } catch (Throwable $loi) {
            mysqli_rollback($conn);
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
