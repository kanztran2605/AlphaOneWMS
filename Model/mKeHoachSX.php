<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
include_once __DIR__ . '/mChinhSachGhiNghiepVu.php';
include_once __DIR__ . '/mExcelKHSX.php';
include_once __DIR__ . '/mDungChungKho.php';
class clsMKeHoachSX
{
    private $coCotNguoiXuLy = null;
    public function daCoNguoiXuLy()
    {
        if ($this->coCotNguoiXuLy === null) {
            $p = new clsKetnoi();
            $conn = $p->moketnoi();
            try {
                $sql = "SELECT COLUMN_NAME FROM information_schema.columns
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kehoachsx' AND COLUMN_NAME='maTKXL'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan1 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan1[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            } finally {
                $p->dongketnoi($conn);
            }
            $this->coCotNguoiXuLy = (bool) $duLieuTruyVan1;
        }
        return $this->coCotNguoiXuLy;
    }

    private function kiemTraNguoiXuLy($conn, $maTK, $canLuuNguoiXuLy = true)
    {
        if ($canLuuNguoiXuLy && !$this->daCoNguoiXuLy()) {
            throw new clsLoiKHSX('Chức năng xử lý kế hoạch hiện chưa sẵn sàng. Vui lòng liên hệ quản trị viên.');
        }
        $sql = "SELECT t.maTK FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT
            WHERE t.maTK=? AND t.maVT IN ('GD','ADMIN') AND t.trangThai='HOAT_DONG'
              AND v.trangThai='HOAT_DONG' LOCK IN SHARE MODE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maTK);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $taiKhoan = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $taiKhoan[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$taiKhoan) {
            throw new clsLoiKHSX('Người xử lý không có quyền hoặc đã ngừng hoạt động.');
        }
    }

    public function layDanhSach($boLoc = [])
    {
        if ($this->daCoNguoiXuLy()) {
            $join = 'LEFT JOIN TaiKhoan t ON t.maTK=k.maTKXL';
        } else {
            $join = 'LEFT JOIN TaiKhoan t ON 1=0';
        }
        $where = [];
        $thamSo = [];
        if (($boLoc['trangThai'] ?? '') !== '') {
            $where[] = 'k.trangThai=?';
            $thamSo[] = $boLoc['trangThai'];
        }
        if (($boLoc['tuKhoa'] ?? '') !== '') {
            $where[] = '(k.maKHSX LIKE ? OR k.maDH LIKE ? OR kh.tenKH LIKE ?)';
            $tim = '%' . $boLoc['tuKhoa'] . '%';
            array_push($thamSo, $tim, $tim, $tim);
        }
        if ($where) {
            $dieuKien = ' WHERE ' . implode(' AND ', $where);
        } else {
            $dieuKien = '';
        }
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $sql = "SELECT k.maKHSX,k.ngayLap,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,
            k.maDH,d.hanGiao,kh.tenKH,t.tenDN AS nguoiXuLy,COUNT(ct.maCTKHSX) AS soDong,
            COALESCE(SUM(ct.slSX),0) AS tongSLSX
            FROM KeHoachSX k JOIN DonHang d ON d.maDH=k.maDH JOIN KhachHang kh ON kh.maKH=d.maKH
            LEFT JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
            $join
            $dieuKien
            GROUP BY k.maKHSX,k.ngayLap,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,k.maDH,d.hanGiao,kh.tenKH,t.tenDN
            ORDER BY CASE k.trangThai WHEN 'CHO_DUYET' THEN 0 ELSE 1 END,k.ngayLap DESC,k.maKHSX";
            $thamSoTruyVan3 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan3)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan3)), ... $thamSoTruyVan3);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan3 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan3[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        } finally {
            $p->dongketnoi($conn);
        }
        return $duLieuTruyVan3;
    }

    public function layThongBaoKetQua($taiKhoan)
    {
        // Thông báo trong ứng dụng lấy từ kết quả đã COMMIT, không cần tạo bảng mới.
        $dieuKien = '';
        $params = [];
        if ($taiKhoan['maVT'] === 'QUAN_DOC') {
            $dieuKien = " AND EXISTS (SELECT 1 FROM ChiTietKHSX ct JOIN PhanCongXuong pc ON pc.maX=ct.maX
                JOIN Xuong x ON x.maX=ct.maX WHERE ct.maKHSX=k.maKHSX AND pc.maTK=? AND x.trangThai='HOAT_DONG')";
            $params[] = $taiKhoan['maTK'];
        } elseif (!in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true)) {
            throw new clsLoiKHSX('Không có quyền đọc kết quả kế hoạch tại trang này.');
        }
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $sql = "SELECT k.maKHSX,k.maDH,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,k.lyDoTC
            FROM KeHoachSX k WHERE k.trangThai IN ('SAN_SANG_SX','CHO_BO_SUNG_NL','HOAN_THANH','TU_CHOI')" . $dieuKien . '
            ORDER BY k.tgXL DESC,k.maKHSX';
            $thamSoTruyVan4 = $params;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan4)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan4)), ... $thamSoTruyVan4);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan4 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan4[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        } finally {
            $p->dongketnoi($conn);
        }
        return $duLieuTruyVan4;
    }

    public function layChiTiet($maKHSX)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            if ($this->daCoNguoiXuLy()) {
                $join = 'LEFT JOIN TaiKhoan t ON t.maTK=k.maTKXL';
            } else {
                $join = 'LEFT JOIN TaiKhoan t ON 1=0';
            }
            $sql = 'SELECT k.*,d.ngayDat,d.hanGiao,d.trangThai AS trangThaiDH,
                d.ghiChu AS tenDonHang,
                kh.maKH,kh.tenKH,kh.sdt,kh.diaChi,t.tenDN AS nguoiXuLy
                FROM KeHoachSX k JOIN DonHang d ON d.maDH=k.maDH
                JOIN KhachHang kh ON kh.maKH=d.maKH ' . $join . '
                WHERE k.maKHSX=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $ds = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $ds[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$ds) {
                throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
            }
            $keHoach = $ds[0];
            $sql = 'SELECT ct.maCTKHSX,ct.maMH,m.tenMH,m.dvt,ct.slSX,ct.ghiChu,
                x.maX,x.tenX,COALESCE(SUM(dh.slDat),0) AS slDat
                FROM ChiTietKHSX ct JOIN MatHang m ON m.maMH=ct.maMH JOIN Xuong x ON x.maX=ct.maX
                LEFT JOIN ChiTietDH dh ON dh.maDH=? AND dh.maMH=ct.maMH
                WHERE ct.maKHSX=?
                GROUP BY ct.maCTKHSX,ct.maMH,m.tenMH,m.dvt,ct.slSX,ct.ghiChu,x.maX,x.tenX
                ORDER BY ct.maCTKHSX';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $keHoach['maDH'], $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan6 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan6[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $keHoach['chiTiet'] = $duLieuTruyVan6;
            $keHoach['nguyenLieu'] = $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
            $sql = 'SELECT ct.maCTKHSX,ct.maMH AS maMHSP,dm.maMHNL,dm.slCan
                FROM ChiTietKHSX ct JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
                WHERE ct.maKHSX=? ORDER BY ct.maCTKHSX,dm.maMHNL';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan7 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan7[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $keHoach['dinhMuc'] = $duLieuTruyVan7;
            $sql = 'SELECT d.maDBS,d.trangThai,c.maMHNL,c.slCan,c.slTon,c.slThieu
                FROM DonBoSungNL d JOIN ChiTietBoSungNL c ON c.maDBS=d.maDBS WHERE d.maKHSX=?
                ORDER BY d.maDBS,c.maMHNL';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan8 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan8[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $keHoach['boSung'] = $duLieuTruyVan8;
            $sql = 'SELECT ct.maMH,m.tenMH FROM ChiTietKHSX ct
                JOIN MatHang m ON m.maMH=ct.maMH LEFT JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
                WHERE ct.maKHSX=? GROUP BY ct.maMH,m.tenMH HAVING COUNT(dm.maDM)=0';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan9 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan9[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $keHoach['thieuDinhMuc'] = $duLieuTruyVan9;
            return $keHoach;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function layNoiDungTheoPhamVi($taiKhoan, $ma)
    {
        $where = '';
        $params = [$ma];
        if ($taiKhoan['maVT'] === 'QUAN_DOC') {
            $where = ' AND EXISTS(SELECT 1 FROM PhanCongXuong pc WHERE pc.maX=ct.maX AND pc.maTK=?)';
            $params[] = $taiKhoan['maTK'];
        }
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $sql = 'SELECT ct.*,m.tenMH,m.dvt,x.tenX FROM ChiTietKHSX ct JOIN MatHang m ON m.maMH=ct.maMH JOIN Xuong x ON x.maX=ct.maX WHERE ct.maKHSX=?' . $where . ' ORDER BY ct.maCTKHSX';
            $thamSoTruyVan10 = $params;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan10)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan10)), ... $thamSoTruyVan10);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan10 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan10[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        } finally {
            $p->dongketnoi($conn);
        }
        $noiDung = $duLieuTruyVan10;
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $sql = 'SELECT ct.maCTKHSX,ct.maMH,dm.maMHNL,m.tenMH,m.dvt,dm.slCan,CEILING(ct.slSX*dm.slCan*1000)/1000 slCanSX FROM ChiTietKHSX ct JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH JOIN MatHang m ON m.maMH=dm.maMHNL WHERE ct.maKHSX=?' . $where . ' ORDER BY ct.maCTKHSX,dm.maMHNL';
            $thamSoTruyVan11 = $params;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan11)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan11)), ... $thamSoTruyVan11);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan11 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan11[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        } finally {
            $p->dongketnoi($conn);
        }
        $dinhMuc = $duLieuTruyVan11;
        return [
            'noiDung' => $noiDung,
            'dinhMuc' => $dinhMuc
        ];
    }

    private function tinhNhuCauBangKetNoi($conn, $maKHSX)
    {
        // Gom nhu cầu, tồn hợp lệ và lượng chờ xuất trong một truy vấn.
        // Cách này tránh phát sinh thêm hai truy vấn cho từng nguyên liệu của kế hoạch.
        $sql = "SELECT nc.maMHNL,nc.tenMH,nc.dvt,nc.slCan,
            GREATEST(COALESCE(t.slTon,0)-COALESCE(x.slChoXuat,0),0) AS slTon
            FROM (
                SELECT dm.maMHNL,m.tenMH,m.dvt,
                    CEILING(SUM(ct.slSX*dm.slCan)*1000)/1000 AS slCan
                FROM ChiTietKHSX ct
                JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
                JOIN NguyenLieu nl ON nl.maMH=dm.maMHNL
                JOIN MatHang m ON m.maMH=nl.maMH
                WHERE ct.maKHSX=?
                GROUP BY dm.maMHNL,m.tenMH,m.dvt
            ) nc
            LEFT JOIN (
                SELECT l.maMH,SUM(tk.slTon) AS slTon
                FROM TonKho tk
                JOIN LoHang l ON l.maLo=tk.maLo
                JOIN ViTriKho v ON v.maVTK=tk.maVTK
                JOIN Kho k ON k.maKho=v.maKho
                WHERE l.trangThai='DANG_LUU_KHO'
                  AND (l.hsd IS NULL OR l.hsd>=CURRENT_DATE)
                  AND v.trangThai='HOAT_DONG'
                  AND k.trangThai='HOAT_DONG'
                  AND k.loaiKho='NGUYEN_LIEU'
                GROUP BY l.maMH
            ) t ON t.maMH=nc.maMHNL
            LEFT JOIN (
                SELECT ct.maMH,SUM(pb.slDieuPhoi-pb.slDaXuat) AS slChoXuat
                FROM PhanBoXuatKho pb
                JOIN ChiTietYCXuat ct ON ct.maCTYX=pb.maCTYX
                WHERE pb.trangThai='DA_DIEU_PHOI'
                GROUP BY ct.maMH
            ) x ON x.maMH=nc.maMHNL
            ORDER BY nc.maMHNL";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKHSX);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $ds[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        foreach ($ds as & $dong) {
            $dong['slCan'] = bcadd($dong['slCan'], '0', 3);
            $dong['slTon'] = bcadd($dong['slTon'], '0', 3);
            $thieu = bcsub($dong['slCan'], $dong['slTon'], 3);
            if (bccomp($thieu, '0', 3) > 0) {
                $dong['slThieu'] = $thieu;
            } else {
                $dong['slThieu'] = '0.000';
            }
        }
        unset($dong);
        return $ds;
    }

    public function tinhNhuCau($maKHSX)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            return $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
    // Chỉ gọi trong transaction xác nhận nhập nguyên liệu, sau khi đã tăng tồn thực tế.

    public function capNhatSauNhapNguyenLieu($conn, $maKHSX)
    {
        $sql = 'SELECT trangThai FROM KeHoachSX WHERE maKHSX=? FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKHSX);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $ds[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$ds || $ds[0]['trangThai'] !== 'CHO_BO_SUNG_NL') {
            return;
        }
        $can = $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
        if (!$can) {
            throw new clsLoiKHSX('Không tính được nguyên liệu cho kế hoạch nguồn.');
        }
        foreach ($can as $nl) {
            if (bccomp($nl['slThieu'], '0', 3) > 0) {
                return;
            }
        }
        $sql = "UPDATE KeHoachSX SET trangThai='SAN_SANG_SX' WHERE maKHSX=? AND trangThai='CHO_BO_SUNG_NL'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKHSX);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    public function layTienDoSanXuat($taiKhoan, $maKHSX = '', $maChiTiet = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $laAdmin = $taiKhoan['maVT'] === 'ADMIN';
            $dieuKienQuyen = '';
            $thamSoQuyen = [];
            if (!$laAdmin) {
                $dieuKienQuyen = ' AND EXISTS(SELECT 1 FROM PhanCongXuong pc
                    WHERE pc.maTK=? AND pc.maX=ct.maX)';
                $thamSoQuyen[] = $taiKhoan['maTK'];
            }
            $sqlDanhSach = "SELECT k.maKHSX,k.maDH,k.ngayBD,k.ngayHT,k.trangThai,
                COUNT(ct.maCTKHSX) soNoiDung,GROUP_CONCAT(DISTINCT x.maX ORDER BY x.maX SEPARATOR ', ') dsXuong
                FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
                JOIN Xuong x ON x.maX=ct.maX AND x.trangThai='HOAT_DONG'
                WHERE k.trangThai IN ('SAN_SANG_SX','CHO_BO_SUNG_NL','HOAN_THANH')$dieuKienQuyen
                GROUP BY k.maKHSX,k.maDH,k.ngayBD,k.ngayHT,k.trangThai
                ORDER BY k.ngayBD DESC,k.maKHSX";
            $thamSoTruyVan15 = $thamSoQuyen;
            $stmt = mysqli_prepare($conn, $sqlDanhSach);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan15)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan15)), ... $thamSoTruyVan15);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dsKeHoach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dsKeHoach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ketQua = [
                'dsKeHoach' => $dsKeHoach,
                'keHoach' => null,
                'dsNoiDung' => [],
                'noiDung' => null
            ];
            if ($maKHSX === '') {
                return $ketQua;
            }
            $thamSo = [$maKHSX];
            if (!$laAdmin) {
                $thamSo[] = $taiKhoan['maTK'];
            }
            $sql = "SELECT DISTINCT k.maKHSX,k.maDH,k.ngayBD,k.ngayHT,k.trangThai
                FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
                JOIN Xuong x ON x.maX=ct.maX AND x.trangThai='HOAT_DONG'
                WHERE k.maKHSX=? AND k.trangThai IN ('SAN_SANG_SX','CHO_BO_SUNG_NL','HOAN_THANH')$dieuKienQuyen";
            $thamSoTruyVan16 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan16)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan16)), ... $thamSoTruyVan16);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $keHoach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $keHoach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$keHoach) {
                throw new OutOfBoundsException('Kế hoạch ngoài phạm vi xưởng phụ trách.');
            }
            $ketQua['keHoach'] = $keHoach[0];
            $thamSo = [$maKHSX];
            if (!$laAdmin) {
                $thamSo[] = $taiKhoan['maTK'];
            }
            $sql = "SELECT ct.maCTKHSX,ct.maKHSX,ct.maMH,m.tenMH,m.dvt,
                ct.slSX,ct.maX,x.tenX,COALESCE(SUM(y.slYC),0) slDaHT,
                COUNT(y.maCTYN) soDong,COUNT(DISTINCT CONCAT(p.maPYCN,'|',y.maCTYN)) soDongKhacNhau
                FROM ChiTietKHSX ct JOIN MatHang m ON m.maMH=ct.maMH
                JOIN Xuong x ON x.maX=ct.maX AND x.trangThai='HOAT_DONG'
                LEFT JOIN PhieuYCNhapKho p ON p.maCTKHSX=ct.maCTKHSX
                    AND p.loaiNhap='NHAP_THANH_PHAM'
                    AND p.trangThai IN ('CHO_KIEM_DINH','CHO_DIEU_PHOI','DA_DIEU_PHOI','KHONG_CO_HANG_DAT','DA_NHAP_KHO')
                LEFT JOIN ChiTietYCNhap y ON y.maPYCN=p.maPYCN
                WHERE ct.maKHSX=?$dieuKienQuyen
                GROUP BY ct.maCTKHSX,ct.maKHSX,ct.maMH,m.tenMH,m.dvt,ct.slSX,ct.maX,x.tenX
                ORDER BY ct.maCTKHSX";
            $thamSoTruyVan17 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan17)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan17)), ... $thamSoTruyVan17);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $noiDung = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $noiDung[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($noiDung as & $dong) {
                $dong['slSX'] = bcadd($dong['slSX'], '0', 3);
                $dong['slDaHT'] = bcadd($dong['slDaHT'], '0', 3);
                if (bccomp($dong['slSX'], '0', 3) <= 0 || bccomp($dong['slDaHT'], '0', 3) < 0 || bccomp($dong['slDaHT'],
                $dong['slSX'], 3) > 0 || (int) $dong['soDong'] !== (int) $dong['soDongKhacNhau']) {
                    throw new UnexpectedValueException('Số lượng sản xuất không hợp lệ.');
                }
                $dong['slConLai'] = bcsub($dong['slSX'], $dong['slDaHT'], 3);
                $dong['tienDo'] = round((float) bcdiv(bcmul($dong['slDaHT'], '100', 6), $dong['slSX'], 4), 2);
                $dong['coGhiNhan'] = (int) $dong['soDong'] > 0;
            }
            unset($dong);
            $ketQua['dsNoiDung'] = $noiDung;
            if ($maChiTiet !== '') {
                foreach ($noiDung as $dong) {
                    if ($dong['maCTKHSX'] === $maChiTiet) {
                        $ketQua['noiDung'] = $dong;
                        break;
                    }
                }
                if (!$ketQua['noiDung']) {
                    throw new OutOfBoundsException('Nội dung ngoài phạm vi xưởng phụ trách.');
                }
            }
            return $ketQua;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function taoMa($tienTo, $nguon)
    {
        return $tienTo . strtoupper(substr(hash('sha256', $nguon), 0, 20 - strlen($tienTo)));
    }

    public function duyet($maKHSX, $maTK)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK);
            $sql = 'SELECT * FROM KeHoachSX WHERE maKHSX=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $ds = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $ds[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$ds) {
                throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
            }
            if ($ds[0]['trangThai'] !== 'CHO_DUYET') {
                throw new clsLoiKHSX('Kế hoạch sản xuất đã được xử lý hoặc trạng thái đã thay đổi. Vui lòng tải lại dữ liệu.');
            }
            $sql = 'SELECT maCTKHSX,maMH,maX,slSX FROM ChiTietKHSX
                WHERE maKHSX=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $chiTiet = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $chiTiet[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$chiTiet) {
                throw new clsLoiKHSX('Kế hoạch chưa có chi tiết sản xuất.');
            }
            $nguon = [];
            foreach ($chiTiet as $i => $dong) {
                $nguon[] = $dong + [
                    'dongExcel' => $i + 1,
                    'maKHSX' => $maKHSX,
                    'maDH' => $ds[0]['maDH'],
                    'ngayBD' => $ds[0]['ngayBD'],
                    'ngayHT' => $ds[0]['ngayHT'],
                    'ghiChuKHSX' => $ds[0]['ghiChu'] ?? ''
                ];
            }
            if (!$ds[0]['ngayBD'] || !$ds[0]['ngayHT'] || $ds[0]['ngayHT'] < $ds[0]['ngayBD']) {
                throw new clsLoiKHSX('Ngày bắt đầu/hoàn thành của kế hoạch không hợp lệ.');
            }
            // Duyệt phải đối chiếu lại nguồn đơn hàng, số lượng, xưởng và định mức hiện tại.
            $this->kiemTraDuLieuNhap($conn, $nguon, true, $maKHSX);
            try {
                $nguyenLieu = $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
            } catch (mysqli_sql_exception $e) {
                error_log('KHSX: không truy xuất được tồn khả dụng; mã lỗi ' . $e->getCode());
                throw new clsLoiKHSX('Không thể kiểm tra tình trạng nguyên liệu. Vui lòng thử lại.');
            }
            if (!$nguyenLieu) {
                throw new clsLoiKHSX('Không thể xác định nhu cầu nguyên liệu của kế hoạch.');
            }
            $thieu = [];
            foreach ($nguyenLieu as $dong) {
                if (bccomp($dong['slThieu'], '0', 3) > 0) {
                    $thieu[] = $dong;
                }
            }
            if ($thieu) {
                $sql = 'SELECT maDBS FROM DonBoSungNL WHERE maKHSX=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maKHSX);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan20 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan20[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if ($duLieuTruyVan20) {
                    throw new clsLoiKHSX('Kế hoạch đã có đơn bổ sung nguyên liệu; không tạo trùng.');
                }
                $maDBS = taoMaTuanTu($conn, 'DonBoSungNL', 'maDBS', 'DBS');
                $sql = "INSERT INTO DonBoSungNL(maDBS,ngayTao,trangThai,ghiChu,maKHSX)
                    VALUES(?,CURRENT_DATE,'CHO_NHAP_NL',?,?)";
                $thamSoTruyVan21 = [
                    $maDBS,
                    'Tự động tạo khi duyệt KHSX thiếu nguyên liệu.',
                    $maKHSX
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sss', $thamSoTruyVan21[0], $thamSoTruyVan21[1], $thamSoTruyVan21[2]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                foreach ($thieu as $dong) {
                    $maCTBS = $this->taoMa('BS', $maDBS . '|' . $dong['maMHNL']);
                    $sql = 'INSERT INTO ChiTietBoSungNL
                        (maCTBS,slCan,slTon,slThieu,ghiChu,maDBS,maMHNL) VALUES(?,?,?,?,?,?,?)';
                    $thamSoTruyVan22 = [
                        $maCTBS,
                        $dong['slCan'],
                        $dong['slTon'],
                        $dong['slThieu'],
                        'Thiếu tại thời điểm duyệt KHSX.',
                        $maDBS,
                        $dong['maMHNL']
                    ];
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan22[0], $thamSoTruyVan22[1], $thamSoTruyVan22[2],
                    $thamSoTruyVan22[3], $thamSoTruyVan22[4], $thamSoTruyVan22[5], $thamSoTruyVan22[6]);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                $trangThai = 'CHO_BO_SUNG_NL';
            } else {
                $trangThai = 'SAN_SANG_SX';
            }
            $sql = "UPDATE KeHoachSX SET trangThai=?,lyDoTC=NULL,tgXL=NOW(),maTKXL=?
                WHERE maKHSX=? AND trangThai='CHO_DUYET'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $trangThai, $maTK, $maKHSX);
            mysqli_stmt_execute($stmt);
            $soDong = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($soDong !== 1) {
                throw new clsLoiKHSX('Trạng thái kế hoạch vừa thay đổi. Vui lòng tải lại.');
            }
            mysqli_commit($conn);
            $transaction = false;
            return [
                'trangThai' => $trangThai,
                'thieu' => $thieu
            ];
        } catch (Throwable $e) {
            if ($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function tuChoi($maKHSX, $lyDo, $maTK)
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 500) {
            throw new clsLoiKHSX('Lý do từ chối bắt buộc và không vượt quá 500 ký tự.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK);
            $sql = 'SELECT trangThai FROM KeHoachSX WHERE maKHSX=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $maKHSX);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $ds = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $ds[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$ds) {
                throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
            }
            if ($ds[0]['trangThai'] !== 'CHO_DUYET') {
                throw new clsLoiKHSX('Kế hoạch sản xuất đã được xử lý hoặc trạng thái đã thay đổi. Vui lòng tải lại dữ liệu.');
            }
            $sql = "UPDATE KeHoachSX SET trangThai='TU_CHOI',lyDoTC=?,tgXL=NOW(),maTKXL=?
                WHERE maKHSX=? AND trangThai='CHO_DUYET'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $lyDo, $maTK, $maKHSX);
            mysqli_stmt_execute($stmt);
            $soDong = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($soDong !== 1) {
                throw new clsLoiKHSX('Trạng thái kế hoạch vừa thay đổi. Vui lòng tải lại.');
            }
            mysqli_commit($conn);
            $transaction = false;
        } catch (Throwable $e) {
            if ($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function kiemTraDuLieuNhap($conn, $ds, $khoa = false, $maHienTai = null)
    {
        $loi = [];
        $keHoach = [];
        $cap = [];
        $tongMoi = [];
        $maTrung = [];
        $cacheDonHang = [];
        $cacheChiTietDon = [];
        $cacheXuong = [];
        $cacheDinhMuc = [];
        foreach ($ds as $dong) {
            $r = $dong['dongExcel'];
            $ma = $dong['maKHSX'];
            // MySQL utf8mb4_unicode_ci so sánh mã không phân biệt hoa/thường.
            $ma = strtoupper($ma);
            $thongTin = implode('|', [
                $dong['maDH'],
                $dong['ngayBD'],
                $dong['ngayHT'],
                $dong['ghiChuKHSX']
            ]);
            if (isset($keHoach[$ma]) && $keHoach[$ma]['thongTin'] !== $thongTin) {
                $loi[] = "Dòng $r: thông tin chung của KHSX $ma không nhất quán.";
            } elseif (!isset($keHoach[$ma])) {
                $keHoach[$ma] = [
                    'thongTin' => $thongTin,
                    'dong' => $dong
                ];
            }
            $khoaDong = strtoupper($ma . '|' . $dong['maMH'] . '|' . $dong['maX']);
            if (isset($cap[$khoaDong])) {
                $loi[] = "Dòng $r: sản phẩm/xưởng bị lặp trong KHSX $ma.";
            }
            $cap[$khoaDong] = true;
            $tongKey = strtoupper($dong['maDH'] . '|' . $dong['maMH']);
            $tongMoi[$tongKey] = bcadd($tongMoi[$tongKey] ?? '0', $dong['slSX'], 3);
        }
        if ($khoa) {
            $themKhoa = ' FOR UPDATE';
        } else {
            $themKhoa = '';
        }
        foreach ($keHoach as $ma => $item) {
            if ($maHienTai !== null && strcasecmp($ma, $maHienTai) === 0) {
                continue;
            }
            $sql = 'SELECT maKHSX FROM KeHoachSX WHERE maKHSX=?' . $themKhoa;
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan26 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan26[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan26) {
                $loi[] = 'Mã kế hoạch sản xuất đã tồn tại: ' . $ma . '.';
                $maTrung[] = $ma;
            }
        }
        $daKiem = [];
        foreach ($ds as $dong) {
            $r = $dong['dongExcel'];
            $key = $dong['maDH'] . '|' . $dong['maMH'] . '|' . $dong['maX'];
            if (isset($daKiem[$key])) {
                continue;
            }
            $daKiem[$key] = true;
            $maDH = $dong['maDH'];
            if (!array_key_exists($maDH, $cacheDonHang)) {
                $sql = 'SELECT maDH FROM DonHang WHERE maDH=?' . $themKhoa;
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maDH);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan27 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan27[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $cacheDonHang[$maDH] = $duLieuTruyVan27;
            }
            if (!$cacheDonHang[$maDH]) {
                $loi[] = "Dòng $r: mã đơn hàng không tồn tại.";
                continue;
            }
            $keyDonHang = strtoupper($maDH . '|' . $dong['maMH']);
            if (!array_key_exists($keyDonHang, $cacheChiTietDon)) {
                $sql = "SELECT ct.slDat FROM ChiTietDH ct JOIN SanPham sp ON sp.maMH=ct.maMH
                    JOIN MatHang m ON m.maMH=sp.maMH
                    WHERE ct.maDH=? AND ct.maMH=? AND m.trangThai='DANG_KINH_DOANH'" . $themKhoa;
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $maDH, $dong['maMH']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan28 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan28[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $cacheChiTietDon[$keyDonHang] = $duLieuTruyVan28;
            }
            $dat = $cacheChiTietDon[$keyDonHang];
            if (!$dat) {
                $loi[] = "Dòng $r: sản phẩm không tồn tại/không hoạt động hoặc không thuộc đơn hàng.";
                continue;
            }
            $keyXuong = strtoupper($dong['maX'] . '|' . $dong['maMH']);
            if (!array_key_exists($keyXuong, $cacheXuong)) {
                $sql = "SELECT x.maX FROM Xuong x JOIN XuongSanPham xs ON xs.maX=x.maX
                    WHERE x.maX=? AND xs.maMH=? AND x.trangThai='HOAT_DONG'" . $themKhoa;
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $dong['maX'], $dong['maMH']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan29 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan29[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $cacheXuong[$keyXuong] = $duLieuTruyVan29;
            }
            $xuong = $cacheXuong[$keyXuong];
            if (!$xuong) {
                $loi[] = "Dòng $r: xưởng không tồn tại/không hoạt động hoặc không sản xuất sản phẩm này.";
            }
            $maMH = $dong['maMH'];
            if (!array_key_exists($maMH, $cacheDinhMuc)) {
                $sql = 'SELECT dm.slCan,m.trangThai FROM DinhMucNL dm
                    JOIN NguyenLieu nl ON nl.maMH=dm.maMHNL
                    JOIN MatHang m ON m.maMH=nl.maMH
                    WHERE dm.maMHSP=?' . $themKhoa;
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maMH);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan30 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan30[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $cacheDinhMuc[$maMH] = $duLieuTruyVan30;
            }
            $dms = $cacheDinhMuc[$maMH];
            if (!$dms) {
                $loi[] = "Dòng $r: sản phẩm chưa có định mức nguyên liệu hợp lệ.";
            }
            foreach ($dms as $dm) {
                if (bccomp($dm['slCan'], '0', 3) <= 0 || $dm['trangThai'] !== 'DANG_KINH_DOANH') {
                    $loi[] = "Dòng $r: định mức không dương hoặc nguyên liệu ngừng kinh doanh.";
                }
            }
        }
        foreach ($tongMoi as $key => $slMoi) {
            [$maDH, $maMH] = explode('|', $key, 2);
            $keyDonHang = strtoupper($maDH . '|' . $maMH);
            $duLieuTruyVan31 = [];
            if (!isset($cacheChiTietDon[$keyDonHang])) {
                $sql = 'SELECT slDat FROM ChiTietDH WHERE maDH=? AND maMH=?' . $themKhoa;
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $maDH, $maMH);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan31 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan31[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            $dat = $cacheChiTietDon[$keyDonHang] ?? $duLieuTruyVan31;
            $slDat = '0';
            foreach ($dat as $x) {
                $slDat = bcadd($slDat, $x['slDat'], 3);
            }
            $sql = "SELECT ct.slSX FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
                WHERE k.maDH=? AND ct.maMH=? AND k.trangThai<>'TU_CHOI' AND (? IS NULL OR k.maKHSX<>?)" . $themKhoa;
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $maDH, $maMH, $maHienTai, $maHienTai);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $cu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $cu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $slCu = '0';
            foreach ($cu as $x) {
                $slCu = bcadd($slCu, $x['slSX'], 3);
            }
            if (bccomp(bcadd($slCu, $slMoi, 3), $slDat, 3) > 0) {
                $loi[] = "Đơn $maDH, sản phẩm $maMH: tổng số lượng sản xuất vượt số lượng đặt còn lại.";
            }
        }
        if ($loi) {
            $e = new clsLoiKHSX('Dữ liệu Excel không hợp lệ; không lưu dòng nào.', array_slice(array_values(array_unique($loi)),
            0, 50));
            $e->maTrung = $maTrung;
            throw $e;
        }
        return $keHoach;
    }

    public function nhapExcel($file, $tenFile, $maTK)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            $excel = new clsMExcelKHSX();
            $ds = $excel->docExcel($file, $tenFile);
            mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK, false);
            $keHoach = $this->kiemTraDuLieuNhap($conn, $ds, true);
            foreach ($keHoach as $ma => $item) {
                $duLieu = $item['dong'];
                $sql = "INSERT INTO KeHoachSX
                    (maKHSX,ngayLap,ngayBD,ngayHT,trangThai,lyDoTC,tgXL,ghiChu,maDH)
                    VALUES(?,CURRENT_DATE,?,?,'CHO_DUYET',NULL,NULL,?,?)";
                $thamSoTruyVan33 = [
                    $ma,
                    $duLieu['ngayBD'],
                    $duLieu['ngayHT'],
                    $duLieu['ghiChuKHSX'] ? : null,
                    $duLieu['maDH']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssss', $thamSoTruyVan33[0], $thamSoTruyVan33[1], $thamSoTruyVan33[2],
                $thamSoTruyVan33[3], $thamSoTruyVan33[4]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            foreach ($ds as $i => $duLieu) {
                $maCT = $this->taoMa('CT', $duLieu['maKHSX'] . '|' . $duLieu['maMH'] . '|' . $duLieu['maX'] . '|' . $i);
                $sql = 'INSERT INTO ChiTietKHSX(maCTKHSX,slSX,ghiChu,maKHSX,maMH,maX) VALUES(?,?,?,?,?,?)';
                $thamSoTruyVan34 = [
                    $maCT,
                    $duLieu['slSX'],
                    $duLieu['ghiChuChiTiet'] ? : null,
                    $duLieu['maKHSX'],
                    $duLieu['maMH'],
                    $duLieu['maX']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan34[0], $thamSoTruyVan34[1], $thamSoTruyVan34[2],
                $thamSoTruyVan34[3], $thamSoTruyVan34[4], $thamSoTruyVan34[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            $transaction = false;
            return [
                'soKeHoach' => count($keHoach),
                'soChiTiet' => count($ds),
                'maKHSX' => array_keys($keHoach)
            ];
        } catch (Throwable $e) {
            if ($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
