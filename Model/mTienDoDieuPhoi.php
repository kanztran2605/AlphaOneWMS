<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
include_once __DIR__ . '/mXuatKho.php';
class clsMTienDoDieuPhoi
{
    private function nhomXuat($parts)
    {
        $groups = [];
        foreach ($parts as $b) {
            $remain = bcsub($b['slDieuPhoi'], $b['slDaXuat'], 3);
            if (bccomp($remain, '0', 3) < 0 || ($b['trangThai'] === 'DA_XUAT_KHO' && bccomp($remain, '0', 3) !== 0) || ($b['trangThai'] === 'HUY' && bccomp($b['slDaXuat'],
            '0', 3) !== 0)) {
                throw new UnexpectedValueException('Số lượng phần xuất không nhất quán.');
            }
            $key = $b['maNhomDP'];
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'maNhomDP' => $key,
                    'maKho' => $b['maKho'],
                    'tenKho' => $b['tenKho'],
                    'ngayDP' => $b['ngayDP'],
                    'dong' => [],
                    'trangThai' => $b['trangThai']
                ];
            }
            if ($groups[$key]['trangThai'] !== $b['trangThai']) {
                throw new UnexpectedValueException('Trạng thái các dòng cùng phần xuất không thống nhất.');
            }
            if ($b['trangThai'] === 'HUY') {
                $b['slHuy'] = $b['slDieuPhoi'];
            } else {
                $b['slHuy'] = '0.000';
            }
            if ($b['trangThai'] === 'HUY') {
                $b['slPB'] = '0.000';
            } else {
                $b['slPB'] = $b['slDieuPhoi'];
            }
            $b['slDa'] = $b['slDaXuat'];
            if ($b['trangThai'] === 'HUY') {
                $b['slCon'] = '0.000';
            } else {
                $b['slCon'] = $remain;
            }
            $groups[$key]['dong'][] = $b;
        }
        return array_values($groups);
    }

    private function trangThaiXuat($p, $groups)
    {
        $done = 0;
        $total = 0;
        $cancel = 0;
        $warehouses = [];
        foreach ($groups as $g) {
            $warehouses[] = $g['maKho'];
            if ($g['trangThai'] === 'HUY') {
                $cancel++;
                continue;
            }
            $total++;
            if ($g['trangThai'] === 'DA_XUAT_KHO') {
                $done++;
            }
        }
        $status = $p['trangThai'];
        if ($status !== 'HUY' && $total > 0) {
            if ($done === $total) {
                $status = 'DA_XUAT_KHO';
            } else {
                $status = 'DA_DIEU_PHOI';
            }
        }
        return [
            'tongPhan' => $total,
            'phanHoanThanh' => $done,
            'phanHuy' => $cancel,
            'trangThaiHienThi' => $status,
            'dsKho' => array_values(array_unique($warehouses))
        ];
    }

    public function layDuLieu($taiKhoan, $boLoc, $id = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            // Một snapshot đọc chung để không ghép số liệu trước/sau một lần xác nhận kho.
            $conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
            $sqlLenh = 'SELECT maKho,tenKho FROM Kho ORDER BY maKho';
            $stmt = mysqli_prepare($conn, $sqlLenh);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan1 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan1[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $kho = $duLieuTruyVan1;
            if ($boLoc['maKho'] !== '' && !in_array($boLoc['maKho'], array_column($kho, 'maKho'), true)) {
                throw new InvalidArgumentException('Kho không hợp lệ.');
            }
            $rows = [];
            $detail = null;
            $duLieuTruyVan2 = [];
            if ($id !== '') {
                $sqlLenh = 'SELECT maPYCN FROM PhieuYCNhapKho WHERE maPYCN=?';
                $stmt = mysqli_prepare($conn, $sqlLenh);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan2 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan2[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($id !== '') {
                $incoming = $duLieuTruyVan2;
            } else {
                $incoming = [];
            }
            $duLieuTruyVan3 = [];
            if ($id !== '') {
                $sqlLenh = 'SELECT maPYCX FROM PhieuYCXuatKho WHERE maPYCX=?';
                $stmt = mysqli_prepare($conn, $sqlLenh);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan3 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan3[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($id !== '') {
                $outgoing = $duLieuTruyVan3;
            } else {
                $outgoing = [];
            }
            if ($id !== '' && !$incoming && !$outgoing) {
                throw new OutOfBoundsException('Không tìm thấy phiếu.');
            }
            $takeIn = $boLoc['chieu'] !== 'xuat' && ($boLoc['loai'] === '' || str_starts_with($boLoc['loai'], 'NHAP_'));
            if ($takeIn) {
                $old = [
                    'maPhieu' => $boLoc['maPhieu'],
                    'loaiNhap' => $boLoc['loai'],
                    'trangThai' => $boLoc['trangThai'],
                    'maKho' => $boLoc['maKho'],
                    'tuNgay' => $boLoc['tuNgay'],
                    'denNgay' => $boLoc['denNgay']
                ];
                $data = $this->layTienDoDieuPhoi($taiKhoan, $old, $incoming ? $id : '', $conn);
                foreach ($data['dsPhieu'] as $p) {
                    $p['maPhieu'] = $p['maPYCN'];
                    $p['loai'] = $p['loaiNhap'];
                    $p['chieu'] = 'nhap';
                    $rows[] = $p;
                }
                if ($data['phieu']) {
                    $detail = $data['phieu'];
                    $detail['maPhieu'] = $detail['maPYCN'];
                    $detail['loai'] = $detail['loaiNhap'];
                    $detail['chieu'] = 'nhap';
                    foreach ($detail['cacPhan'] as & $g) {
                        foreach ($g['dong'] as & $b) {
                            $b['slPB'] = $b['slHieuLuc'];
                            $b['slDa'] = $b['slDaNhap'];
                            $b['slCon'] = $b['slConLai'];
                            $b['chungTu'] = $b['phieuNhap'];
                        }
                        unset($b);
                    }
                    unset($g);
                }
            }
            $takeOut = $boLoc['chieu'] !== 'nhap' && ($boLoc['loai'] === '' || str_starts_with($boLoc['loai'], 'XUAT_'));
            if ($takeOut) {
                $where = [];
                $params = [];
                foreach ([
                    'maPhieu' => 'p.maPYCX',
                    'loai' => 'p.loaiXuat'
                ] as $k => $col) {
                    if ($boLoc[$k] !== '') {
                        $where[] = $col . '=?';
                        $params[] = $boLoc[$k];
                    }
                }
                if ($boLoc['maKho'] !== '') {
                    $where[] = 'EXISTS(SELECT 1 FROM PhanBoXuatKho b WHERE b.maPYCX=p.maPYCX AND b.maKho=?)';
                    $params[] = $boLoc['maKho'];
                }
                if ($boLoc['tuNgay'] !== '') {
                    $where[] = 'p.ngayLap>=?';
                    $params[] = $boLoc['tuNgay'];
                }
                if ($boLoc['denNgay'] !== '') {
                    $where[] = 'p.ngayLap<=?';
                    $params[] = $boLoc['denNgay'];
                }
                $sql = 'SELECT p.*,t.tenDN nguoiLap FROM PhieuYCXuatKho p JOIN TaiKhoan t ON t.maTK=p.maTKLap';
                $sqlLenh = $sql . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.ngayLap DESC,p.maPYCX';
                $thamSoTruyVan4 = $params;
                $stmt = mysqli_prepare($conn, $sqlLenh);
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
                $list = $duLieuTruyVan4;
                foreach ($list as $p) {
                    $groups = $this->nhomXuat($this->phanXuat($conn, $p['maPYCX']));
                    $p = array_merge($p, $this->trangThaiXuat($p, $groups));
                    if ($boLoc['trangThai'] !== '' && $p['trangThaiHienThi'] !== $boLoc['trangThai']) {
                        continue;
                    }
                    $p['maPhieu'] = $p['maPYCX'];
                    $p['loai'] = $p['loaiXuat'];
                    $p['chieu'] = 'xuat';
                    $rows[] = $p;
                }
                if ($outgoing) {
                    $modelXuatKho = new clsMXuatKho();
                    $p = $modelXuatKho->layPhieu($conn, $id);
                    $sqlLenh = 'SELECT tenDN FROM TaiKhoan WHERE maTK=?';
                    $stmt = mysqli_prepare($conn, $sqlLenh);
                    mysqli_stmt_bind_param($stmt, 's', $p['maTKLap']);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan5 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan5[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $p['nguoiLap'] = $duLieuTruyVan5[0]['tenDN'];
                    $groups = $this->nhomXuat($this->phanXuat($conn, $id));
                    foreach ($groups as & $g) {
                        $sqlLenh = "SELECT t.maTK,t.tenDN FROM PhanCongKho pc JOIN TaiKhoan t ON t.maTK=pc.maTK WHERE pc.maKho=? AND t.trangThai='HOAT_DONG' AND t.maVT='NVQLK'";
                        $stmt = mysqli_prepare($conn, $sqlLenh);
                        mysqli_stmt_bind_param($stmt, 's', $g['maKho']);
                        mysqli_stmt_execute($stmt);
                        $kq = mysqli_stmt_get_result($stmt);
                        $duLieuTruyVan6 = [];
                        while ($row = mysqli_fetch_assoc($kq)) {
                            $duLieuTruyVan6[] = $row;
                        }
                        mysqli_free_result($kq);
                        mysqli_stmt_close($stmt);
                        $g['nhanVien'] = $duLieuTruyVan6;
                        foreach ($g['dong'] as & $b) {
                            $sqlLenh = 'SELECT p.maPX,p.ngayXuat,p.trangThai,n.slXuat,n.maLo,n.maVTK FROM ChiTietPhieuXuat n JOIN PhieuXuatKho p ON p.maPX=n.maPX WHERE n.maPBX=? ORDER BY p.ngayXuat,p.maPX';
                            $stmt = mysqli_prepare($conn, $sqlLenh);
                            mysqli_stmt_bind_param($stmt, 's', $b['maPBX']);
                            mysqli_stmt_execute($stmt);
                            $kq = mysqli_stmt_get_result($stmt);
                            $duLieuTruyVan7 = [];
                            while ($row = mysqli_fetch_assoc($kq)) {
                                $duLieuTruyVan7[] = $row;
                            }
                            mysqli_free_result($kq);
                            mysqli_stmt_close($stmt);
                            $b['chungTu'] = $duLieuTruyVan7;
                        }
                        unset($b);
                    }
                    unset($g);
                    $detail = array_merge($p, $this->trangThaiXuat($p, $groups));
                    $detail['maPhieu'] = $id;
                    $detail['loai'] = $p['loaiXuat'];
                    $detail['chieu'] = 'xuat';
                    $detail['chiTiet'] = $p['dong'];
                    $detail['cacPhan'] = $groups;
                }
            }
            if ($id !== '' && !$detail) {
                throw new OutOfBoundsException('Phiếu không thuộc chiều/loại đang chọn.');
            }
            if ($rows) {
                $ngayLap = array_column($rows, 'ngayLap');
                $maPhieu = array_column($rows, 'maPhieu');
                array_multisort($ngayLap, SORT_DESC, $maPhieu, SORT_DESC, $rows);
            }
            mysqli_commit($conn);
            return [
                'dsKho' => $kho,
                'dsPhieu' => $rows,
                'phieu' => $detail
            ];
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function phanXuat($conn, $id)
    {
        $sql = 'SELECT b.*,k.tenKho,d.maMH,m.tenMH,m.dvt FROM PhanBoXuatKho b JOIN Kho k ON k.maKho=b.maKho JOIN ChiTietYCXuat d ON d.maCTYX=b.maCTYX AND d.maPYCX=b.maPYCX JOIN MatHang m ON m.maMH=d.maMH WHERE b.maPYCX=? ORDER BY b.maNhomDP,b.maPBX';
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
        return $duLieuTruyVan8;
    }

    private function laySoLuongHuy($duLieuQC, $maPhanBo)
    {
        if ($duLieuQC === null || $duLieuQC === '') {
            return '0.000';
        }
        $json = json_decode($duLieuQC, true);
        if (!is_array($json)) {
            throw new UnexpectedValueException('Dữ liệu kiểm định của phiếu không hợp lệ.');
        }
        $soLuong = $json['huy'][$maPhanBo] ?? '0.000';
        if (!is_scalar($soLuong) || !preg_match('/^\d{1,18}(?:\.\d{1,3})?$/D', (string) $soLuong)) {
            throw new UnexpectedValueException('Số lượng hủy của phần điều phối không hợp lệ.');
        }
        return bcadd((string) $soLuong, '0', 3);
    }

    private function tinhTienDoPhieu($phieu, $danhSachPhanBo)
    {
        $nhom = [];
        foreach ($danhSachPhanBo as & $phanBo) {
            $phanBo['slDieuPhoi'] = bcadd($phanBo['slDieuPhoi'], '0', 3);
            $phanBo['slDaNhap'] = bcadd($phanBo['slDaNhap'], '0', 3);
            $phanBo['slHuy'] = $this->laySoLuongHuy($phieu['qcDuLieu'] ?? null, $phanBo['maPBN']);
            $phanBo['slHieuLuc'] = bcsub($phanBo['slDieuPhoi'], $phanBo['slHuy'], 3);
            $phanBo['slConLai'] = bcsub($phanBo['slHieuLuc'], $phanBo['slDaNhap'], 3);
            if (bccomp($phanBo['slHieuLuc'], '0', 3) < 0 || bccomp($phanBo['slConLai'], '0', 3) < 0) {
                throw new UnexpectedValueException('Số lượng phần điều phối không nhất quán.');
            }
            $maNhom = $phanBo['maNhomDP'];
            if (!isset($nhom[$maNhom])) {
                $nhom[$maNhom] = [
                    'tongDong' => 0,
                    'dongHoanThanh' => 0
                ];
            }
            $nhom[$maNhom]['tongDong']++;
            if ($phanBo['trangThai'] === 'DA_NHAP_KHO' && bccomp($phanBo['slConLai'], '0', 3) === 0) {
                $nhom[$maNhom]['dongHoanThanh']++;
            }
        }
        unset($phanBo);
        $tongPhan = count($nhom);
        $phanHoanThanh = 0;
        foreach ($nhom as $thongTinNhom) {
            if ($thongTinNhom['tongDong'] === $thongTinNhom['dongHoanThanh']) {
                $phanHoanThanh++;
            }
        }
        $trangThaiHienThi = $phieu['trangThai'];
        if ($tongPhan > 0) {
            if ($phanHoanThanh === $tongPhan) {
                $trangThaiHienThi = 'DA_NHAP_KHO';
            } else {
                $trangThaiHienThi = 'DA_DIEU_PHOI';
            }
        }
        return [
            'tongPhan' => $tongPhan,
            'phanHoanThanh' => $phanHoanThanh,
            'trangThaiHienThi' => $trangThaiHienThi,
            'phanBo' => $danhSachPhanBo
        ];
    }

    private function layPhanBoTheoPhieu($conn, $danhSachMaPhieu)
    {
        if (!$danhSachMaPhieu) {
            return [];
        }
        $dauHoi = implode(',', array_fill(0, count($danhSachMaPhieu), '?'));
        $sql = "SELECT pb.*,k.tenKho,ct.maLo,l.maMH,m.tenMH,m.dvt
            FROM PhanBoNhapKho pb JOIN Kho k ON k.maKho=pb.maKho
            JOIN ChiTietYCNhap ct ON ct.maPYCN=pb.maPYCN AND ct.maCTYN=pb.maCTYN
            JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
            WHERE pb.maPYCN IN ($dauHoi) ORDER BY pb.maPYCN,pb.maNhomDP,pb.maPBN";
        $thamSoTruyVan9 = $danhSachMaPhieu;
        $stmt = mysqli_prepare($conn, $sql);
        // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
        if (!empty($thamSoTruyVan9)) {
            mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan9)), ... $thamSoTruyVan9);
        }
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $danhSach = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $danhSach[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $ketQua = [];
        foreach ($danhSach as $dong) {
            $ketQua[$dong['maPYCN']][] = $dong;
        }
        return $ketQua;
    }

    private function layChiTietTienDo($conn, $maPhieu)
    {
        $sql = "SELECT p.*,t.tenDN nguoiLap,q.tenDN nguoiQC,
            k.maKHSX,k.maDH
            FROM PhieuYCNhapKho p JOIN TaiKhoan t ON t.maTK=p.maTKLap
            LEFT JOIN TaiKhoan q ON q.maTK=p.maTKQC
            LEFT JOIN PhieuYCNhapKho s ON s.maPYCN=p.maPYCNguon
            LEFT JOIN ChiTietKHSX ct ON ct.maCTKHSX=COALESCE(p.maCTKHSX,s.maCTKHSX)
            LEFT JOIN DonBoSungNL d ON d.maDBS=COALESCE(p.maDBS,s.maDBS)
            LEFT JOIN KeHoachSX k ON k.maKHSX=COALESCE(ct.maKHSX,d.maKHSX)
            WHERE p.maPYCN=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maPhieu);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $danhSach = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $danhSach[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$danhSach) {
            throw new OutOfBoundsException('Phiếu yêu cầu nhập kho không tồn tại.');
        }
        $phieu = $danhSach[0];
        $sql = "SELECT c.maCTYN,c.slYC,c.slDat,c.slLoi,c.ketQuaKD,c.ghiChu,
            c.maLo,l.maMH,m.tenMH,m.dvt
            FROM ChiTietYCNhap c JOIN LoHang l ON l.maLo=c.maLo JOIN MatHang m ON m.maMH=l.maMH
            WHERE c.maPYCN=? ORDER BY c.maCTYN";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maPhieu);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan11 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan11[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $phieu['chiTiet'] = $duLieuTruyVan11;
        $phanTheoPhieu = $this->layPhanBoTheoPhieu($conn, [$maPhieu]);
        $tienDo = $this->tinhTienDoPhieu($phieu, $phanTheoPhieu[$maPhieu] ?? []);
        $phieu = array_merge($phieu, $tienDo);
        $sql = "SELECT pc.maKho,t.maTK,t.tenDN
            FROM PhanCongKho pc JOIN TaiKhoan t ON t.maTK=pc.maTK
            WHERE t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' ORDER BY pc.maKho,t.maTK";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $nhanVien = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $nhanVien[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $nhanVienTheoKho = [];
        foreach ($nhanVien as $dong) {
            $nhanVienTheoKho[$dong['maKho']][] = $dong;
        }
        $sql = "SELECT c.maPBN,p.maPN,p.ngayNhap,p.trangThai,SUM(c.slNhap) slNhap
            FROM PhieuNhapKho p JOIN ChiTietPhieuNhap c ON c.maPN=p.maPN
            WHERE p.maPYCN=? AND c.maPBN IS NOT NULL
            GROUP BY c.maPBN,p.maPN,p.ngayNhap,p.trangThai ORDER BY p.ngayNhap,p.maPN";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maPhieu);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $phieuNhap = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $phieuNhap[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $phieuNhapTheoPhan = [];
        foreach ($phieuNhap as $dong) {
            $phieuNhapTheoPhan[$dong['maPBN']][] = $dong;
        }
        $cacNhom = [];
        foreach ($phieu['phanBo'] as $phanBo) {
            $maNhom = $phanBo['maNhomDP'];
            if (!isset($cacNhom[$maNhom])) {
                $cacNhom[$maNhom] = [
                    'maNhomDP' => $maNhom,
                    'maKho' => $phanBo['maKho'],
                    'tenKho' => $phanBo['tenKho'],
                    'ngayDP' => $phanBo['ngayDP'],
                    'nhanVien' => $nhanVienTheoKho[$phanBo['maKho']] ?? [],
                    'dong' => [],
                    'trangThai' => 'DA_NHAP_KHO'
                ];
            }
            $phanBo['phieuNhap'] = $phieuNhapTheoPhan[$phanBo['maPBN']] ?? [];
            $cacNhom[$maNhom]['dong'][] = $phanBo;
            if ($phanBo['trangThai'] !== 'DA_NHAP_KHO' || bccomp($phanBo['slConLai'], '0', 3) !== 0) {
                $cacNhom[$maNhom]['trangThai'] = 'DA_DIEU_PHOI';
            }
        }
        $phieu['cacPhan'] = array_values($cacNhom);
        return $phieu;
    }

    public function layDanhSachKhoTienDo($taiKhoan)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = 'SELECT maKho,tenKho FROM Kho ORDER BY maKho';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan14 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan14[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return $duLieuTruyVan14;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function layTienDoDieuPhoi($taiKhoan, $boLoc, $maChiTiet = '', $ketNoiCoSan = null)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoiCoSan ?? $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = 'SELECT maKho,tenKho FROM Kho ORDER BY maKho';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dsKho = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dsKho[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($boLoc['maKho'] !== '' && !in_array($boLoc['maKho'], array_column($dsKho, 'maKho'), true)) {
                throw new InvalidArgumentException('Kho nhập dự kiến không hợp lệ.');
            }
            $dieuKien = [];
            $thamSo = [];
            if ($boLoc['maPhieu'] !== '') {
                $dieuKien[] = 'p.maPYCN=?';
                $thamSo[] = $boLoc['maPhieu'];
            }
            if ($boLoc['loaiNhap'] !== '') {
                $dieuKien[] = 'p.loaiNhap=?';
                $thamSo[] = $boLoc['loaiNhap'];
            }
            if ($boLoc['maKho'] !== '') {
                $dieuKien[] = 'EXISTS(SELECT 1 FROM PhanBoNhapKho px WHERE px.maPYCN=p.maPYCN AND px.maKho=?)';
                $thamSo[] = $boLoc['maKho'];
            }
            if ($boLoc['tuNgay'] !== '') {
                $dieuKien[] = 'p.ngayLap>=?';
                $thamSo[] = $boLoc['tuNgay'];
            }
            if ($boLoc['denNgay'] !== '') {
                $dieuKien[] = 'p.ngayLap<=?';
                $thamSo[] = $boLoc['denNgay'];
            }
            if ($dieuKien) {
                $where = ' WHERE ' . implode(' AND ', $dieuKien);
            } else {
                $where = '';
            }
            $sql = "SELECT p.*,t.tenDN nguoiLap,ct.maKHSX
                FROM PhieuYCNhapKho p JOIN TaiKhoan t ON t.maTK=p.maTKLap
                LEFT JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX$where
                ORDER BY p.ngayLap DESC,p.maPYCN";
            $thamSoTruyVan16 = $thamSo;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan16)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan16)), ... $thamSoTruyVan16);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dsPhieu = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dsPhieu[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $maPhieu = array_column($dsPhieu, 'maPYCN');
            $phanBoTheoPhieu = $this->layPhanBoTheoPhieu($conn, $maPhieu);
            $ketQua = [];
            foreach ($dsPhieu as $phieu) {
                $tienDo = $this->tinhTienDoPhieu($phieu, $phanBoTheoPhieu[$phieu['maPYCN']] ?? []);
                $phieu = array_merge($phieu, $tienDo);
                if ($boLoc['trangThai'] !== '' && $phieu['trangThaiHienThi'] !== $boLoc['trangThai']) {
                    continue;
                }
                $phieu['dsKho'] = array_values(array_unique(array_column($phieu['phanBo'], 'maKho')));
                $ketQua[] = $phieu;
            }
            if ($maChiTiet !== '') {
                $chiTiet = $this->layChiTietTienDo($conn, $maChiTiet);
            } else {
                $chiTiet = null;
            }
            return [
                'dsKho' => $dsKho,
                'dsPhieu' => $ketQua,
                'phieu' => $chiTiet
            ];
        } finally {
            if ($ketNoiCoSan === null) {
                $ketNoi->dongketnoi($conn);
            }
        }
    }
}
