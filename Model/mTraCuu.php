<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMTraCuu
{
    public function layKho($taiKhoan)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, [
                'GD',
                'NVDPK',
                'NVQLK'
            ]);
            if ($tk['maVT'] === 'NVQLK') {
                $sql = 'SELECT k.maKho,k.tenKho FROM Kho k JOIN PhanCongKho pc ON pc.maKho=k.maKho WHERE pc.maTK=? ORDER BY k.maKho';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $tk['maTK']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan1 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan1[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                return $duLieuTruyVan1;
            }
            $sql = 'SELECT maKho,tenKho FROM Kho ORDER BY maKho';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan2 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan2[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return $duLieuTruyVan2;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function nguon($loai)
    {
        // Chỉ hai bộ tên SQL cố định; không ghép tên bảng từ đầu vào người dùng.
        if ($loai === 'nhap') {
            return [
                'ma' => 'maPN',
                'ngay' => 'ngayNhap',
                'loai' => 'loaiNhap',
                'nguon' => 'maPYCN',
                'ct' => 'ChiTietPhieuNhap',
                'sl' => 'slNhap',
                'extra' => 'ncc.maNCC,ncc.tenNCC,kh.maKHSX,kh.maDH',
                'from' => " FROM PhieuNhapKho p JOIN Kho k ON k.maKho=p.maKho JOIN TaiKhoan t ON t.maTK=p.maTKLap
                    LEFT JOIN PhieuYCNhapKho yc ON yc.maPYCN=p.maPYCN LEFT JOIN ChiTietKHSX sx ON sx.maCTKHSX=yc.maCTKHSX
                    LEFT JOIN DonBoSungNL bs ON bs.maDBS=yc.maDBS LEFT JOIN KeHoachSX kh ON kh.maKHSX=COALESCE(sx.maKHSX,bs.maKHSX)
                    LEFT JOIN NhaCungCap ncc ON ncc.maNCC=COALESCE(p.maNCC,yc.maNCC)"
            ];
        }
        if ($loai !== 'xuat') {
            throw new InvalidArgumentException('Loại lịch sử không hợp lệ.');
        }
        return [
            'ma' => 'maPX',
            'ngay' => 'ngayXuat',
            'loai' => 'loaiXuat',
            'nguon' => 'maPYCX',
            'ct' => 'ChiTietPhieuXuat',
            'sl' => 'slXuat',
            'extra' => 'NULL maNCC,NULL tenNCC,kh.maKHSX,COALESCE(p.maDH,yc.maDH,kh.maDH) maDH',
            'from' => " FROM PhieuXuatKho p JOIN Kho k ON k.maKho=p.maKho JOIN TaiKhoan t ON t.maTK=p.maTKLap
                LEFT JOIN PhieuYCXuatKho yc ON yc.maPYCX=p.maPYCX LEFT JOIN ChiTietKHSX sx ON sx.maCTKHSX=yc.maCTKHSX
                LEFT JOIN KeHoachSX kh ON kh.maKHSX=COALESCE(yc.maKHSX,sx.maKHSX)"
        ];
    }

    private function gioiHanKho($taiKhoan, & $params)
    {
        if ($taiKhoan['maVT'] === 'NVQLK') {
            $params[] = $taiKhoan['maTK'];
            return ' AND EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=p.maKho AND pc.maTK=?)';
        }
        return '';
    }

    public function layDanhSach($taiKhoan, $loc)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, [
                'GD',
                'NVDPK',
                'NVQLK'
            ]);
            $s = $this->nguon($loc['loai']);
            $params = [];
            $where = ' WHERE 1=1' . $this->gioiHanKho($tk, $params);
            if ($loc['che_do'] === 'lich_su') {
                $where .= " AND p.trangThai='DA_XAC_NHAN'";
            } elseif ($loc['trangThai'] !== '') {
                $where .= ' AND p.trangThai=?';
                $params[] = $loc['trangThai'];
            }
            foreach ([
                'maKho' => 'p.maKho',
                'maMH' => 'm.maMH',
                'maLo' => 'l.maLo'
            ] as $ten => $cot) {
                if ($loc[$ten] !== '') {
                    $where .= ' AND ' . $cot . '=?';
                    $params[] = $loc[$ten];
                }
            }
            if ($loc['tu_ngay'] !== '') {
                $where .= ' AND p.' . $s['ngay'] . ' BETWEEN ? AND ?';
                $params[] = $loc['tu_ngay'] . ' 00:00:00';
                $params[] = $loc['den_ngay'] . ' 23:59:59';
            }
            $from = $s['from'] . ' LEFT JOIN ' . $s['ct'] . ' ct ON ct.' . $s['ma'] . '=p.' . $s['ma'] . ' LEFT JOIN LoHang l ON l.maLo=ct.maLo LEFT JOIN MatHang m ON m.maMH=l.maMH LEFT JOIN ViTriKho vt ON vt.maVTK=ct.maVTK';
            $sqlLenh = 'SELECT COUNT(*) n' . $from . $where;
            $thamSoTruyVan3 = $params;
            $stmt = mysqli_prepare($conn, $sqlLenh);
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
            $tong = (int) $duLieuTruyVan3[0]['n'];
            $soTrang = max(1, (int) ceil($tong / 50));
            $trang = min($loc['trang'], $soTrang);
            $sql = 'SELECT p.' . $s['ma'] . ' maPhieu,p.' . $s['nguon'] . ' maNguon,p.' . $s['ngay'] . ' ngay,p.' . $s['loai'] . ' loai,
                p.trangThai,p.maKho,k.tenKho,p.maTKLap,t.tenDN nguoiLap,l.maLo,m.maMH,m.tenMH,m.dvt,
                ct.maVTK,vt.tenVTK,vt.khuVuc,ct.' . $s['sl'] . ' soLuong,' . $s['extra'] . $from . $where . ' ORDER BY p.' . $s['ngay'] . ' DESC,p.' . $s['ma'] . ' DESC,ct.maLo,ct.maVTK LIMIT 50 OFFSET ?';
            $params[] = (string)(($trang - 1) * 50);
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
            return [
                'dsPhieu' => $duLieuTruyVan4,
                'tong' => $tong,
                'trang' => $trang,
                'soTrang' => $soTrang
            ];
        } finally {
            $p->dongketnoi($conn);
        }
    }

    public function layChiTiet($taiKhoan, $loai, $id, $nguon)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, [
                'GD',
                'NVDPK',
                'NVQLK'
            ]);
            $s = $this->nguon($loai);
            $params = [$id, $nguon];
            $where = ' WHERE p.' . $s['ma'] . '=? AND p.' . $s['nguon'] . '=?' . $this->gioiHanKho($tk, $params);
            $sql = 'SELECT p.*,p.' . $s['ma'] . ' maPhieu,p.' . $s['ngay'] . ' ngay,p.' . $s['loai'] . ' loai,
                p.' . $s['nguon'] . ' maNguon,k.tenKho,p.maTKLap,t.tenDN nguoiLap,' . $s['extra'] . $s['from'] . $where;
            $thamSoTruyVan5 = $params;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan5)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan5)), ... $thamSoTruyVan5);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $ds = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $ds[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (count($ds) !== 1) {
                throw new OutOfBoundsException('Không tìm thấy phiếu trong phạm vi kho được phép.');
            }
            $duLieuTruyVan6 = [];
            if ($loai === 'nhap') {
                $sql = 'SELECT COUNT(*) n FROM PhieuNhapKho WHERE maPN=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan6 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan6[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($loai === 'nhap' && (int) $duLieuTruyVan6[0]['n'] !== 1) {
                throw new RuntimeException('Mã phiếu nhập bị trùng nguồn; cần đối chiếu.');
            }
            $phieu = $ds[0];
            $sql = 'SELECT ct.*,ct.' . $s['sl'] . ' soLuong,l.maMH,m.tenMH,m.dvt,v.tenVTK,v.khuVuc,v.maKho FROM ' . $s['ct'] . ' ct
                JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH JOIN ViTriKho v ON v.maVTK=ct.maVTK
                WHERE ct.' . $s['ma'] . '=? AND v.maKho=? ORDER BY ct.maLo,ct.maVTK';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $id, $phieu['maKho']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan7 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan7[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $phieu['chiTiet'] = $duLieuTruyVan7;
            return $phieu;
        } finally {
            $p->dongketnoi($conn);
        }
    }
}
