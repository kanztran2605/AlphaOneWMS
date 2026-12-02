<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMXuatKho
{
    private function kiemTraHanGiao($conn, $maDH)
    {
        $sql = 'SELECT hanGiao,trangThai,(hanGiao<=CURRENT_DATE) denHan FROM DonHang WHERE maDH=? FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maDH);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan1 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan1[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $rows = $duLieuTruyVan1;
        if (!$rows || !$rows[0]['hanGiao']) {
            throw new InvalidArgumentException('Đơn hàng chưa có hạn giao hợp lệ.');
        }
        if (in_array($rows[0]['trangThai'], ['HUY', 'DA_GIAO'], true)) {
            throw new InvalidArgumentException('Đơn hàng không còn đủ điều kiện xuất giao.');
        }
        if (!$rows[0]['denHan']) {
            throw new InvalidArgumentException('Chưa đến hạn giao hàng. Chỉ được xuất thành phẩm từ ngày ' . $rows[0]['hanGiao'] . '.');
        }
    }

    public function huyPhanXuat($taiKhoan, $nhom, $lyDo)
    {
        $nhom = kiemTraMaChungTu($nhom);
        $lyDo = kiemTraVanBan($lyDo, 200);
        if ($lyDo === '') {
            throw new InvalidArgumentException('Bắt buộc nhập lý do hủy phần điều phối.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $this->khoaKho($conn);
            $sql = 'SELECT * FROM PhanBoXuatKho WHERE maNhomDP=? ORDER BY maPBX FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $nhom);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan2 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan2[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $rows = $duLieuTruyVan2;
            if (!$rows) {
                throw new InvalidArgumentException('Phần điều phối không tồn tại.');
            }
            foreach ($rows as $b) {
                if ($b['trangThai'] !== 'DA_DIEU_PHOI' || bccomp($b['slDaXuat'], '0', 3) !== 0) {
                    throw new InvalidArgumentException('Chỉ hủy phần chưa thực xuất.');
                }
            }
            $id = $rows[0]['maPYCX'];
            $p = $this->layPhieu($conn, $id, true);
            $log = trim(($p['ghiChu'] ?? '') . "\nHủy " . $nhom . ' | ' . $taiKhoan['maTK'] . ' | ' . date('Y-m-d H:i:s') . ' | ' . $lyDo);
            if (mb_strlen($log) > 500) {
                throw new InvalidArgumentException('Lịch sử ghi chú đã đầy; cần mở rộng nơi lưu audit trước khi hủy tiếp.');
            }
            $sql = "UPDATE PhanBoXuatKho SET trangThai='HUY' WHERE maNhomDP=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $nhom);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sql = "SELECT maPBX FROM PhanBoXuatKho WHERE maPYCX=? AND trangThai='DA_DIEU_PHOI'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan4 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan4[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $con = $duLieuTruyVan4;
            $sql = 'UPDATE PhieuYCXuatKho SET ghiChu=?,trangThai=? WHERE maPYCX=?';
            $thamSoTruyVan5 = [
                $log,
                $con ? 'DA_DIEU_PHOI' : 'HUY',
                $id
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $thamSoTruyVan5[0], $thamSoTruyVan5[1], $thamSoTruyVan5[2]);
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
    // Khóa kho theo cùng thứ tự: các phiên điều phối/thực xuất không dùng vượt tồn.

    private function khoaKho($conn)
    {
        $sql = 'SELECT maKho FROM Kho ORDER BY maKho FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan6 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan6[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
    }

    public function layPhieu($conn, $id, $khoa = false)
    {
        $sql = 'SELECT p.*,COALESCE(p.maDH,(SELECT k.maDH FROM KeHoachSX k WHERE k.maKHSX=p.maKHSX)) AS maDHHienThi
            FROM PhieuYCXuatKho p WHERE p.maPYCX=?' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $ds[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$ds) {
            throw new InvalidArgumentException('Phiếu yêu cầu xuất không tồn tại.');
        }
        $p = $ds[0];
        $sql = 'SELECT c.*,m.tenMH,m.dvt FROM ChiTietYCXuat c JOIN MatHang m ON m.maMH=c.maMH WHERE maPYCX=? ORDER BY maCTYX' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan8 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan8[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p['dong'] = $duLieuTruyVan8;
        $sql = 'SELECT b.*,c.maMH,m.tenMH,m.dvt FROM PhanBoXuatKho b JOIN ChiTietYCXuat c ON c.maCTYX=b.maCTYX AND c.maPYCX=b.maPYCX JOIN MatHang m ON m.maMH=c.maMH WHERE b.maPYCX=? ORDER BY b.maKho,b.maPBX' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan9 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan9[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p['phan'] = $duLieuTruyVan9;
        return $p;
    }
    // Chỉ tồn vật lý đủ điều kiện; thành phẩm phải có chứng từ nhập QC đạt.

    public function tonDuDieuKien($conn, $loai, $maMH, $maKHSX = null)
    {
        if ($loai === 'XUAT_NGUYEN_LIEU') {
            $where = "k.loaiKho='NGUYEN_LIEU' AND EXISTS(SELECT 1 FROM NguyenLieu n WHERE n.maMH=l.maMH)";
        } else {
            $where = "k.loaiKho='THANH_PHAM' AND l.maKHSX=? AND EXISTS(
                SELECT 1 FROM ChiTietPhieuNhap n JOIN PhieuNhapKho p ON p.maPN=n.maPN
                JOIN PhanBoNhapKho b ON b.maPBN=n.maPBN AND b.maPYCN=p.maPYCN
                JOIN ChiTietYCNhap y ON y.maCTYN=b.maCTYN AND y.maPYCN=b.maPYCN
                JOIN PhieuYCNhapKho q ON q.maPYCN=y.maPYCN
                WHERE n.maLo=l.maLo AND n.maVTK=v.maVTK AND p.trangThai='DA_XAC_NHAN'
                AND p.loaiNhap='NHAP_THANH_PHAM' AND q.maTKQC IS NOT NULL AND y.slDat>0)";
        }
        $params = [$maMH];
        if ($loai !== 'XUAT_NGUYEN_LIEU') {
            $params[] = $maKHSX;
        }
        $sql = "SELECT t.*,l.maMH,l.maKHSX,v.maKho,v.khuVuc,k.tenKho,m.dvt
            FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo JOIN ViTriKho v ON v.maVTK=t.maVTK
            JOIN Kho k ON k.maKho=v.maKho JOIN MatHang m ON m.maMH=l.maMH
            WHERE l.maMH=? AND $where AND t.slTon>0 AND l.trangThai='DANG_LUU_KHO'
            AND (l.hsd IS NULL OR l.hsd>=CURRENT_DATE) AND v.trangThai='HOAT_DONG'
            AND k.trangThai='HOAT_DONG' AND m.trangThai='DANG_KINH_DOANH'
            ORDER BY v.maKho,t.maTon FOR UPDATE";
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
        return $duLieuTruyVan10;
    }

    public function khaDung($conn, $loai, $mh, $kh = null, $boQuaNhom = '')
    {
        $ton = $this->tonDuDieuKien($conn, $loai, $mh, $kh);
        $tong = [];
        foreach ($ton as $t) {
            $tong[$t['maKho']] = bcadd($tong[$t['maKho']] ?? '0', $t['slTon'], 3);
        }
        $sql = "SELECT b.maKho,b.slDieuPhoi,b.slDaXuat FROM PhanBoXuatKho b
            JOIN ChiTietYCXuat c ON c.maCTYX=b.maCTYX AND c.maPYCX=b.maPYCX
            JOIN PhieuYCXuatKho p ON p.maPYCX=b.maPYCX
            WHERE c.maMH=? AND p.loaiXuat=? AND b.maKHSX <=> ?
            AND b.trangThai='DA_DIEU_PHOI' AND b.maNhomDP<>? FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $mh, $loai, $kh, $boQuaNhom);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $cho = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $cho[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        foreach ($cho as $b) {
            $tong[$b['maKho']] = bcsub($tong[$b['maKho']] ?? '0', bcsub($b['slDieuPhoi'], $b['slDaXuat'], 3), 3);
        }
        return [
            'ton' => $ton,
            'kho' => $tong
        ];
    }

    public function layDuLieu($taiKhoan, $id = '', $nhom = '', $maDH = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, [
                'QUAN_DOC',
                'NVDPK',
                'NVQLK'
            ]);
            if ($taiKhoan['maVT'] === 'QUAN_DOC') {
                $quyen = ' AND EXISTS(SELECT 1 FROM PhanCongXuong pc WHERE pc.maX=ct.maX AND pc.maTK=?)';
            } else {
                $quyen = '';
            }
            if ($quyen) {
                $params = [$taiKhoan['maTK']];
            } else {
                $params = [];
            }
            $data = [
                'keHoach' => [],
                'donHang' => [],
                'dsPhieu' => [],
                'phan' => [],
                'phieu' => null,
                'khaDung' => [],
                'khaDungPhan' => [],
                'kho' => [],
                'donChon' => null,
                'phanBoDon' => []
            ];
            if (in_array($taiKhoan['maVT'], ['QUAN_DOC', 'ADMIN'], true)) {
                $sql = "SELECT ct.*,m.tenMH,x.tenX FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX JOIN MatHang m ON m.maMH=ct.maMH JOIN Xuong x ON x.maX=ct.maX WHERE k.trangThai='SAN_SANG_SX' $quyen ORDER BY ct.maKHSX,ct.maCTKHSX";
                $thamSoTruyVan12 = $params;
                $stmt = mysqli_prepare($conn, $sql);
                // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
                if (!empty($thamSoTruyVan12)) {
                    mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan12)), ... $thamSoTruyVan12);
                }
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan12 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan12[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['keHoach'] = $duLieuTruyVan12;
            }
            if (in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true)) {
                $sql = "SELECT d.*,kh.tenKH FROM DonHang d JOIN KhachHang kh ON kh.maKH=d.maKH WHERE NOT EXISTS(SELECT 1 FROM PhieuYCXuatKho p WHERE p.maDH=d.maDH AND p.loaiXuat='XUAT_THANH_PHAM') ORDER BY d.maDH";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan13 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan13[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['donHang'] = $duLieuTruyVan13;
                $donDuDieuKien = [];
                foreach ($data['donHang'] as $don) {
                    $sql = 'SELECT maMH,SUM(slDat) slDat FROM ChiTietDH WHERE maDH=? GROUP BY maMH';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $don['maDH']);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan14 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan14[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $hangDat = $duLieuTruyVan14;
                    $du = (bool) $hangDat;
                    foreach ($hangDat as $hang) {
                        $sql = 'SELECT DISTINCT k.maKHSX FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX WHERE k.maDH=? AND ct.maMH=?';
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, 'ss', $don['maDH'], $hang['maMH']);
                        mysqli_stmt_execute($stmt);
                        $kq = mysqli_stmt_get_result($stmt);
                        $duLieuTruyVan15 = [];
                        while ($row = mysqli_fetch_assoc($kq)) {
                            $duLieuTruyVan15[] = $row;
                        }
                        mysqli_free_result($kq);
                        mysqli_stmt_close($stmt);
                        $cacKeHoach = $duLieuTruyVan15;
                        $tong = '0';
                        foreach ($cacKeHoach as $keHoach) {
                            $kd = $this->khaDung($conn, 'XUAT_THANH_PHAM', $hang['maMH'], $keHoach['maKHSX']);
                            foreach ($kd['kho'] as $sl) {
                                $tong = bcadd($tong, $sl, 3);
                            }
                        }
                        if (bccomp($tong, $hang['slDat'], 3) < 0) {
                            $du = false;
                        }
                    }
                    if ($du) {
                        $donDuDieuKien[] = $don;
                    }
                }
                $data['donHang'] = $donDuDieuKien;
                if ($maDH !== '') {
                    $sql = 'SELECT d.*,kh.tenKH FROM DonHang d JOIN KhachHang kh ON kh.maKH=d.maKH WHERE d.maDH=?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $maDH);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan16 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan16[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $dsDon = $duLieuTruyVan16;
                    if (!$dsDon) {
                        throw new InvalidArgumentException('Đơn hàng không tồn tại.');
                    }
                    $data['donChon'] = $dsDon[0];
                    $data['donChon']['denHan'] = $dsDon[0]['hanGiao'] !== null && $dsDon[0]['hanGiao'] <= date('Y-m-d');
                    $sql = 'SELECT maMH,SUM(slDat) slDat FROM ChiTietDH WHERE maDH=? GROUP BY maMH';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $maDH);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan17 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan17[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $hang = $duLieuTruyVan17;
                    foreach ($hang as $h) {
                        $sql = 'SELECT DISTINCT k.maKHSX FROM KeHoachSX k JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX WHERE k.maDH=? AND ct.maMH=?';
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, 'ss', $maDH, $h['maMH']);
                        mysqli_stmt_execute($stmt);
                        $kq = mysqli_stmt_get_result($stmt);
                        $duLieuTruyVan18 = [];
                        while ($row = mysqli_fetch_assoc($kq)) {
                            $duLieuTruyVan18[] = $row;
                        }
                        mysqli_free_result($kq);
                        mysqli_stmt_close($stmt);
                        $kh = $duLieuTruyVan18;
                        foreach ($kh as $k) {
                            $kd = $this->khaDung($conn, 'XUAT_THANH_PHAM', $h['maMH'], $k['maKHSX']);
                            foreach ($kd['kho'] as $kho => $sl) {
                                if (bccomp($sl, '0', 3) > 0) {
                                    $data['phanBoDon'][] = [
                                        'mh' => $h['maMH'],
                                        'kh' => $k['maKHSX'],
                                        'kho' => $kho,
                                        'khaDung' => $sl,
                                        'slDat' => $h['slDat']
                                    ];
                                }
                            }
                        }
                    }
                }
            }
            if ($taiKhoan['maVT'] === 'NVQLK') {
                $dk = ' WHERE EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=b.maKho AND pc.maTK=?)';
            } else {
                $dk = '';
            }
            $sql = 'SELECT b.*,p.loaiXuat,c.maMH,m.tenMH,m.dvt,COALESCE(b.maKHSX,p.maKHSX) AS maKHSXHienThi,
                COALESCE(p.maDH,k.maDH) AS maDHHienThi
                FROM PhanBoXuatKho b JOIN ChiTietYCXuat c ON c.maCTYX=b.maCTYX AND c.maPYCX=b.maPYCX
                JOIN PhieuYCXuatKho p ON p.maPYCX=b.maPYCX JOIN MatHang m ON m.maMH=c.maMH
                LEFT JOIN KeHoachSX k ON k.maKHSX=COALESCE(b.maKHSX,p.maKHSX)' . $dk . ' ORDER BY b.maNhomDP,b.maPBX';
            if ($dk) {
                $thamSoTruyVan19 = [$taiKhoan['maTK']];
            } else {
                $thamSoTruyVan19 = [];
            }
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan19)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan19)), ... $thamSoTruyVan19);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan19 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan19[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $data['phan'] = $duLieuTruyVan19;
            if ($taiKhoan['maVT'] !== 'NVQLK') {
                $sql = "SELECT p.*,COALESCE(p.maDH,k.maDH) AS maDHHienThi FROM PhieuYCXuatKho p
                    LEFT JOIN KeHoachSX k ON k.maKHSX=p.maKHSX
                    WHERE ?<>'QUAN_DOC' OR EXISTS(SELECT 1 FROM ChiTietKHSX ct JOIN PhanCongXuong pc ON pc.maX=ct.maX WHERE ct.maCTKHSX=p.maCTKHSX AND pc.maTK=?)
                    ORDER BY p.ngayLap DESC,p.maPYCX";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $taiKhoan['maVT'], $taiKhoan['maTK']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan20 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan20[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsPhieu'] = $duLieuTruyVan20;
            }
            if ($nhom !== '') {
                $sql = 'SELECT maPYCX,maKho FROM PhanBoXuatKho WHERE maNhomDP=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $nhom);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $b = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $b[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if (!$b || count(array_unique(array_column($b, 'maKho'))) !== 1) {
                    throw new InvalidArgumentException('Phần điều phối không hợp lệ.');
                }
                kiemTraPhanCongKho($conn, $taiKhoan, $b[0]['maKho']);
                $id = $b[0]['maPYCX'];
            }
            if ($id !== '') {
                $data['phieu'] = $this->layPhieu($conn, $id);
                if ($taiKhoan['maVT'] === 'QUAN_DOC') {
                    $sql = 'SELECT maX FROM ChiTietKHSX WHERE maCTKHSX=?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $data['phieu']['maCTKHSX']);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan22 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan22[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $ct = $duLieuTruyVan22;
                    if (!$ct) {
                        throw new DomainException('Phiếu ngoài xưởng phụ trách.');
                    }
                    kiemTraPhanCongXuong($conn, $taiKhoan, $ct[0]['maX']);
                }
                if ($taiKhoan['maVT'] === 'NVQLK' && $nhom === '') {
                    throw new DomainException('Cần chọn phần thuộc kho phụ trách.');
                }
                foreach ($data['phieu']['dong'] as $duLieu) {
                    $data['khaDung'][$duLieu['maCTYX']] = $this->khaDung($conn, $data['phieu']['loaiXuat'], $duLieu['maMH'],
                    $duLieu['maKHSX'], $nhom);
                }
                if ($nhom !== '') {
                    $phanThuocKho = [];
                    foreach ($data['phieu']['phan'] as $phan) {
                        if ($phan['maNhomDP'] === $nhom) {
                            $phanThuocKho[] = $phan;
                        }
                    }
                    $data['phieu']['phan'] = $phanThuocKho;
                    foreach ($phanThuocKho as $phan) {
                        $data['khaDungPhan'][$phan['maPBX']] = $this->khaDung($conn, $data['phieu']['loaiXuat'], $phan['maMH'],
                        $phan['maKHSX'], $nhom);
                    }
                }
            }
            $sql = "SELECT maKho,tenKho FROM Kho WHERE trangThai='HOAT_DONG' ORDER BY maKho";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan23 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan23[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $data['kho'] = $duLieuTruyVan23;
            return $data;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function lapYeuCau($taiKhoan, $ctMa)
    {
        $ctMa = kiemTraMaChungTu($ctMa);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['QUAN_DOC']);
            $sql = "SELECT ct.* FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX WHERE ct.maCTKHSX=? AND k.trangThai='SAN_SANG_SX' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ctMa);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan24 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan24[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ct = $duLieuTruyVan24;
            if (!$ct) {
                throw new InvalidArgumentException('Nội dung sản xuất đã thay đổi. Vui lòng tải lại dữ liệu.');
            }
            $ct = $ct[0];
            kiemTraPhanCongXuong($conn, $taiKhoan, $ct['maX']);
            $sql = 'SELECT maPYCX FROM PhieuYCXuatKho WHERE maCTKHSX=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ctMa);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan25 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan25[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan25) {
                throw new InvalidArgumentException('Nội dung sản xuất này đã có phiếu yêu cầu xuất nguyên liệu.');
            }
            $sql = 'SELECT maMHNL,slCan FROM DinhMucNL WHERE maMHSP=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ct['maMH']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan26 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan26[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $bom = $duLieuTruyVan26;
            if (!$bom) {
                throw new InvalidArgumentException('Không thể xác định nguyên liệu cần xuất theo kế hoạch sản xuất.');
            }
            $id = taoMaTuanTu($conn, 'PhieuYCXuatKho', 'maPYCX', 'YXNL');
            $sql = "INSERT INTO PhieuYCXuatKho(maPYCX,ngayLap,loaiXuat,trangThai,maKHSX,maCTKHSX,maTKLap) VALUES(?,CURRENT_DATE,'XUAT_NGUYEN_LIEU','CHO_DIEU_PHOI',?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $id, $ct['maKHSX'], $ctMa, $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($bom as $duLieu) {
                $sql = 'INSERT INTO ChiTietYCXuat(maCTYX,slYC,maPYCX,maMH) VALUES(?,?,?,?)';
                $thamSoTruyVan28 = [
                    taoMaChungTu('YX'),
                    bcmul($duLieu['slCan'], $ct['slSX'], 3),
                    $id,
                    $duLieu['maMHNL']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan28[0], $thamSoTruyVan28[1], $thamSoTruyVan28[2],
                $thamSoTruyVan28[3]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function dieuPhoi($taiKhoan, $data, $luu = true)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $this->khoaKho($conn);
            $dh = trim((string)($data['maDH'] ?? ''));
            if ($dh !== '') {
                $dh = kiemTraMaChungTu($dh);
                $this->kiemTraHanGiao($conn, $dh);
                $sql = 'SELECT maDH FROM DonHang WHERE maDH=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $dh);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan29 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan29[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if (!$duLieuTruyVan29) {
                    throw new InvalidArgumentException('Đơn hàng không tồn tại.');
                }
                $sql = "SELECT maPYCX FROM PhieuYCXuatKho WHERE maDH=? AND loaiXuat='XUAT_THANH_PHAM' FOR UPDATE";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $dh);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan30 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan30[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if ($duLieuTruyVan30) {
                    throw new InvalidArgumentException('Đơn hàng đã có phiếu xuất.');
                }
                $id = taoMaTuanTu($conn, 'PhieuYCXuatKho', 'maPYCX', 'YXTP');
                $sql = "INSERT INTO PhieuYCXuatKho(maPYCX,ngayLap,loaiXuat,trangThai,maDH,maTKLap) VALUES(?,CURRENT_DATE,'XUAT_THANH_PHAM','CHO_DIEU_PHOI',?,?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sss', $id, $dh, $taiKhoan['maTK']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sql = 'SELECT maMH,SUM(slDat) slDat FROM ChiTietDH WHERE maDH=? GROUP BY maMH';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $dh);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan32 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan32[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $dat = $duLieuTruyVan32;
                if (!$dat) {
                    throw new InvalidArgumentException('Đơn hàng chưa có sản phẩm.');
                }
                foreach ($dat as $duLieu) {
                    $sql = 'INSERT INTO ChiTietYCXuat(maCTYX,slYC,maPYCX,maMH) VALUES(?,?,?,?)';
                    $thamSoTruyVan33 = [
                        taoMaChungTu('YX'),
                        $duLieu['slDat'],
                        $id,
                        $duLieu['maMH']
                    ];
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan33[0], $thamSoTruyVan33[1], $thamSoTruyVan33[2],
                    $thamSoTruyVan33[3]);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $id = kiemTraMaChungTu($data['id'] ?? '');
            }
            $p = $this->layPhieu($conn, $id, true);
            if ($p['loaiXuat'] === 'XUAT_THANH_PHAM') {
                $this->kiemTraHanGiao($conn, $p['maDH']);
            }
            if ($p['trangThai'] !== 'CHO_DIEU_PHOI') {
                throw new InvalidArgumentException('Phiếu không còn chờ điều phối.');
            }
            $duLieuTruyVan34 = [];
            if ($p['loaiXuat'] === 'XUAT_NGUYEN_LIEU') {
                $sql = "SELECT maKHSX FROM KeHoachSX WHERE maKHSX=? AND trangThai='SAN_SANG_SX' FOR UPDATE";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $p['maKHSX']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan34 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan34[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($p['loaiXuat'] === 'XUAT_NGUYEN_LIEU' && !$duLieuTruyVan34) {
                throw new InvalidArgumentException('KHSX không sẵn sàng sản xuất.');
            }
            $theoMH = [];
            foreach ($p['dong'] as $duLieu) {
                $theoMH[$duLieu['maMH']] = $duLieu;
            }
            $rows = $data['phanBo'] ?? [];
            if (!is_array($rows) || !$rows || count($rows) > 200) {
                throw new InvalidArgumentException('Bảng phân bổ không hợp lệ.');
            }
            $nhom = [];
            $tong = [];
            foreach ($rows as $r) {
                if (($r['sl'] ?? '') === '' || ($r['sl'] ?? '') === '0') {
                    continue;
                }
                $mh = kiemTraMaChungTu($r['mh'] ?? '');
                $k = kiemTraMaChungTu($r['kho'] ?? '');
                $sl = kiemTraSoLuongDuong($r['sl'] ?? '');
                if (!isset($theoMH[$mh])) {
                    throw new InvalidArgumentException('Mặt hàng ngoài phiếu.');
                }
                kiemTraSoLuongTheoDonVi($sl, $theoMH[$mh]['dvt']);
                if ($p['loaiXuat'] === 'XUAT_THANH_PHAM') {
                    $kh = kiemTraMaChungTu($r['kh'] ?? '');
                } else {
                    $kh = null;
                }
                $duLieuTruyVan35 = [];
                if ($kh) {
                    $sql = 'SELECT ct.maCTKHSX FROM KeHoachSX h JOIN ChiTietKHSX ct ON ct.maKHSX=h.maKHSX WHERE h.maKHSX=? AND h.maDH=? AND ct.maMH=?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'sss', $kh, $p['maDH'], $mh);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan35 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan35[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                }
                if ($kh && !$duLieuTruyVan35) {
                    throw new InvalidArgumentException('KHSX không thuộc đúng đơn hàng/sản phẩm.');
                }
                $key = $k . '|' . $mh . '|' . $kh;
                if (!isset($nhom[$key])) {
                    $nhom[$key] = [
                        'kho' => $k,
                        'mh' => $mh,
                        'kh' => $kh,
                        'sl' => '0',
                        'ct' => $theoMH[$mh]['maCTYX']
                    ];
                }
                $nhom[$key]['sl'] = bcadd($nhom[$key]['sl'], $sl, 3);
                $tong[$mh] = bcadd($tong[$mh] ?? '0', $sl, 3);
            }
            foreach ($theoMH as $mh => $duLieu) {
                if (bccomp($tong[$mh] ?? '0', $duLieu['slYC'], 3) !== 0) {
                    throw new InvalidArgumentException('Tổng phân bổ phải đúng lượng yêu cầu: ' . $mh);
                }
            }
            $maNhom = [];
            foreach ($nhom as $r) {
                $kd = $this->khaDung($conn, $p['loaiXuat'], $r['mh'], $r['kh']);
                if (bccomp($kd['kho'][$r['kho']] ?? '0', $r['sl'], 3) < 0) {
                    throw new InvalidArgumentException('Số lượng tồn khả dụng đã thay đổi hoặc không đủ: ' . $r['mh'] . '/' . $r['kho']);
                }
                $sql = "SELECT t.maTK FROM PhanCongKho pc JOIN TaiKhoan t ON t.maTK=pc.maTK JOIN VaiTro v ON v.maVT=t.maVT WHERE pc.maKho=? AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $r['kho']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan36 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan36[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if (!$duLieuTruyVan36) {
                    throw new InvalidArgumentException('Kho chưa có NVQLK phụ trách.');
                }
                if (!isset($maNhom[$r['kho']])) {
                    $maNhom[$r['kho']] = taoMaTuanTu($conn, 'PhanBoXuatKho', 'maNhomDP', 'GNX');
                }
                $sql = "INSERT INTO PhanBoXuatKho(maPBX,maPYCX,maCTYX,maKho,maTKDP,maNhomDP,maKHSX,slDieuPhoi,trangThai) VALUES(?,?,?,?,?,?,?,?,'DA_DIEU_PHOI')";
                $thamSoTruyVan37 = [
                    taoMaTuanTu($conn, 'PhanBoXuatKho', 'maPBX', 'PBX'),
                    $id,
                    $r['ct'],
                    $r['kho'],
                    $taiKhoan['maTK'],
                    $maNhom[$r['kho']],
                    $r['kh'],
                    $r['sl']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssssss', $thamSoTruyVan37[0], $thamSoTruyVan37[1], $thamSoTruyVan37[2],
                $thamSoTruyVan37[3], $thamSoTruyVan37[4], $thamSoTruyVan37[5], $thamSoTruyVan37[6], $thamSoTruyVan37[7]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $sql = "UPDATE PhieuYCXuatKho SET trangThai='DA_DIEU_PHOI',tgDP=NOW() WHERE maPYCX=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if (!$luu) {
                mysqli_rollback($conn);
                return [
                    'phanBo' => array_values($nhom)
                ];
            }
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            if ($e instanceof mysqli_sql_exception && in_array($e->getCode(), [1213, 1205], true)) {
                throw new InvalidArgumentException('Tồn khả dụng đang được phiên khác cập nhật. Vui lòng tải lại bảng phân bổ.',
                0, $e);
            }
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function kiemTraXuat($conn, $taiKhoan, $nhom, $rows)
    {
        $this->khoaKho($conn);
        $sql = 'SELECT b.*,ct.maMH,p.loaiXuat,p.maDH,p.trangThai ttPhieu FROM PhanBoXuatKho b JOIN ChiTietYCXuat ct ON ct.maCTYX=b.maCTYX AND ct.maPYCX=b.maPYCX JOIN PhieuYCXuatKho p ON p.maPYCX=b.maPYCX WHERE b.maNhomDP=? ORDER BY b.maPBX FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $nhom);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan39 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan39[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $ds = $duLieuTruyVan39;
        if (!$ds || count(array_unique(array_column($ds, 'maKho'))) !== 1 || count(array_unique(array_column($ds, 'maPYCX'))) !== 1) {
            throw new InvalidArgumentException('Phần điều phối không hợp lệ.');
        }
        kiemTraPhanCongKho($conn, $taiKhoan, $ds[0]['maKho']);
        $map = [];
        $ton = [];
        foreach ($ds as $b) {
            if ($b['loaiXuat'] === 'XUAT_THANH_PHAM') {
                $this->kiemTraHanGiao($conn, $b['maDH']);
            }
            if ($b['trangThai'] !== 'DA_DIEU_PHOI' || $b['ttPhieu'] !== 'DA_DIEU_PHOI' || bccomp($b['slDaXuat'], '0',
            3) !== 0) {
                throw new InvalidArgumentException('Phần đã xuất hoặc đã thay đổi.');
            }
            $duLieuTruyVan40 = [];
            if ($b['loaiXuat'] === 'XUAT_THANH_PHAM') {
                $sql = 'SELECT maKHSX FROM KeHoachSX WHERE maKHSX=? AND maDH=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $b['maKHSX'], $b['maDH']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan40 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan40[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($b['loaiXuat'] === 'XUAT_THANH_PHAM' && !$duLieuTruyVan40) {
                throw new InvalidArgumentException('KHSX không khớp đơn hàng.');
            }
            $kd = $this->khaDung($conn, $b['loaiXuat'], $b['maMH'], $b['maKHSX'], $nhom);
            if (bccomp($kd['kho'][$b['maKho']] ?? '0', $b['slDieuPhoi'], 3) < 0) {
                throw new InvalidArgumentException('Tồn không đủ sau khi trừ các phần điều phối khác.');
            }
            $map[$b['maPBX']] = $b;
            foreach ($kd['ton'] as $t) {
                if ($t['maKho'] === $b['maKho']) {
                    $ton[$t['maTon']] = $t;
                }
            }
        }
        if (!is_array($rows) || count($rows) > 500) {
            throw new InvalidArgumentException('Dòng xuất không hợp lệ.');
        }
        $tong = [];
        $tongTon = [];
        $hopLe = [];
        foreach ($rows as $r) {
            if (($r['sl'] ?? '') === '' || ($r['sl'] ?? '') === '0') {
                continue;
            }
            $pb = kiemTraMaChungTu($r['pb'] ?? '');
            $mt = kiemTraMaChungTu($r['ton'] ?? '');
            $sl = kiemTraSoLuongDuong($r['sl'] ?? '');
            if (!isset($map[$pb], $ton[$mt]) || $map[$pb]['maMH'] !== $ton[$mt]['maMH'] || ($map[$pb]['loaiXuat'] === 'XUAT_THANH_PHAM' && $map[$pb]['maKHSX'] !== $ton[$mt]['maKHSX'])) {
                throw new InvalidArgumentException('Lô/vị trí không khớp dòng được giao.');
            }
            kiemTraSoLuongTheoDonVi($sl, $ton[$mt]['dvt']);
            $tong[$pb] = bcadd($tong[$pb] ?? '0', $sl, 3);
            $tongTon[$mt] = bcadd($tongTon[$mt] ?? '0', $sl, 3);
            $hopLe[] = [
                'pb' => $pb,
                'ton' => $mt,
                'sl' => $sl
            ];
        }
        foreach ($map as $pb => $b) {
            if (bccomp($tong[$pb] ?? '0', $b['slDieuPhoi'], 3) !== 0) {
                throw new InvalidArgumentException('Mỗi dòng phải xuất đúng đủ trong một lần.');
            }
        }
        foreach ($tongTon as $mt => $sl) {
            if (bccomp($sl, $ton[$mt]['slTon'], 3) > 0) {
                throw new InvalidArgumentException('Vượt tồn vật lý lô/vị trí.');
            }
        }
        return [
            'phan' => $ds,
            'ton' => $ton,
            'rows' => $hopLe
        ];
    }

    public function xuat($taiKhoan, $data, $xacNhan = false)
    {
        $ticket = $data['ticket'] ?? '';
        if ($xacNhan) {
            if (!is_string($ticket) || ($_SESSION['xuat_kho'][$ticket]['owner'] ?? '') !== $taiKhoan['maTK']) {
                throw new DomainException('Bản xem trước không hợp lệ.');
            }
            $data = $_SESSION['xuat_kho'][$ticket];
            if (isset($data['daLuu'])) {
                return $data['daLuu'];
            }
        }
        $nhom = kiemTraMaChungTu($data['nhom'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $v = $this->kiemTraXuat($conn, $taiKhoan, $nhom, $data['xuat'] ?? []);
            if (!$xacNhan) {
                mysqli_commit($conn);
                $ticket = bin2hex(random_bytes(16));
                $_SESSION['xuat_kho'][$ticket] = [
                    'owner' => $taiKhoan['maTK'],
                    'nhom' => $nhom,
                    'xuat' => $data['xuat']
                ];
                return $v + [
                    'ticket' => $ticket
                ];
            }
            $b = $v['phan'][0];
            $id = taoMaTuanTu($conn, 'PhieuXuatKho', 'maPX', $b['loaiXuat'] === 'XUAT_NGUYEN_LIEU' ? 'PXNL' : 'PXTP');
            $sql = "INSERT INTO PhieuXuatKho(maPX,ngayXuat,loaiXuat,trangThai,maPYCX,maKho,maDH,maTKLap) VALUES(?,NOW(),?,'DA_XAC_NHAN',?,?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $id, $b['loaiXuat'], $b['maPYCX'], $b['maKho'], $b['maDH'],
            $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($v['rows'] as $r) {
                $t = $v['ton'][$r['ton']];
                $sql = 'INSERT INTO ChiTietPhieuXuat(maCTPX,slXuat,maPX,maLo,maVTK,maPBX) VALUES(?,?,?,?,?,?)';
                $thamSoTruyVan42 = [
                    taoMaChungTu('EX'),
                    $r['sl'],
                    $id,
                    $t['maLo'],
                    $t['maVTK'],
                    $r['pb']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan42[0], $thamSoTruyVan42[1], $thamSoTruyVan42[2],
                $thamSoTruyVan42[3], $thamSoTruyVan42[4], $thamSoTruyVan42[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sql = 'UPDATE TonKho SET slTon=slTon-?,ngayCN=NOW() WHERE maTon=? AND slTon>=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sss', $r['sl'], $r['ton'], $r['sl']);
                mysqli_stmt_execute($stmt);
                $duLieuTruyVan43 = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($duLieuTruyVan43 !== 1) {
                    throw new RuntimeException('Tồn đã thay đổi.');
                }
            }
            $sql = "UPDATE PhanBoXuatKho SET slDaXuat=slDieuPhoi,trangThai='DA_XUAT_KHO' WHERE maNhomDP=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $nhom);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sql = "SELECT maPBX FROM PhanBoXuatKho WHERE maPYCX=? AND trangThai='DA_DIEU_PHOI'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $b['maPYCX']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan45 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan45[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan45) {
                $sql = "SELECT maPBX FROM PhanBoXuatKho WHERE maPYCX=? AND trangThai='HUY'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $b['maPYCX']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan46 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan46[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $huy = $duLieuTruyVan46;
                $sql = 'UPDATE PhieuYCXuatKho SET trangThai=? WHERE maPYCX=?';
                $thamSoTruyVan47 = [$huy ? 'HUY' : 'DA_XUAT_KHO', $b['maPYCX']];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $thamSoTruyVan47[0], $thamSoTruyVan47[1]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            $_SESSION['xuat_kho'][$ticket]['daLuu'] = $id;
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
    // Đọc loại từ chứng từ thật cho các đường dẫn chi tiết cũ chưa có tham số loại.

    public function xacDinhLoaiChungTu($id, $nhom, $maDH = '')
    {
        if ($maDH !== '') {
            return 'thanh_pham';
        }
        if ($id === '' && $nhom === '') {
            return '';
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $sql = 'SELECT loaiXuat loai FROM PhieuYCXuatKho WHERE maPYCX=? UNION SELECT p.loaiXuat FROM PhanBoXuatKho b JOIN PhieuYCXuatKho p ON p.maPYCX=b.maPYCX WHERE b.maNhomDP=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $id, $nhom);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan48 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan48[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $rows = $duLieuTruyVan48;
            if (count($rows) > 1) {
                throw new DomainException('Chứng từ không có loại nghiệp vụ thống nhất.');
            }
            $types = [
                'NHAP_NGUYEN_LIEU' => 'nguyen_lieu',
                'XUAT_NGUYEN_LIEU' => 'nguyen_lieu',
                'NHAP_THANH_PHAM' => 'thanh_pham',
                'XUAT_THANH_PHAM' => 'thanh_pham',
                'NHAP_HANG_LOI' => 'hang_loi'
            ];
            return $types[$rows[0]['loai'] ?? ''] ?? '';
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
