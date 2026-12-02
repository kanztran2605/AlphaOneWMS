<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMTraCuuHangLo
{
    public function traCuu($taiKhoan, $boLoc)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, [
                'GD',
                'NVDPK',
                'NVQLK',
                'QC'
            ]);
            $where = ['1=1'];
            $params = [];
            if ($taiKhoan['maVT'] === 'NVQLK') {
                $where[] = 'EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=v.maKho AND pc.maTK=?)';
                $params[] = $taiKhoan['maTK'];
            }
            foreach ([
                'maMH' => 'm.maMH',
                'maLo' => 'l.maLo',
                'maKho' => 'v.maKho',
                'maVTK' => 'v.maVTK',
                'trangThai' => 'm.trangThai'
            ] as $k => $cot) {
                if ($boLoc[$k] !== '') {
                    $where[] = $cot . '=?';
                    $params[] = $boLoc[$k];
                }
            }
            foreach ([
                'tu_khoa' => 'm.tenMH',
                'mau' => 'sp.mau',
                'loaiDau' => 'sp.loaiDau'
            ] as $k => $cot) {
                if ($boLoc[$k] !== '') {
                    $where[] = $cot . ' LIKE ?';
                    $params[] = '%' . $boLoc[$k] . '%';
                }
            }
            if ($boLoc['loaiHang'] === 'SAN_PHAM') {
                $where[] = 'sp.maMH IS NOT NULL';
            }
            if ($boLoc['loaiHang'] === 'NGUYEN_LIEU') {
                $where[] = 'EXISTS(SELECT 1 FROM NguyenLieu n WHERE n.maMH=m.maMH)';
            }
            if ($boLoc['tu_ngay'] !== '') {
                $where[] = 'l.ngayKhaiBao>=? AND l.ngayKhaiBao<=?';
                $params[] = $boLoc['tu_ngay'];
                $params[] = $boLoc['den_ngay'];
            }
            $sqlLenh = "SELECT m.*,l.maLo,l.ngayKhaiBao,l.ngaySX,l.hsd,l.trangThai trangThaiLo,l.maKHSX,khsx.maDH,
                sp.mau,sp.loaiDau,sp.kieuVo,sp.loaiMuc,sp.coChe,
                t.slTon,t.ngayCN,v.maKho,k.tenKho,v.maVTK,v.khuVuc
                FROM MatHang m LEFT JOIN SanPham sp ON sp.maMH=m.maMH
                LEFT JOIN LoHang l ON l.maMH=m.maMH LEFT JOIN KeHoachSX khsx ON khsx.maKHSX=l.maKHSX
                LEFT JOIN TonKho t ON t.maLo=l.maLo LEFT JOIN ViTriKho v ON v.maVTK=t.maVTK LEFT JOIN Kho k ON k.maKho=v.maKho
                WHERE " . implode(' AND ',
            $where) . ' ORDER BY m.maMH,l.maLo,v.maKho,v.maVTK';
            $thamSoTruyVan1 = $params;
            $stmt = mysqli_prepare($conn, $sqlLenh);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan1)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan1)), ... $thamSoTruyVan1);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan1 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan1[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $rows = $duLieuTruyVan1;
            $hang = [];
            foreach ($rows as $r) {
                if (!isset($hang[$r['maMH']])) {
                    $hang[$r['maMH']] = $r;
                    $hang[$r['maMH']]['tongTon'] = '0';
                }
                $hang[$r['maMH']]['tongTon'] = bcadd($hang[$r['maMH']]['tongTon'], $r['slTon'] ?? '0', 3);
            }
            $lichSu = [];
            if ($boLoc['maLo'] !== '') {
                $sql = "SELECT b.* FROM vw_BienDongNhapXuatTon b WHERE maLo=?";
                $p = [$boLoc['maLo']];
                if ($taiKhoan['maVT'] === 'NVQLK') {
                    $sql .= ' AND EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=b.maKho AND pc.maTK=?)';
                    $p[] = $taiKhoan['maTK'];
                }
                $sqlLenh = $sql . ' ORDER BY ngayPhatSinh DESC';
                $thamSoTruyVan2 = $p;
                $stmt = mysqli_prepare($conn, $sqlLenh);
                // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
                if (!empty($thamSoTruyVan2)) {
                    mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan2)), ... $thamSoTruyVan2);
                }
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan2 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan2[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $lichSu = $duLieuTruyVan2;
            }
            $duLieuTruyVan3 = [];
            if ($taiKhoan['maVT'] === 'NVQLK') {
                $sqlLenh = 'SELECT k.maKho,k.tenKho FROM Kho k JOIN PhanCongKho p ON p.maKho=k.maKho WHERE p.maTK=?';
                $stmt = mysqli_prepare($conn, $sqlLenh);
                mysqli_stmt_bind_param($stmt, 's', $taiKhoan['maTK']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan3 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan3[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            $duLieuTruyVan4 = [];
            if ($taiKhoan['maVT'] !== 'NVQLK') {
                $sqlLenh = 'SELECT maKho,tenKho FROM Kho ORDER BY maKho';
                $stmt = mysqli_prepare($conn, $sqlLenh);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan4 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan4[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($taiKhoan['maVT'] === 'NVQLK') {
                $kho = $duLieuTruyVan3;
            } else {
                $kho = $duLieuTruyVan4;
            }
            return [
                'dsHang' => array_values($hang),
                'dsLo' => $rows,
                'lichSu' => $lichSu,
                'dsKho' => $kho
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
