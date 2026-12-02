<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMNhapNguyenLieu
{
    private function soLuong($giaTri, $khong = false)
    {
        if ($khong && is_scalar($giaTri) && preg_match('/^0(?:\.0{1,3})?$/D', (string) $giaTri)) {
            return '0.000';
        }
        return kiemTraSoLuongDuong($giaTri);
    }

    public function layPhieu($conn, $id, $khoa = false)
    {
        $sql = "SELECT p.*,d.maKHSX,n.tenNCC,
            (SELECT k.maDH FROM KeHoachSX k WHERE k.maKHSX=d.maKHSX) AS maDH
            FROM PhieuYCNhapKho p JOIN DonBoSungNL d ON d.maDBS=p.maDBS
            JOIN NhaCungCap n ON n.maNCC=p.maNCC WHERE p.maPYCN=? AND p.loaiNhap='NHAP_NGUYEN_LIEU'" . ($khoa ? ' FOR UPDATE' : '');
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
        if (count($ds) !== 1) {
            throw new InvalidArgumentException('Phiếu nhập nguyên liệu không tồn tại hoặc thiếu nguồn.');
        }
        $phieu = $ds[0];
        $phieu['kiemDinh'] = json_decode($phieu['qcDuLieu'] ?? '', true);
        if (!is_array($phieu['kiemDinh']) || ($phieu['kiemDinh']['loai'] ?? '') !== 'NGUYEN_LIEU') {
            throw new InvalidArgumentException('Thiếu kết quả QC ngoài hệ thống của phiếu nguyên liệu.');
        }
        $sql = 'SELECT ct.*,l.maMH,m.tenMH,m.dvt FROM ChiTietYCNhap ct JOIN LoHang l ON l.maLo=ct.maLo
            JOIN MatHang m ON m.maMH=l.maMH WHERE ct.maPYCN=? ORDER BY ct.maCTYN' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan2 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan2[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $phieu['chiTiet'] = $duLieuTruyVan2;
        $sql = 'SELECT pb.*,ct.maLo,l.maMH,m.tenMH,m.dvt,k.tenKho FROM PhanBoNhapKho pb
            JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN JOIN LoHang l ON l.maLo=ct.maLo
            JOIN MatHang m ON m.maMH=l.maMH JOIN Kho k ON k.maKho=pb.maKho WHERE pb.maPYCN=? ORDER BY pb.maKho,pb.maPBN' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan3 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan3[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $phieu['phanBo'] = $duLieuTruyVan3;
        foreach ($phieu['phanBo'] as & $pb) {
            $pb['slHuy'] = $phieu['kiemDinh']['huy'][$pb['maPBN']] ?? '0.000';
            $pb['slHieuLuc'] = bcsub($pb['slDieuPhoi'], $pb['slHuy'], 3);
            $pb['conNhap'] = bcsub($pb['slHieuLuc'], $pb['slDaNhap'], 3);
            if (bccomp($pb['slHieuLuc'], $pb['slDaNhap'], 3) < 0 || bccomp($pb['slHuy'], '0', 3) < 0) {
                throw new RuntimeException('Số lượng điều phối/hủy/đã nhập không khớp.');
            }
        }
        unset($pb);
        return $phieu;
    }

    private function layDon($conn, $id, $khoa = false)
    {
        $sql = 'SELECT d.*,k.maDH,k.trangThai trangThaiKHSX FROM DonBoSungNL d JOIN KeHoachSX k ON k.maKHSX=d.maKHSX WHERE d.maDBS=?' . ($khoa ? ' FOR UPDATE' : '');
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
        if (count($ds) !== 1) {
            throw new InvalidArgumentException('Đơn bổ sung nguyên liệu không tồn tại.');
        }
        $don = $ds[0];
        $sql = 'SELECT ct.*,m.tenMH,m.dvt FROM ChiTietBoSungNL ct JOIN NguyenLieu nl ON nl.maMH=ct.maMHNL
            JOIN MatHang m ON m.maMH=nl.maMH WHERE ct.maDBS=? ORDER BY ct.maMHNL' . ($khoa ? ' FOR UPDATE' : '');
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan5 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan5[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $don['chiTiet'] = $duLieuTruyVan5;
        $daPhanBo = [];
        $sql = "SELECT maPYCN FROM PhieuYCNhapKho WHERE maDBS=? AND loaiNhap='NHAP_NGUYEN_LIEU' ORDER BY maPYCN" . ($khoa ? ' FOR UPDATE' : '');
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
        foreach ($duLieuTruyVan6 as $p) {
            $phieu = $this->layPhieu($conn, $p['maPYCN'], $khoa);
            foreach ($phieu['phanBo'] as $pb) {
                $ma = $pb['maMH'];
                $daPhanBo[$ma] = bcadd($daPhanBo[$ma] ?? '0', $pb['slHieuLuc'], 3);
            }
        }
        foreach ($don['chiTiet'] as & $ct) {
            $ct['daDieuPhoi'] = $daPhanBo[$ct['maMHNL']] ?? '0.000';
            $ct['conThieu'] = bcsub($ct['slThieu'], $ct['daDieuPhoi'], 3);
            if (bccomp($ct['conThieu'], '0', 3) < 0) {
                throw new RuntimeException('Tổng đạt đã điều phối vượt đơn bổ sung.');
            }
        }
        unset($ct);
        return $don;
    }

    public function sucChua($conn, $maKho, $maMH)
    {
        $sql = 'SELECT maKho,tenKho FROM Kho WHERE maKho=? FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKho);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuKho = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $duLieuKho[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $tenKho = $duLieuKho[0]['tenKho'] ?? '';
        $sql = "SELECT k.maKho FROM Kho k JOIN KhoMatHang h ON h.maKho=k.maKho JOIN MatHang m ON m.maMH=h.maMH
            WHERE k.maKho=? AND h.maMH=? AND k.loaiKho='NGUYEN_LIEU' AND k.trangThai='HOAT_DONG' AND m.trangThai='DANG_KINH_DOANH'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $maKho, $maMH);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan8 = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan8[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$duLieuTruyVan8) {
            throw new InvalidArgumentException('Kho không phù hợp nguyên liệu hoặc ngừng hoạt động.');
        }
        $sql = "SELECT t.maTK,t.tenDN FROM PhanCongKho p JOIN TaiKhoan t ON t.maTK=p.maTK JOIN VaiTro v ON v.maVT=t.maVT
            WHERE p.maKho=? AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG' ORDER BY t.maTK";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maKho);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $nv = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $nv[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$nv) {
            throw new InvalidArgumentException('Kho được chọn chưa có NVQLK phụ trách.');
        }
        $sql = "SELECT * FROM ViTriKho WHERE maKho=? AND khuVuc=? AND trangThai='HOAT_DONG' AND sucChua IS NOT NULL ORDER BY maVTK FOR UPDATE";
        $thamSoTruyVan10 = [$maKho, 'NL_' . $maMH];
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $thamSoTruyVan10[0], $thamSoTruyVan10[1]);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $viTri = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $viTri[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $trong = '0.000';
        foreach ($viTri as & $vt) {
            $vt['tenKho'] = $tenKho;
            $sql = 'SELECT t.slTon,l.maMH FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo WHERE t.maVTK=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $vt['maVTK']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $ton = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $ton[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $daDung = '0.000';
            foreach ($ton as $row) {
                if (bccomp($row['slTon'], '0', 3) > 0 && $row['maMH'] !== $maMH) {
                    throw new InvalidArgumentException('Vị trí đang chứa nguyên liệu khác.');
                }
                $daDung = bcadd($daDung, $row['slTon'], 3);
            }
            $vt['conLai'] = bcsub($vt['sucChua'], $daDung, 3);
            if (bccomp($vt['conLai'], '0', 3) < 0) {
                throw new InvalidArgumentException('Vị trí đã vượt sức chứa.');
            }
            $trong = bcadd($trong, $vt['conLai'], 3);
        }
        unset($vt);
        $giuCho = '0.000';
        $sql = "SELECT pb.*,p.qcDuLieu FROM PhanBoNhapKho pb JOIN PhieuYCNhapKho p ON p.maPYCN=pb.maPYCN
            JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN JOIN LoHang l ON l.maLo=ct.maLo
            WHERE pb.maKho=? AND l.maMH=? AND p.loaiNhap='NHAP_NGUYEN_LIEU' FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $maKho, $maMH);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($dongSQL = mysqli_fetch_assoc($kq)) {
            $ds[] = $dongSQL;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        foreach ($ds as $pb) {
            $q = json_decode($pb['qcDuLieu'] ?? '', true);
            $slHuy = $q['huy'][$pb['maPBN']] ?? '0.000';
            $giuCho = bcadd($giuCho, bcsub(bcsub($pb['slDieuPhoi'], $pb['slDaNhap'], 3), $slHuy, 3), 3);
        }
        return [
            'viTri' => $viTri,
            'trong' => $trong,
            'giuCho' => $giuCho,
            'khaDung' => bcsub($trong, $giuCho, 3),
            'nhanVien' => $nv
        ];
    }

    public function layDuLieu($taiKhoan, $maDBS = '', $id = '', $nhom = '')
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK', 'NVQLK']);
            $data = [
                'dsDon' => [],
                'don' => null,
                'phieu' => null,
                'dsPhieu' => [],
                'dsNCC' => [],
                'dsLo' => [],
                'dsKho' => [],
                'dsNhom' => [],
                'nhom' => [],
                'dsViTri' => []
            ];
            if (in_array($tk['maVT'], ['NVDPK', 'ADMIN'], true)) {
                $sql = "SELECT d.*,k.maDH,k.trangThai trangThaiKHSX FROM DonBoSungNL d JOIN KeHoachSX k ON k.maKHSX=d.maKHSX
                    WHERE k.trangThai='CHO_BO_SUNG_NL' ORDER BY d.ngayTao DESC,d.maDBS";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan13 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan13[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsDon'] = $duLieuTruyVan13;
                $sql = "SELECT p.*,n.tenNCC,d.maKHSX,k.maDH
                    FROM PhieuYCNhapKho p JOIN NhaCungCap n ON n.maNCC=p.maNCC
                    LEFT JOIN DonBoSungNL d ON d.maDBS=p.maDBS LEFT JOIN KeHoachSX k ON k.maKHSX=d.maKHSX
                    WHERE p.loaiNhap='NHAP_NGUYEN_LIEU' ORDER BY p.ngayLap DESC,p.maPYCN";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan14 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan14[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsPhieu'] = $duLieuTruyVan14;
                $sql = "SELECT * FROM NhaCungCap WHERE trangThai='HOAT_DONG' ORDER BY maNCC";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan15 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan15[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsNCC'] = $duLieuTruyVan15;
                $sql = "SELECT l.*,m.tenMH FROM LoHang l JOIN NguyenLieu nl ON nl.maMH=l.maMH JOIN MatHang m ON m.maMH=l.maMH
                    WHERE l.trangThai='DANG_LUU_KHO' AND l.slDuKien IS NOT NULL AND l.maKHSX IS NULL ORDER BY l.maLo";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan16 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan16[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsLo'] = $duLieuTruyVan16;
                $sql = "SELECT maKho,tenKho FROM Kho WHERE loaiKho='NGUYEN_LIEU' AND trangThai='HOAT_DONG' ORDER BY maKho";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan17 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan17[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $data['dsKho'] = $duLieuTruyVan17;
                if ($maDBS !== '') {
                    $data['don'] = $this->layDon($conn, $maDBS);
                    foreach ($data['don']['chiTiet'] as $ct) {
                        foreach ($data['dsKho'] as $kho) {
                            try {
                                $data['sucChua'][$ct['maMHNL']][$kho['maKho']] = $this->sucChua($conn, $kho['maKho'],
                                $ct['maMHNL']);
                            } catch (InvalidArgumentException $e) {
                                $data['sucChua'][$ct['maMHNL']][$kho['maKho']] = [
                                    'loi' => $e->getMessage()
                                ];
                            }
                        }
                    }
                }
            }
            if ($tk['maVT'] === 'NVQLK') {
                $where = ' AND EXISTS(SELECT 1 FROM PhanCongKho pc WHERE pc.maKho=pb.maKho AND pc.maTK=?)';
            } else {
                $where = '';
            }
            if ($tk['maVT'] === 'NVQLK') {
                $params = [$tk['maTK']];
            } else {
                $params = [];
            }
            $sql = "SELECT pb.*,p.qcDuLieu,ct.maLo,l.maMH,m.tenMH,m.dvt,d.maKHSX,kh.maDH FROM PhanBoNhapKho pb JOIN PhieuYCNhapKho p ON p.maPYCN=pb.maPYCN
                LEFT JOIN DonBoSungNL d ON d.maDBS=p.maDBS
                LEFT JOIN KeHoachSX kh ON kh.maKHSX=d.maKHSX
                JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
                WHERE p.loaiNhap='NHAP_NGUYEN_LIEU'" . $where . ' ORDER BY pb.ngayDP DESC,pb.maNhomDP,pb.maPBN';
            $thamSoTruyVan18 = $params;
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan18)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan18)), ... $thamSoTruyVan18);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $phan = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $phan[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($phan as $pb) {
                $q = json_decode($pb['qcDuLieu'], true);
                $pb['slHuy'] = $q['huy'][$pb['maPBN']] ?? '0.000';
                $pb['conNhap'] = bcsub(bcsub($pb['slDieuPhoi'], $pb['slDaNhap'], 3), $pb['slHuy'], 3);
                if (bccomp($pb['conNhap'], '0', 3) > 0) {
                    $data['dsNhom'][] = $pb;
                }
            }
            if ($id !== '') {
                $phieu = $this->layPhieu($conn, $id);
                if ($tk['maVT'] === 'NVQLK') {
                    $duoc = [];
                    foreach ($phieu['phanBo'] as $pb) {
                        $sql = 'SELECT maKho FROM PhanCongKho WHERE maTK=? AND maKho=?';
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, 'ss', $tk['maTK'], $pb['maKho']);
                        mysqli_stmt_execute($stmt);
                        $kq = mysqli_stmt_get_result($stmt);
                        $duLieuTruyVan19 = [];
                        while ($row = mysqli_fetch_assoc($kq)) {
                            $duLieuTruyVan19[] = $row;
                        }
                        mysqli_free_result($kq);
                        mysqli_stmt_close($stmt);
                        if ($duLieuTruyVan19) {
                            $duoc[] = $pb;
                        }
                    }
                    if (!$duoc) {
                        throw new DomainException('Phiếu ngoài kho phụ trách.');
                    }
                    $phieu['phanBo'] = $duoc;
                    $cts = array_column($duoc, 'maCTYN');
                    $loc = [];
                    foreach ($phieu['chiTiet'] as $ct) if (in_array($ct['maCTYN'], $cts, true)) {
                        $loc[] = $ct;
                    }
                    $phieu['chiTiet'] = $loc;
                }
                $data['phieu'] = $phieu;
            }
            if ($nhom !== '') {
                $data['nhom'] = $this->layNhom($conn, $nhom, $tk);
                $keHoachTheoPhieu = array_column($phan, null, 'maPYCN');
                foreach ($data['nhom'] as &$pb) {
                    $pb['maKHSX'] = $keHoachTheoPhieu[$pb['maPYCN']]['maKHSX'] ?? null;
                    $pb['maDH'] = $keHoachTheoPhieu[$pb['maPYCN']]['maDH'] ?? null;
                }
                unset($pb);
                foreach ($data['nhom'] as $pb) {
                    $data['dsViTri'][$pb['maMH']] = $this->sucChua($conn, $pb['maKho'], $pb['maMH'])['viTri'];
                }
            }
            return $data;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function kiemTraDotGiao($conn, $data)
    {
        $maDBS = kiemTraMaChungTu($data['maDBS'] ?? '');
        $ncc = kiemTraMaChungTu($data['maNCC'] ?? '');
        $ngay = kiemTraVanBan($data['ngayKD'] ?? '', 10);
        $date = DateTime::createFromFormat('!Y-m-d', $ngay);
        if (!$date || $date->format('Y-m-d') !== $ngay || $ngay > date('Y-m-d')) {
            throw new InvalidArgumentException('Ngày kiểm định không hợp lệ hoặc sau hiện tại.');
        }
        $don = $this->layDon($conn, $maDBS, true);
        if ($don['trangThaiKHSX'] !== 'CHO_BO_SUNG_NL' || $don['trangThai'] !== 'CHO_NHAP_NL') {
            throw new InvalidArgumentException('KHSX/đơn bổ sung không còn chờ nhập nguyên liệu.');
        }
        $theoMa = [];
        foreach ($don['chiTiet'] as $ct) {
            $theoMa[$ct['maMHNL']] = $ct;
        }
        $chon = $data['nguyenLieu'] ?? [];
        if (!is_array($chon) || count($chon) > 100) {
            throw new InvalidArgumentException('Danh sách nguyên liệu sai cấu trúc.');
        }
        $dong = [];
        foreach ($chon as $ma => $row) {
            if (!is_array($row) || ($row['chon'] ?? '') !== '1') {
                continue;
            }
            $ma = kiemTraMaChungTu($ma);
            if (!isset($theoMa[$ma])) {
                throw new InvalidArgumentException('Nguyên liệu không thuộc đơn bổ sung.');
            }
            $ct = $theoMa[$ma];
            $lo = kiemTraMaChungTu($row['maLo'] ?? '');
            $nhan = $this->soLuong($row['slNhan'] ?? '');
            $dat = $this->soLuong($row['slDat'] ?? '', true);
            $loi = $this->soLuong($row['slLoi'] ?? '', true);
            if (in_array($ct['dvt'], [
                'Bút',
                'Vỏ',
                'Cái',
                'Bộ'
            ], true)) {
                foreach ([
                    $nhan,
                    $dat,
                    $loi
                ] as $sl) if (bccomp($sl, bcdiv($sl, '1', 0), 3) !== 0) {
                    throw new InvalidArgumentException('Nguyên liệu đếm được cần số nguyên.');
                }
            }
            if (bccomp(bcadd($dat, $loi, 3), $nhan, 3) !== 0 || bccomp($dat, $ct['conThieu'], 3) > 0) {
                throw new InvalidArgumentException('Đạt + lỗi phải bằng thực nhận; lượng đạt không vượt phần còn thiếu: ' . $ma);
            }
            $nguyenNhan = kiemTraVanBan($row['nguyenNhan'] ?? '');
            if (bccomp($loi, '0', 3) > 0 && $nguyenNhan === '') {
                throw new InvalidArgumentException('Có hàng lỗi nhưng chưa nhập nguyên nhân: ' . $ma);
            }
            if (bccomp($loi, '0', 3) === 0) {
                $ketQua = 'DAT_TOAN_BO';
            } else {
                if (bccomp($dat, '0', 3) === 0) {
                    $ketQua = 'KHONG_DAT';
                } else {
                    $ketQua = 'DAT_MOT_PHAN';
                }
            }
            if (($row['ketQua'] ?? '') !== $ketQua) {
                throw new InvalidArgumentException('Kết quả kiểm định không khớp số lượng: ' . $ma);
            }
            $sql = "SELECT n.maNCC FROM NhaCungCap n JOIN CungCapNguyenLieu cc ON cc.maNCC=n.maNCC
                WHERE n.maNCC=? AND cc.maMHNL=? AND n.trangThai='HOAT_DONG'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $ncc, $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan20 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan20[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan20) {
                throw new InvalidArgumentException('Nhà cung cấp không hoạt động hoặc không cung cấp nguyên liệu: ' . $ma);
            }
            $sql = "SELECT * FROM LoHang WHERE maLo=? AND maMH=? AND maKHSX IS NULL AND trangThai='DANG_LUU_KHO' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $lo, $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $lots = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $lots[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$lots || $lots[0]['slDuKien'] === null) {
                throw new InvalidArgumentException('Lô không đúng nguyên liệu hoặc chưa có lượng khai báo.');
            }
            $sql = "SELECT COALESCE(SUM(ct.slYC),0) n FROM ChiTietYCNhap ct JOIN PhieuYCNhapKho p ON p.maPYCN=ct.maPYCN
                WHERE ct.maLo=? AND p.loaiNhap='NHAP_NGUYEN_LIEU'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $lo);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan22 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan22[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $da = $duLieuTruyVan22[0]['n'];
            if (bccomp(bcadd($da, $nhan, 3), $lots[0]['slDuKien'], 3) > 0) {
                throw new InvalidArgumentException('Thực nhận vượt lượng khai báo lô: ' . $lo);
            }
            $dong[$ma] = [
                'maMH' => $ma,
                'tenMH' => $ct['tenMH'],
                'dvt' => $ct['dvt'],
                'maLo' => $lo,
                'slNhan' => $nhan,
                'slDat' => $dat,
                'slLoi' => $loi,
                'ketQua' => $ketQua,
                'nguyenNhan' => $nguyenNhan
            ];
        }
        if (!$dong) {
            throw new InvalidArgumentException('Cần chọn ít nhất một nguyên liệu được giao trong đợt.');
        }
        $phanBo = $data['phanBo'] ?? [];
        if (!is_array($phanBo) || count($phanBo) > 100) {
            throw new InvalidArgumentException('Bảng phân bổ sai cấu trúc.');
        }
        $tong = [];
        $pb = [];
        foreach ($phanBo as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Dòng phân bổ không hợp lệ.');
            }
            if (($row['sl'] ?? '') === '' || ($row['sl'] ?? '') === '0') {
                continue;
            }
            $ma = kiemTraMaChungTu($row['nl'] ?? '');
            $kho = kiemTraMaChungTu($row['kho'] ?? '');
            $sl = $this->soLuong($row['sl'] ?? '');
            if (!isset($dong[$ma])) {
                throw new InvalidArgumentException('Chỉ phân bổ nguyên liệu đã chọn trong đợt giao.');
            }
            $key = $ma . '|' . $kho;
            if (!isset($pb[$key])) {
                $pb[$key] = [
                    'nl' => $ma,
                    'kho' => $kho,
                    'sl' => '0.000'
                ];
            }
            $pb[$key]['sl'] = bcadd($pb[$key]['sl'], $sl, 3);
            $tong[$ma] = bcadd($tong[$ma] ?? '0', $sl, 3);
        }
        foreach ($dong as $ma => $row) {
            if (bccomp($tong[$ma] ?? '0', $row['slDat'], 3) !== 0) {
                throw new InvalidArgumentException('Tổng phân bổ phải bằng lượng đạt: ' . $ma);
            }
        }
        ksort($pb);
        foreach ($pb as & $row) {
            $cap = $this->sucChua($conn, $row['kho'], $row['nl']);
            if (!$cap['viTri'] || bccomp($cap['khaDung'], $row['sl'], 3) < 0) {
                throw new InvalidArgumentException('Bảng phân bổ không hợp lệ hoặc kho được chọn không đủ sức chứa: ' . $row['nl'] . '/' . $row['kho'] . ', còn ' . $cap['khaDung']);
            }
            $row['nhanVien'] = $cap['nhanVien'];
        }
        unset($row);
        return [
            'don' => $don,
            'maNCC' => $ncc,
            'ngayKD' => $ngay,
            'dong' => $dong,
            'phanBo' => array_values($pb),
            'ghiChu' => kiemTraVanBan($data['ghiChu'] ?? ''),
            'ghiChuKD' => kiemTraVanBan($data['ghiChuKD'] ?? '')
        ];
    }

    public function dieuPhoi($taiKhoan, $data, $luu = true)
    {
        $nonce = $data['nonce'] ?? '';
        if (!is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce) || ($_SESSION['raw_form'][$nonce] ?? '') !== $taiKhoan['maTK']) {
            throw new DomainException('Phiên lập phiếu nguyên liệu không hợp lệ.');
        }
        $hash = hash('sha256', json_encode($data));
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            mysqli_begin_transaction($conn);
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = "SELECT maPYCN,qcDuLieu FROM PhieuYCNhapKho
                WHERE loaiNhap='NHAP_NGUYEN_LIEU' AND maTKLap=? ORDER BY ngayLap DESC,maPYCN FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $tk['maTK']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $cacPhieuCu = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $cacPhieuCu[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            foreach ($cacPhieuCu as $phieuCu) {
                $duLieuCu = json_decode($phieuCu['qcDuLieu'] ?? '', true);
                if (($duLieuCu['requestHash'] ?? '') === $hash) {
                    mysqli_commit($conn);
                    return $phieuCu['maPYCN'];
                }
            }
            $id = taoMaTuanTu($conn, 'PhieuYCNhapKho', 'maPYCN', 'YCNNL');
            $v = $this->kiemTraDotGiao($conn, $data);
            if (!$luu) {
                mysqli_commit($conn);
                return $v;
            }
            if ($v['phanBo']) {
                $state = 'DA_DIEU_PHOI';
            } else {
                $state = 'KHONG_CO_HANG_DAT';
            }
            $q = [
                'loai' => 'NGUYEN_LIEU',
                'qcNgoaiHeThong' => true,
                'nguoiGhiNhan' => $tk['maTK'],
                'ngayKD' => $v['ngayKD'],
                'dong' => $v['dong'],
                'huy' => [],
                'lichSuHuy' => [],
                'requestHash' => $hash
            ];
            $json = json_encode($q, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $sql = "INSERT INTO PhieuYCNhapKho(maPYCN,ngayLap,loaiNhap,ngayKD,ghiChuKD,trangThai,tgDP,ghiChu,maDBS,maNCC,maTKLap,qcDuLieu)
                VALUES(?,CURRENT_DATE,'NHAP_NGUYEN_LIEU',?,?,?,NOW(),?,?,?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssssssss', $id, $v['ngayKD'], $v['ghiChuKD'], $state, $v['ghiChu'],
            $v['don']['maDBS'], $v['maNCC'], $tk['maTK'], $json);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $ctMa = [];
            foreach ($v['dong'] as $ma => $row) {
                $ctMa[$ma] = taoMaChungTu('YN');
                $sql = 'INSERT INTO ChiTietYCNhap(maCTYN,slYC,slDat,slLoi,ketQuaKD,maPYCN,maLo) VALUES(?,?,?,?,?,?,?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $ctMa[$ma], $row['slNhan'], $row['slDat'], $row['slLoi'],
                $row['ketQua'], $id, $row['maLo']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if (bccomp($row['slLoi'], '0', 3) > 0) {
                    $sql = "INSERT INTO HangLoi(maHL,slLoi,loaiLoi,moTaLoi,ngayPH,trangThai,maCTYN,maLo)
                        VALUES(?,?,?,?,CURRENT_DATE,'CHO_XU_LY',?,?)";
                    $thamSoTruyVan26 = [
                        taoMaChungTu('HL'),
                        $row['slLoi'],
                        'QC_NGUYEN_LIEU',
                        $row['nguyenNhan'],
                        $ctMa[$ma],
                        $row['maLo']
                    ];
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan26[0], $thamSoTruyVan26[1], $thamSoTruyVan26[2],
                    $thamSoTruyVan26[3], $thamSoTruyVan26[4], $thamSoTruyVan26[5]);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            $nhom = [];
            foreach ($v['phanBo'] as $row) {
                if (!isset($nhom[$row['kho']])) {
                    $nhom[$row['kho']] = taoMaTuanTu($conn, 'PhanBoNhapKho', 'maNhomDP', 'GNNL');
                }
                $sql = "INSERT INTO PhanBoNhapKho(maPBN,maPYCN,maCTYN,maKho,maTKDP,maNhomDP,slDieuPhoi,slDaNhap,trangThai)
                    VALUES(?,?,?,?,?,?,?,0,'DA_DIEU_PHOI')";
                $thamSoTruyVan27 = [
                    taoMaTuanTu($conn, 'PhanBoNhapKho', 'maPBN', 'PBN'),
                    $id,
                    $ctMa[$row['nl']],
                    $row['kho'],
                    $tk['maTK'],
                    $nhom[$row['kho']],
                    $row['sl']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan27[0], $thamSoTruyVan27[1], $thamSoTruyVan27[2],
                $thamSoTruyVan27[3], $thamSoTruyVan27[4], $thamSoTruyVan27[5], $thamSoTruyVan27[6]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            // Thông báo trong ứng dụng chính là phần được giao có thể đọc từ hộp nhận của NVQLK.
            foreach ($nhom as $kho => $maNhom) {
                $sql = "SELECT pb.maPBN FROM PhanBoNhapKho pb JOIN PhanCongKho pc ON pc.maKho=pb.maKho JOIN TaiKhoan t ON t.maTK=pc.maTK
                    WHERE pb.maNhomDP=? AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maNhom);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan28 = [];
                while ($dongSQL = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan28[] = $dongSQL;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                if (!$duLieuTruyVan28) {
                    throw new RuntimeException('Không gửi được phần nhập cho NVQLK.');
                }
            }
            $this->capNhatDon($conn, $v['don']['maDBS']);
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function capNhatDon($conn, $id)
    {
        $don = $this->layDon($conn, $id, true);
        $du = true;
        foreach ($don['chiTiet'] as $ct) if (bccomp($ct['conThieu'], '0', 3) > 0) {
            $du = false;
        }
        $sql = 'UPDATE DonBoSungNL SET trangThai=? WHERE maDBS=?';
        $thamSoTruyVan29 = [$du ? 'DA_LAP_PHIEU_NHAP' : 'CHO_NHAP_NL', $id];
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $thamSoTruyVan29[0], $thamSoTruyVan29[1]);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    public function huyPhanCho($taiKhoan, $data)
    {
        $id = kiemTraMaChungTu($data['id'] ?? '');
        $pbMa = kiemTraMaChungTu($data['pb'] ?? '');
        $sl = $this->soLuong($data['slHuy'] ?? '');
        $lyDo = kiemTraVanBan($data['lyDo'] ?? '');
        $nonce = $data['nonceHuy'] ?? '';
        if ($lyDo === '' || !is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)) {
            throw new InvalidArgumentException('Cần lý do và mã thao tác hủy hợp lệ.');
        }
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $phieu = $this->layPhieu($conn, $id, true);
            $q = $phieu['kiemDinh'];
            $hash = hash('sha256', $pbMa . '|' . $sl . '|' . $lyDo);
            foreach ($q['lichSuHuy'] ?? [] as $log) {
                if ($log['nonce'] === $nonce) {
                    if ($log['hash'] !== $hash) {
                        throw new DomainException('Mã hủy đã sử dụng.');
                    }
                    mysqli_commit($conn);
                    return $id;
                }
            }
            $found = null;
            foreach ($phieu['phanBo'] as $pb) if ($pb['maPBN'] === $pbMa) {
                $found = $pb;
            }
            if (!$found || bccomp($sl, $found['conNhap'], 3) > 0) {
                throw new InvalidArgumentException('Chỉ được hủy phần chưa thực nhập, không vượt số còn chờ.');
            }
            $q['huy'][$pbMa] = bcadd($q['huy'][$pbMa] ?? '0', $sl, 3);
            $q['lichSuHuy'][] = [
                'nonce' => $nonce,
                'hash' => $hash,
                'maPBN' => $pbMa,
                'soLuong' => $sl,
                'lyDo' => $lyDo,
                'nguoi' => $tk['maTK'],
                'thoiGian' => date(DATE_ATOM)
            ];
            $sql = 'UPDATE PhieuYCNhapKho SET qcDuLieu=?,qcPhienBan=qcPhienBan+1 WHERE maPYCN=?';
            $thamSoTruyVan30 = [json_encode($q, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $id];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $thamSoTruyVan30[0], $thamSoTruyVan30[1]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $hieuLuc = bcsub($found['slDieuPhoi'], $q['huy'][$pbMa], 3);
            if (bccomp($hieuLuc, '0', 3) > 0 && bccomp($hieuLuc, $found['slDaNhap'], 3) === 0) {
                $sql = "UPDATE PhanBoNhapKho SET trangThai='DA_NHAP_KHO' WHERE maPBN=? AND maPYCN=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $pbMa, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->capNhatDon($conn, $phieu['maDBS']);
            $this->capNhatPhieuSauNhap($conn, $id);
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function capNhatPhieuSauNhap($conn, $id)
    {
        $p = $this->layPhieu($conn, $id, true);
        $con = false;
        $daNhap = '0';
        foreach ($p['phanBo'] as $pb) {
            if (bccomp($pb['conNhap'], '0', 3) > 0) {
                $con = true;
            }
            $daNhap = bcadd($daNhap, $pb['slDaNhap'], 3);
        }
        // Hủy toàn bộ không được gán là đã nhập; JSON giữ lịch sử/cờ hủy với miền trạng thái cũ.
        if (!$con && bccomp($daNhap, '0', 3) > 0) {
            $sql = "UPDATE PhieuYCNhapKho SET trangThai='DA_NHAP_KHO' WHERE maPYCN=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    private function kiemTraNhap($conn, $taiKhoan, $nhom, $rows)
    {
        if (!is_array($rows) || count($rows) > 100) {
            throw new InvalidArgumentException('Dòng nhập nguyên liệu sai cấu trúc.');
        }
        $phan = $this->layNhom($conn, $nhom, $taiKhoan, true);
        $theoMa = [];
        $vtTheoMa = [];
        $capTheoMH = [];
        foreach ($phan as $pb) {
            $theoMa[$pb['maPBN']] = $pb;
            if (!isset($capTheoMH[$pb['maMH']])) {
                $capTheoMH[$pb['maMH']] = $this->sucChua($conn, $pb['maKho'], $pb['maMH']);
            }
            if (bccomp($capTheoMH[$pb['maMH']]['trong'], $capTheoMH[$pb['maMH']]['giuCho'], 3) < 0) {
                throw new InvalidArgumentException('Sức chứa thay đổi, không đủ cho phần đã giữ chỗ.');
            }
            foreach ($capTheoMH[$pb['maMH']]['viTri'] as $vt) {
                $vtTheoMa[$vt['maVTK']] = $vt + [
                    'maMH' => $pb['maMH']
                ];
            }
        }
        $tongPB = [];
        $tongVT = [];
        $hopLe = [];
        foreach ($rows as $r) {
            if (!is_array($r)) {
                throw new InvalidArgumentException('Dòng nhập không hợp lệ.');
            }
            if (($r['sl'] ?? '') === '' || ($r['sl'] ?? '') === '0') {
                continue;
            }
            $pb = kiemTraMaChungTu($r['pb'] ?? '');
            $vt = kiemTraMaChungTu($r['vt'] ?? '');
            $sl = $this->soLuong($r['sl'] ?? '');
            if (!isset($theoMa[$pb], $vtTheoMa[$vt]) || $theoMa[$pb]['maMH'] !== $vtTheoMa[$vt]['maMH']) {
                throw new InvalidArgumentException('Phần/vị trí không đúng kho và nguyên liệu.');
            }
            if (in_array($theoMa[$pb]['dvt'], [
                'Bút',
                'Vỏ',
                'Cái',
                'Bộ'
            ], true) && bccomp($sl, bcdiv($sl, '1', 0), 3) !== 0) {
                throw new InvalidArgumentException('Nguyên liệu đếm được cần số lượng nguyên.');
            }
            $tongPB[$pb] = bcadd($tongPB[$pb] ?? '0', $sl, 3);
            $tongVT[$vt] = bcadd($tongVT[$vt] ?? '0', $sl, 3);
            $key = $pb . '|' . $vt;
            if (!isset($hopLe[$key])) {
                $hopLe[$key] = [
                    'pb' => $pb,
                    'vt' => $vt,
                    'sl' => '0.000',
                    'lo' => $theoMa[$pb]['maLo'],
                    'maMH' => $theoMa[$pb]['maMH']
                ];
            }
            $hopLe[$key]['sl'] = bcadd($hopLe[$key]['sl'], $sl, 3);
        }
        if (!$hopLe) {
            throw new InvalidArgumentException('Cần ít nhất một dòng thực nhập dương.');
        }
        foreach ($tongPB as $pb => $sl) if (bccomp($sl, $theoMa[$pb]['conNhap'], 3) > 0) {
            throw new InvalidArgumentException('Tổng thực nhập vượt số còn chờ hoặc phần đã hủy.');
        }
        foreach ($tongVT as $vt => $sl) if (bccomp($sl, $vtTheoMa[$vt]['conLai'], 3) > 0) {
            throw new InvalidArgumentException('Vị trí không đủ sức chứa.');
        }
        return [
            'rows' => array_values($hopLe),
            'tongPB' => $tongPB,
            'phan' => $theoMa,
            'maPYCN' => $phan[0]['maPYCN'],
            'maKho' => $phan[0]['maKho']
        ];
    }

    public function xemTruocNhap($taiKhoan, $data)
    {
        $nhom = kiemTraMaChungTu($data['nhom'] ?? '');
        $rows = $data['nhap'] ?? [];
        $ghiChu = kiemTraVanBan($data['ghiChu'] ?? '');
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $v = $this->kiemTraNhap($conn, $tk, $nhom, $rows);
            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
        $ticket = bin2hex(random_bytes(16));
        $_SESSION['raw_nhap'][$ticket] = [
            'owner' => $taiKhoan['maTK'],
            'nhom' => $nhom,
            'rows' => $rows,
            'ghiChu' => $ghiChu
        ];
        if (count($_SESSION['raw_nhap']) > 20) {
            array_shift($_SESSION['raw_nhap']);
        }
        return $v + [
            'ticket' => $ticket
        ];
    }

    public function xacNhanNhap($taiKhoan, $data)
    {
        $ticket = $data['ticket'] ?? '';
        if (!is_string($ticket) || !preg_match('/^[a-f0-9]{32}$/D', $ticket) || ($_SESSION['raw_nhap'][$ticket]['owner'] ?? '') !== $taiKhoan['maTK']) {
            throw new DomainException('Bản xem trước nhập nguyên liệu không hợp lệ.');
        }
        $v = $_SESSION['raw_nhap'][$ticket];
        $maPN = $v['maPN'] ?? '';
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $tk = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $duLieuTruyVan33 = [];
            if ($maPN !== '') {
                $sql = 'SELECT * FROM PhieuNhapKho WHERE maPN=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $maPN);
                mysqli_stmt_execute($stmt);
                $kqSQL = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan33 = [];
                while ($row = mysqli_fetch_assoc($kqSQL)) {
                    $duLieuTruyVan33[] = $row;
                }
                mysqli_free_result($kqSQL);
                mysqli_stmt_close($stmt);
            }
            if ($maPN !== '') {
                $old = $duLieuTruyVan33;
            } else {
                $old = [];
            }
            if ($maPN !== '' && $old) {
                kiemTraPhanCongKho($conn, $tk, $old[0]['maKho']);
                if ($old[0]['maTKLap'] !== $tk['maTK'] || $old[0]['trangThai'] !== 'DA_XAC_NHAN') {
                    throw new DomainException('Mã phiếu đã được sử dụng.');
                }
                mysqli_commit($conn);
                return [
                    'maPN' => $maPN,
                    'maPYCN' => $old[0]['maPYCN']
                ];
            }
            if ($maPN !== '') {
                throw new DomainException('Phiếu nhập đã lưu không còn tồn tại.');
            }
            $kq = $this->kiemTraNhap($conn, $tk, $v['nhom'], $v['rows']);
            $phieu = $this->layPhieu($conn, $kq['maPYCN'], true);
            if ($phieu['trangThai'] !== 'DA_DIEU_PHOI') {
                throw new InvalidArgumentException('Phiếu không còn chờ nhập nguyên liệu.');
            }
            $maPN = taoMaTuanTu($conn, 'PhieuNhapKho', 'maPN', 'PNNL');
            $sql = "INSERT INTO PhieuNhapKho(maPN,ngayNhap,loaiNhap,trangThai,ghiChu,maPYCN,maKho,maNCC,maTKLap)
                VALUES(?,NOW(),'NHAP_NGUYEN_LIEU','DA_XAC_NHAN',?,?,?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $maPN, $v['ghiChu'], $phieu['maPYCN'], $kq['maKho'], $phieu['maNCC'],
            $tk['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($kq['rows'] as $r) {
                $sql = 'INSERT INTO ChiTietPhieuNhap(maCTPN,slNhap,ghiChu,maPN,maLo,maVTK,maPBN) VALUES(?,?,?,?,?,?,?)';
                $thamSoTruyVan35 = [
                    taoMaChungTu('IN'),
                    $r['sl'],
                    'Nhập nguyên liệu đạt theo phần được giao.',
                    $maPN,
                    $r['lo'],
                    $r['vt'],
                    $r['pb']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan35[0], $thamSoTruyVan35[1], $thamSoTruyVan35[2],
                $thamSoTruyVan35[3], $thamSoTruyVan35[4], $thamSoTruyVan35[5], $thamSoTruyVan35[6]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sql = 'INSERT INTO TonKho(maTon,slTon,ngayCN,maLo,maVTK) VALUES(?,?,NOW(),?,?) ON DUPLICATE KEY UPDATE slTon=slTon+VALUES(slTon),ngayCN=NOW()';
                $thamSoTruyVan36 = [
                    taoMaChungTu('TK'),
                    $r['sl'],
                    $r['lo'],
                    $r['vt']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan36[0], $thamSoTruyVan36[1], $thamSoTruyVan36[2],
                $thamSoTruyVan36[3]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            foreach ($kq['tongPB'] as $pb => $sl) {
                $dong = $kq['phan'][$pb];
                $sau = bcadd($dong['slDaNhap'], $sl, 3);
                if (bccomp($sau, $dong['slHieuLuc'], 3) === 0) {
                    $state = 'DA_NHAP_KHO';
                } else {
                    $state = 'DA_DIEU_PHOI';
                }
                $sql = 'UPDATE PhanBoNhapKho SET slDaNhap=?,trangThai=? WHERE maPBN=? AND maPYCN=? AND slDaNhap=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssss', $sau, $state, $pb, $phieu['maPYCN'], $dong['slDaNhap']);
                mysqli_stmt_execute($stmt);
                $duLieuTruyVan37 = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);
                if ($duLieuTruyVan37 !== 1) {
                    throw new RuntimeException('Phần điều phối vừa thay đổi; hoàn tác nhập.');
                }
            }
            $this->capNhatPhieuSauNhap($conn, $phieu['maPYCN']);
            include_once __DIR__ . '/mKeHoachSX.php';
            $keHoach = new clsMKeHoachSX();
            $keHoach->capNhatSauNhapNguyenLieu($conn, $phieu['maKHSX']);
            mysqli_commit($conn);
            $_SESSION['raw_nhap'][$ticket]['maPN'] = $maPN;
            return [
                'maPN' => $maPN,
                'maPYCN' => $phieu['maPYCN']
            ];
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function layNhom($conn, $nhom, $taiKhoan, $khoa = false)
    {
        $sql = "SELECT pb.maPYCN,pb.maKho FROM PhanBoNhapKho pb JOIN PhieuYCNhapKho p ON p.maPYCN=pb.maPYCN
            WHERE pb.maNhomDP=? AND p.loaiNhap='NHAP_NGUYEN_LIEU'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $nhom);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $rows[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$rows || count(array_unique(array_column($rows, 'maKho'))) !== 1 || count(array_unique(array_column($rows,
        'maPYCN'))) !== 1) {
            throw new InvalidArgumentException('Phần nhập nguyên liệu không tồn tại hoặc sai kho/nguồn.');
        }
        kiemTraPhanCongKho($conn, $taiKhoan, $rows[0]['maKho']);
        $p = $this->layPhieu($conn, $rows[0]['maPYCN'], $khoa);
        $result = [];
        foreach ($p['phanBo'] as $pb) if ($pb['maNhomDP'] === $nhom) {
            $result[] = $pb;
        }
        return $result;
    }
}
