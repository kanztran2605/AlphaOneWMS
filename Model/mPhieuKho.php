<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMPhieuKho
{
    private function layNhomDieuPhoi($conn, $ma, $taiKhoan, $lock = false)
    {
        $sql = 'SELECT pb.*,ct.maLo,l.maMH FROM PhanBoNhapKho pb JOIN ChiTietYCNhap ct
            ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN JOIN LoHang l ON l.maLo=ct.maLo
            WHERE pb.maNhomDP=? ORDER BY pb.maPBN' . ($lock ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $ma);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $danhSach = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $danhSach[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$danhSach || count(array_unique(array_column($danhSach, 'maKho'))) !== 1 || count(array_unique(array_column($danhSach,
        'maPYCN'))) !== 1) {
            throw new InvalidArgumentException('Phần điều phối không tồn tại hoặc sai nguồn/kho.');
        }
        kiemTraPhanCongKho($conn, $taiKhoan, $danhSach[0]['maKho']);
        return $danhSach;
    }

    public function layDuLieu($taiKhoan, $ma = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $thamSo = [];
            $dieuKien = '';
            if ($taiKhoan['maVT'] !== 'ADMIN') {
                $dieuKien = ' AND EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=pb.maKho AND pc.maTK=?)';
                $thamSo[] = $taiKhoan['maTK'];
            }
            $sql = "SELECT pb.*,ct.maLo,l.maMH,m.tenMH,m.dvt,k.maKHSX,kh.maDH FROM PhanBoNhapKho pb
                JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN
                JOIN PhieuYCNhapKho p ON p.maPYCN=pb.maPYCN JOIN ChiTietKHSX k ON k.maCTKHSX=p.maCTKHSX
                LEFT JOIN KeHoachSX kh ON kh.maKHSX=k.maKHSX
                JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
                WHERE p.loaiNhap='NHAP_THANH_PHAM' AND pb.trangThai='DA_DIEU_PHOI' AND pb.slDaNhap<pb.slDieuPhoi" . $dieuKien . ' ORDER BY pb.maNhomDP,pb.maPBN';
            $thamSoTruyVan2 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan2)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan2)), ... $thamSoTruyVan2);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $danhSach = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $danhSach[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $duLieuNhap = [
                'dsPhan' => $danhSach,
                'nhom' => [],
                'phieu' => null,
                'phieuNhap' => null,
                'dsViTri' => []
            ];
            if ($ma !== '') {
                $sql = "SELECT p.*,k.tenKho FROM PhieuNhapKho p JOIN Kho k ON k.maKho=p.maKho WHERE p.maPN=? AND p.loaiNhap='NHAP_THANH_PHAM'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $ma);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $pn = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $pn[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if ($pn) {
                    kiemTraPhanCongKho($conn, $taiKhoan, $pn[0]['maKho']);
                    $duLieuNhap['phieuNhap'] = $pn[0];
                    $sql = 'SELECT ct.*,v.tenVTK,v.khuVuc,l.maMH,m.dvt FROM ChiTietPhieuNhap ct
                        JOIN ViTriKho v ON v.maVTK=ct.maVTK
                        JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
                        WHERE ct.maPN=? ORDER BY ct.maCTPN';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $ma);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan4 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan4[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $duLieuNhap['chiTietNhap'] = $duLieuTruyVan4;
                } else {
                    $duLieuNhap['nhom'] = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan);
                    $dong = $duLieuNhap['nhom'][0];
                    $duLieuNhap['phieu'] = layPhieuYeuCauThanhPham($conn, $dong['maPYCN'], $taiKhoan);
                    $duLieuNhap['dsViTri'] = tinhSucChuaKho($conn, $dong['maKho'], $dong['maMH'])['viTri'];
                }
            }
            return $duLieuNhap;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function kiemTraNhapKho($conn, $taiKhoan, $ma, $danhSachDong)
    {
        if (!is_array($danhSachDong) || count($danhSachDong) > 100) {
            throw new InvalidArgumentException('Bảng nhập không hợp lệ.');
        }
        $nguon = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan);
        $phieu = layPhieuYeuCauThanhPham($conn, $nguon[0]['maPYCN'], $taiKhoan, true);
        kiemTraNguonKiemDinh($phieu);
        $nhom = $this->layNhomDieuPhoi($conn, $ma, $taiKhoan, true);
        $dongDau = $nhom[0];
        if ($phieu['trangThai'] !== 'DA_DIEU_PHOI') {
            throw new InvalidArgumentException('Phiếu không còn được phép nhập.');
        }
        $cauSQL = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
        $stmt = mysqli_prepare($conn, $cauSQL);
        mysqli_stmt_bind_param($stmt, 's', $dongDau['maKho']);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan5 = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan5[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $cap = tinhSucChuaKho($conn, $dongDau['maKho'], $dongDau['maMH']);
        if (bccomp($cap['trong'], $cap['giuCho'], 3) < 0) {
            throw new InvalidArgumentException('Sức chứa đã thay đổi, không đủ cho lượng đang giữ chỗ.');
        }
        $phanBoTheoMa = [];
        foreach ($nhom as $dong) {
            $phanBoTheoMa[$dong['maPBN']] = $dong;
        }
        $viTriTheoMa = [];
        foreach ($cap['viTri'] as $ketQua) {
            $viTriTheoMa[$ketQua['maVTK']] = $ketQua;
        }
        $tongTheoPhanBo = [];
        $tongTheoViTri = [];
        $dongHopLe = [];
        foreach ($danhSachDong as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Dòng nhập sai cấu trúc.');
            }
            if (($row['sl'] ?? '') === '' || ($row['sl'] ?? '') === '0') {
                continue;
            }
            $maPhanBo = kiemTraMaChungTu($row['pb'] ?? '');
            $maViTri = kiemTraMaChungTu($row['vt'] ?? '');
            $soLuong = kiemTraSoLuongBut($row['sl'] ?? '');
            if (!isset($phanBoTheoMa[$maPhanBo]) || $phanBoTheoMa[$maPhanBo]['trangThai'] !== 'DA_DIEU_PHOI') {
                throw new InvalidArgumentException('Phần/lô không thuộc phần được giao hoặc đã hoàn tất.');
            }
            if (!isset($viTriTheoMa[$maViTri])) {
                throw new InvalidArgumentException('Vị trí sai kho/khu hoặc ngừng hoạt động.');
            }
            $tongTheoPhanBo[$maPhanBo] = ($tongTheoPhanBo[$maPhanBo] ?? 0) + $soLuong;
            $tongTheoViTri[$maViTri] = ($tongTheoViTri[$maViTri] ?? 0) + $soLuong;
            $key = $maPhanBo . '|' . $maViTri;
            if (!isset($dongHopLe[$key])) {
                $dongHopLe[$key] = [
                    'pb' => $maPhanBo,
                    'vt' => $maViTri,
                    'sl' => 0,
                    'lo' => $phanBoTheoMa[$maPhanBo]['maLo']
                ];
            }
            $dongHopLe[$key]['sl'] += $soLuong;
        }
        if (!$dongHopLe) {
            throw new InvalidArgumentException('Cần ít nhất một dòng có số thực nhập dương.');
        }
        foreach ($tongTheoPhanBo as $maPhanBo => $soLuong) {
            if (bccomp((string) $soLuong, bcsub($phanBoTheoMa[$maPhanBo]['slDieuPhoi'], $phanBoTheoMa[$maPhanBo]['slDaNhap'],
            3), 3) > 0) {
                throw new InvalidArgumentException('Tổng các vị trí vượt số còn được nhập của đúng phần/lô.');
            }
            $chiTiet = [];
            foreach ($phieu['chiTiet'] as $dongChiTiet) {
                if ($dongChiTiet['maCTYN'] === $phanBoTheoMa[$maPhanBo]['maCTYN']) {
                    $chiTiet[] = $dongChiTiet;
                }
            }
            $sql = 'SELECT slDieuPhoi FROM PhanBoNhapKho WHERE maPYCN=? AND maCTYN=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $phieu['maPYCN'], $phanBoTheoMa[$maPhanBo]['maCTYN']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan6 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan6[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $all = tinhTongSoLuong($duLieuTruyVan6, 'slDieuPhoi');
            if (!$chiTiet || bccomp($all, $chiTiet[0]['slDat'], 3) > 0) {
                throw new InvalidArgumentException('Phân bổ vượt lượng QC đạt.');
            }
        }
        foreach ($tongTheoViTri as $maViTri => $soLuong) {
            if (bccomp((string) $soLuong, $viTriTheoMa[$maViTri]['conLai'], 3) > 0) {
                throw new InvalidArgumentException('Vị trí không đủ sức chứa.');
            }
        }
        return [
            'rows' => array_values($dongHopLe),
            'sumPB' => $tongTheoPhanBo,
            'nhom' => $nhom,
            'phieu' => $phieu,
            'kho' => $dongDau['maKho']
        ];
    }

    public function xemTruoc($taiKhoan, $duLieuNhap)
    {
        $ma = kiemTraMaChungTu($duLieuNhap['id'] ?? '');
        $danhSachDong = $duLieuNhap['nhap'] ?? [];
        $ghiChu = kiemTraVanBan($duLieuNhap['ghiChu'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $nguoiThucHien = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $ketQuaXemTruoc = $this->kiemTraNhapKho($conn, $nguoiThucHien, $ma, $danhSachDong);
            mysqli_commit($conn);
            $daBatDau = false;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
        $maXemTruoc = bin2hex(random_bytes(16));
        $_SESSION['tp_nhap'][$maXemTruoc] = [
            'owner' => $taiKhoan['maTK'],
            'id' => $ma,
            'rows' => $danhSachDong,
            'note' => $ghiChu
        ];
        // Giữ ít phiên xem trước gần nhất, không ghi chứng từ hay tồn kho tại bước này.
        if (count($_SESSION['tp_nhap']) > 20) {
            array_shift($_SESSION['tp_nhap']);
        }
        return [
            'previewNhap' => $ketQuaXemTruoc + [
                'ticket' => $maXemTruoc
            ]
        ];
    }
    // Chỉ kết thúc khi đủ sản lượng QC đạt và đã xác nhận nhập kho.

    private function capNhatKeHoachHoanThanh($conn, $maPhieuYeuCau)
    {
        $sql = "SELECT k.maKHSX,k.trangThai
            FROM PhieuYCNhapKho p
            JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX
            JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
            WHERE p.maPYCN=? AND p.loaiNhap='NHAP_THANH_PHAM'
            FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maPhieuYeuCau);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $nguon = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $nguon[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if ($nguon) {
            $this->capNhatTrangThaiHoanThanh($conn, $nguon[0]['maKHSX']);
        }
    }
    // Dùng trong transaction xác nhận nhập, hoặc công cụ đối chiếu chứng từ cũ.

    public function capNhatTrangThaiHoanThanh($conn, $maKHSX)
    {
        $sql = 'SELECT trangThai FROM KeHoachSX WHERE maKHSX=? FOR UPDATE';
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
        $ds = $duLieuTruyVan8;
        if (!$ds || $ds[0]['trangThai'] !== 'SAN_SANG_SX') {
            return false;
        }
        $sql = 'SELECT maCTKHSX,maMH,slSX FROM ChiTietKHSX WHERE maKHSX=? FOR UPDATE';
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
        $noiDung = $duLieuTruyVan9;
        if (!$noiDung) {
            return false;
        }
        foreach ($noiDung as $dong) {
            if (bccomp($dong['slSX'], '0', 3) <= 0) {
                return false;
            }
            $sql = "SELECT y.*,p.trangThai,p.maTKQC,p.ngayKD,l.maKHSX,l.maMH
                FROM ChiTietYCNhap y JOIN PhieuYCNhapKho p ON p.maPYCN=y.maPYCN
                JOIN LoHang l ON l.maLo=y.maLo
                WHERE p.maCTKHSX=? AND p.loaiNhap='NHAP_THANH_PHAM' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $dong['maCTKHSX']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan10 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan10[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $cacDong = $duLieuTruyVan10;
            $dat = '0';
            if (!$cacDong) {
                return false;
            }
            foreach ($cacDong as $y) {
                if ($y['maMH'] !== $dong['maMH'] || $y['maKHSX'] !== $maKHSX || $y['trangThai'] !== 'DA_NHAP_KHO' || !$y['maTKQC'] || !$y['ngayKD'] || $y['slDat'] === null) {
                    return false;
                }
                try {
                    $phieuQC = layPhieuYeuCauThanhPham($conn, $y['maPYCN'], [
                        'maVT' => 'ADMIN'
                    ], true);
                    kiemTraNguonKiemDinh($phieuQC);
                } catch (InvalidArgumentException $e) {
                    return false;
                }
                $sql = "SELECT COALESCE(SUM(n.slNhap),0) sl FROM ChiTietPhieuNhap n
                    JOIN PhieuNhapKho pn ON pn.maPN=n.maPN
                    JOIN PhanBoNhapKho b ON b.maPBN=n.maPBN AND b.maPYCN=pn.maPYCN
                    WHERE b.maCTYN=? AND n.maLo=? AND pn.loaiNhap='NHAP_THANH_PHAM' AND pn.trangThai='DA_XAC_NHAN'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $y['maCTYN'], $y['maLo']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan11 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan11[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $nhap = $duLieuTruyVan11[0]['sl'];
                if (bccomp($nhap, $y['slDat'], 3) !== 0) {
                    return false;
                }
                $dat = bcadd($dat, $nhap, 3);
            }
            if (bccomp($dat, $dong['slSX'], 3) !== 0) {
                return false;
            }
        }
        $sql = "UPDATE KeHoachSX SET trangThai='HOAN_THANH' WHERE maKHSX=? AND trangThai='SAN_SANG_SX'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKHSX);
        mysqli_stmt_execute($stmt);
        $duLieuTruyVan12 = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $duLieuTruyVan12 === 1;
    }

    public function xacNhan($taiKhoan, $duLieuNhap)
    {
        $maXemTruoc = $duLieuNhap['ticket'] ?? '';
        if (!is_string($maXemTruoc) || !preg_match('/^[a-f0-9]{32}$/D', $maXemTruoc) || !isset($_SESSION['tp_nhap'][$maXemTruoc]) || $_SESSION['tp_nhap'][$maXemTruoc]['owner'] !== $taiKhoan['maTK']) {
            throw new DomainException('Bản xem trước không hợp lệ hoặc hết phiên.');
        }
        $banXemTruoc = $_SESSION['tp_nhap'][$maXemTruoc];
        $maPN = $banXemTruoc['maPN'] ?? '';
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            // Kiểm tra chính sách môi trường trước khi bắt đầu ghi.
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $nguoiThucHien = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $duLieuTruyVan13 = [];
            if ($maPN !== '') {
                $sql = 'SELECT * FROM PhieuNhapKho WHERE maPN=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maPN);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan13 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan13[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($maPN !== '') {
                $phieuDaLuu = $duLieuTruyVan13;
            } else {
                $phieuDaLuu = [];
            }
            if ($maPN !== '' && $phieuDaLuu) {
                kiemTraPhanCongKho($conn, $nguoiThucHien, $phieuDaLuu[0]['maKho']);
                if ($phieuDaLuu[0]['maTKLap'] !== $nguoiThucHien['maTK'] || $phieuDaLuu[0]['trangThai'] !== 'DA_XAC_NHAN') {
                    throw new DomainException('Mã phiếu đã được sử dụng.');
                }
                mysqli_commit($conn);
                $daBatDau = false;
                return $maPN;
            }
            if ($maPN !== '') {
                throw new DomainException('Phiếu nhập đã lưu không còn tồn tại.');
            }
            $ketQua = $this->kiemTraNhapKho($conn, $nguoiThucHien, $banXemTruoc['id'], $banXemTruoc['rows']);
            $phieu = $ketQua['phieu'];
            $maPN = taoMaTuanTu($conn, 'PhieuNhapKho', 'maPN', 'PNTP');
            $cauSQL = "INSERT INTO PhieuNhapKho(maPN,ngayNhap,loaiNhap,trangThai,ghiChu,maPYCN,maKho,maTKLap)
                VALUES(?,NOW(),'NHAP_THANH_PHAM','DA_XAC_NHAN',?,?,?,?)";
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_bind_param($stmt, 'sssss', $maPN, $banXemTruoc['note'], $phieu['maPYCN'], $ketQua['kho'],
            $nguoiThucHien['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($ketQua['rows'] as $dong) {
                $cauSQL = 'INSERT INTO ChiTietPhieuNhap(maCTPN,slNhap,ghiChu,maPN,maLo,maVTK,maHL,maPBN) VALUES(?,?,?, ?,?,?,NULL,?)';
                $thamSoTruyVan15 = [
                    taoMaChungTu('IN'),
                    (string) $dong['sl'],
                    'Nhập lượng QC đạt theo phần điều phối.',
                    $maPN,
                    $dong['lo'],
                    $dong['vt'],
                    $dong['pb']
                ];
                $stmt = mysqli_prepare($conn, $cauSQL);
                mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan15[0], $thamSoTruyVan15[1], $thamSoTruyVan15[2],
                $thamSoTruyVan15[3], $thamSoTruyVan15[4], $thamSoTruyVan15[5], $thamSoTruyVan15[6]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $cauSQL = 'INSERT INTO TonKho(maTon,slTon,ngayCN,maLo,maVTK) VALUES(?,?,NOW(),?,?)
                    ON DUPLICATE KEY UPDATE slTon=slTon+VALUES(slTon),ngayCN=NOW()';
                $thamSoTruyVan16 = [
                    taoMaChungTu('TK'),
                    (string) $dong['sl'],
                    $dong['lo'],
                    $dong['vt']
                ];
                $stmt = mysqli_prepare($conn, $cauSQL);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan16[0], $thamSoTruyVan16[1], $thamSoTruyVan16[2],
                $thamSoTruyVan16[3]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            foreach ($ketQua['sumPB'] as $maPhanBo => $soLuong) {
                $sql = "UPDATE PhanBoNhapKho SET slDaNhap=slDaNhap+?,
                    trangThai=IF(slDaNhap=slDieuPhoi,'DA_NHAP_KHO','DA_DIEU_PHOI')
                    WHERE maPBN=? AND maPYCN=? AND slDaNhap+?<=slDieuPhoi AND trangThai='DA_DIEU_PHOI'";
                $thamSoTruyVan17 = [
                    (string) $soLuong,
                    $maPhanBo,
                    $phieu['maPYCN'],
                    (string) $soLuong
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan17[0], $thamSoTruyVan17[1], $thamSoTruyVan17[2],
                $thamSoTruyVan17[3]);
                mysqli_stmt_execute($stmt);
                $updated = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($updated !== 1) {
                    throw new InvalidArgumentException('Phần điều phối đã thay đổi; giao dịch được hoàn tác.');
                }
            }
            $sql = 'SELECT maPBN FROM PhanBoNhapKho WHERE maPYCN=? AND slDaNhap<slDieuPhoi FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $phieu['maPYCN']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $con = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $con[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$con) {
                $sql = "UPDATE PhieuYCNhapKho SET trangThai='DA_NHAP_KHO' WHERE maPYCN=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $phieu['maPYCN']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $this->capNhatKeHoachHoanThanh($conn, $phieu['maPYCN']);
            }
            mysqli_commit($conn);
            $daBatDau = false;
            $_SESSION['tp_nhap'][$maXemTruoc]['maPN'] = $maPN;
            return $maPN;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
    // Đọc loại từ chứng từ thật cho các đường dẫn chi tiết cũ chưa có tham số loại.

    public function xacDinhLoaiChungTu($id, $nhom, $maDH = '')
    {
        if ($id === '' && $nhom === '') {
            return '';
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $sql = 'SELECT loaiNhap loai FROM PhieuYCNhapKho WHERE maPYCN=? UNION SELECT loaiNhap FROM PhieuNhapKho WHERE maPN=? UNION SELECT p.loaiNhap FROM PhanBoNhapKho b JOIN PhieuYCNhapKho p ON p.maPYCN=b.maPYCN WHERE b.maNhomDP=? OR b.maNhomDP=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $id, $id, $id, $nhom);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan20 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan20[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $rows = $duLieuTruyVan20;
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
