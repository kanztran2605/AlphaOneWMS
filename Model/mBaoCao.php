<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
class clsMBaoCao
{
    public function layBoLoc()
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $kho = mysqli_query($conn, "SELECT maKho,tenKho FROM Kho WHERE trangThai='HOAT_DONG' ORDER BY maKho");
            $hang = mysqli_query($conn, "SELECT maMH,tenMH,dvt FROM MatHang WHERE trangThai='DANG_KINH_DOANH' ORDER BY maMH");
            $danhSachKho = [];
            while ($dong = mysqli_fetch_assoc($kho)) {
                $danhSachKho[] = $dong;
            }
            $danhSachHang = [];
            while ($dong = mysqli_fetch_assoc($hang)) {
                $danhSachHang[] = $dong;
            }
            // Đọc cả hàng ngừng kinh doanh để giao dịch lịch sử không mất nhóm.
            $kq = mysqli_query($conn, "SELECT m.maMH,m.tenMH,m.dvt,
                CASE WHEN s.maMH IS NULL THEN 0 ELSE 1 END laThanhPham,
                GROUP_CONCAT(DISTINCT km.maKho ORDER BY km.maKho) dsKho
                FROM MatHang m LEFT JOIN SanPham s ON s.maMH=m.maMH
                LEFT JOIN KhoMatHang km ON km.maMH=m.maMH
                GROUP BY m.maMH,m.tenMH,m.dvt,s.maMH ORDER BY m.maMH");
            $danhMuc = mysqli_fetch_all($kq, MYSQLI_ASSOC);
            return [
                'dsKho' => $danhSachKho,
                'dsMatHang' => $danhSachHang,
                'danhMucBieuDo' => $danhMuc
            ];
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function dieuKienLoc($maKho, $maMH, & $thamSo, $tienTo = 'b')
    {
        $dieuKien = [];
        if ($maKho !== '') {
            $dieuKien[] = $tienTo . '.maKho=?';
            $thamSo[] = $maKho;
        }
        if ($maMH !== '') {
            $dieuKien[] = $tienTo . '.maMH=?';
            $thamSo[] = $maMH;
        }
        if ($dieuKien) {
            return ' WHERE ' . implode(' AND ', $dieuKien);
        } else {
            return '';
        }
    }

    public function layBaoCao($maKho, $maMH, $tuNgay, $denNgay)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $nguonKhoa = "(SELECT v.maKho,l.maMH FROM TonKho t
                JOIN ViTriKho v ON v.maVTK=t.maVTK JOIN LoHang l ON l.maLo=t.maLo
                UNION SELECT maKho,maMH FROM vw_BienDongNhapXuatTon)";
            // Nhật ký phải đối chiếu được với số dư hiện tại trước khi tính ngược số dư lịch sử.
            $thamSo = [];
            $where = $this->dieuKienLoc($maKho, $maMH, $thamSo, 'b');
            $sqlLenh = "SELECT b.maKho,b.maMH,
                COALESCE(t.slTon,0) slTon,COALESCE(n.slBienDong,0) slBienDong
                FROM $nguonKhoa b
                LEFT JOIN (SELECT v.maKho,l.maMH,SUM(t.slTon) slTon FROM TonKho t
                    JOIN ViTriKho v ON v.maVTK=t.maVTK JOIN LoHang l ON l.maLo=t.maLo
                    GROUP BY v.maKho,l.maMH) t ON t.maKho=b.maKho AND t.maMH=b.maMH
                LEFT JOIN (SELECT maKho,maMH,SUM(slBienDong) slBienDong FROM vw_BienDongNhapXuatTon
                    GROUP BY maKho,maMH) n ON n.maKho=b.maKho AND n.maMH=b.maMH$where";
            $thamSoTruyVan1 = $thamSo;
            $stmt = mysqli_prepare($conn, $sqlLenh);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan1)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan1)), ... $thamSoTruyVan1);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $doiChieu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $doiChieu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($doiChieu as $dong) {
                if (bccomp($dong['slTon'], $dong['slBienDong'], 3) !== 0) {
                    throw new UnexpectedValueException('Không đủ dữ liệu để tính báo cáo nhập – xuất – tồn kho trong khoảng thời gian đã chọn.');
                }
            }
            $ketThuc = (new DateTimeImmutable($denNgay))->modify('+1 day')->format('Y-m-d');
            $thamSo = [
                $tuNgay,
                $tuNgay,
                $ketThuc,
                $tuNgay,
                $ketThuc,
                $tuNgay,
                $ketThuc,
                $ketThuc
            ];
            $where = $this->dieuKienLoc($maKho, $maMH, $thamSo, 'b');
            $sql = "SELECT b.maKho,k.tenKho,b.maMH,m.tenMH,m.dvt,
                COALESCE(SUM(CASE WHEN x.ngayPhatSinh<? THEN x.slBienDong ELSE 0 END),0) tonDau,
                COALESCE(SUM(CASE WHEN x.ngayPhatSinh>=? AND x.ngayPhatSinh<? AND x.loaiBienDong='NHAP' THEN x.slBienDong ELSE 0 END),0) slNhap,
                COALESCE(SUM(CASE WHEN x.ngayPhatSinh>=? AND x.ngayPhatSinh<? AND x.loaiBienDong='XUAT' THEN -x.slBienDong ELSE 0 END),0) slXuat,
                COALESCE(SUM(CASE WHEN x.ngayPhatSinh>=? AND x.ngayPhatSinh<? AND x.loaiBienDong='DIEU_CHINH' THEN x.slBienDong ELSE 0 END),0) slDieuChinh,
                COALESCE(SUM(CASE WHEN x.ngayPhatSinh<? THEN x.slBienDong ELSE 0 END),0) tonCuoi
                FROM $nguonKhoa b JOIN Kho k ON k.maKho=b.maKho JOIN MatHang m ON m.maMH=b.maMH
                LEFT JOIN vw_BienDongNhapXuatTon x ON x.maKho=b.maKho AND x.maMH=b.maMH$where
                GROUP BY b.maKho,k.tenKho,b.maMH,m.tenMH,m.dvt ORDER BY b.maKho,b.maMH";
            $thamSoTruyVan2 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan2)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan2)), ... $thamSoTruyVan2);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $bang = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $bang[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($bang as & $dong) {
                foreach ([
                    'tonDau',
                    'slNhap',
                    'slXuat',
                    'slDieuChinh',
                    'tonCuoi'
                ] as $cot) {
                    $dong[$cot] = bcadd($dong[$cot], '0', 3);
                }
                $doiChieuCuoi = bcadd(bcsub(bcadd($dong['tonDau'], $dong['slNhap'], 3), $dong['slXuat'], 3), $dong['slDieuChinh'],
                3);
                if (bccomp($doiChieuCuoi, $dong['tonCuoi'], 3) !== 0 || bccomp($dong['tonDau'], '0', 3) < 0 || bccomp($dong['tonCuoi'],
                '0', 3) < 0) {
                    throw new UnexpectedValueException('Dữ liệu nhập – xuất – tồn chưa nhất quán. Không thể hoàn tất báo cáo.');
                }
            }
            unset($dong);
            $thamSoBieuDo = [];
            $whereBieuDo = $this->dieuKienLoc($maKho, $maMH, $thamSoBieuDo, 'x');
            $whereBieuDo .= $whereBieuDo === '' ? ' WHERE ' : ' AND ';
            $whereBieuDo .= "x.ngayPhatSinh>=? AND x.ngayPhatSinh<? AND x.loaiBienDong IN ('NHAP','XUAT')";
            $thamSoBieuDo[] = $tuNgay;
            $thamSoBieuDo[] = $ketThuc;
            $sqlLenh = "SELECT DATE(x.ngayPhatSinh) ngay,x.maMH,m.tenMH,m.dvt,
                SUM(CASE WHEN x.loaiBienDong='NHAP' THEN x.slBienDong ELSE 0 END) slNhap,
                SUM(CASE WHEN x.loaiBienDong='XUAT' THEN -x.slBienDong ELSE 0 END) slXuat
                FROM vw_BienDongNhapXuatTon x JOIN MatHang m ON m.maMH=x.maMH$whereBieuDo
                GROUP BY DATE(x.ngayPhatSinh),x.maMH,m.tenMH,m.dvt ORDER BY x.maMH,ngay";
            $thamSoTruyVan3 = $thamSoBieuDo;
            $stmt = mysqli_prepare($conn, $sqlLenh);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan3)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan3)), ... $thamSoTruyVan3);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $bieuDo = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $bieuDo[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return [
                'bang' => $bang,
                'bieuDo' => $bieuDo
            ];
        } finally {
            $p->dongketnoi($conn);
        }
    }
}
