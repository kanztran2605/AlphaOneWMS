<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMDieuPhoi
{
    public function layDuLieu($taiKhoan, $ma = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            if ($ma !== '') {
                $phieu = layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan);
            } else {
                $phieu = null;
            }
            $kho = [];
            if ($phieu) {
                $sql = "SELECT maKho,tenKho,diaChi FROM Kho WHERE loaiKho='THANH_PHAM' AND trangThai='HOAT_DONG' ORDER BY maKho";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan1 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan1[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                foreach ($duLieuTruyVan1 as $k) {
                    try {
                        $kho[] = $k + tinhSucChuaKho($conn, $k['maKho'], $phieu['maMH']);
                    } catch (InvalidArgumentException $e) {
                        $kho[] = $k + [
                            'loi' => $e->getMessage()
                        ];
                    }
                }
            }
            $sql = "SELECT p.maPYCN,p.ngayLap,p.ngayKD,p.trangThai,p.maTKLap,k.maKHSX,k.maDH,t.tenDN AS nguoiLap
                FROM PhieuYCNhapKho p JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
                JOIN TaiKhoan t ON t.maTK=p.maTKLap WHERE p.loaiNhap='NHAP_THANH_PHAM'
                ORDER BY CASE p.trangThai WHEN 'CHO_DIEU_PHOI' THEN 0 ELSE 1 END,p.ngayLap DESC,p.maPYCN";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan2 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan2[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $duLieuTruyVan3 = [];
            if ($phieu) {
                $sql = 'SELECT * FROM PhanBoNhapKho WHERE maPYCN=? ORDER BY maKho,maPBN';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $ma);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan3 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan3[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            return [
                'phieu' => $phieu,
                'dsKho' => $kho,
                'dsPhieu' => $duLieuTruyVan2,
                'dsPhanBo' => $phieu ? $duLieuTruyVan3 : []
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function xemTruoc($taiKhoan, $phieu)
    {
        return $this->phanBoNhapKho($taiKhoan, $phieu, false);
    }

    public function dieuPhoi($taiKhoan, $phieu)
    {
        return $this->phanBoNhapKho($taiKhoan, $phieu, true);
    }

    private function phanBoNhapKho($taiKhoan, $duLieuNhap, $luuPhanBo)
    {
        $ma = kiemTraMaChungTu($duLieuNhap['id'] ?? '');
        $danhSachDong = $duLieuNhap['phanBo'] ?? [];
        if (!is_array($danhSachDong) || count($danhSachDong) > 100) {
            throw new InvalidArgumentException('Bảng phân bổ không hợp lệ.');
        }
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
            $phieu = layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan, true);
            if ($phieu['trangThai'] !== 'CHO_DIEU_PHOI') {
                throw new InvalidArgumentException('Phiếu không còn chờ điều phối.');
            }
            kiemTraNguonKiemDinh($phieu);
            $chiTietTheoMa = [];
            $tongTheoChiTiet = [];
            $tongDat = 0;
            $dongHopLe = [];
            $tongTheoKho = [];
            foreach ($phieu['chiTiet'] as $chiTiet) {
                $chiTietTheoMa[$chiTiet['maCTYN']] = $chiTiet;
                $tongTheoChiTiet[$chiTiet['maCTYN']] = 0;
                $tongDat += kiemTraSoLuongBut($chiTiet['slDat'], true);
            }
            foreach ($danhSachDong as $dong) {
                if (!is_array($dong)) {
                    throw new InvalidArgumentException('Dòng phân bổ sai cấu trúc.');
                }
                if (($dong['sl'] ?? '') === '' || ($dong['sl'] ?? '') === '0') {
                    continue;
                }
                $chiTiet = kiemTraMaChungTu($dong['ct'] ?? '');
                $kho = kiemTraMaChungTu($dong['kho'] ?? '');
                $soLuong = kiemTraSoLuongBut($dong['sl'] ?? '');
                if (!isset($chiTietTheoMa[$chiTiet])) {
                    throw new InvalidArgumentException('Chi tiết không thuộc phiếu.');
                }
                $tongTheoChiTiet[$chiTiet] += $soLuong;
                $tongTheoKho[$kho] = ($tongTheoKho[$kho] ?? 0) + $soLuong;
                $key = $chiTiet . '|' . $kho;
                if (!isset($dongHopLe[$key])) {
                    $dongHopLe[$key] = [
                        'ct' => $chiTiet,
                        'kho' => $kho,
                        'sl' => 0
                    ];
                }
                $dongHopLe[$key]['sl'] += $soLuong;
            }
            if ($tongDat === 0) {
                if ($dongHopLe) {
                    throw new InvalidArgumentException('Phiếu toàn lỗi không được phân bổ thành phẩm.');
                }
                if (!$luuPhanBo) {
                    mysqli_commit($conn);
                    $daBatDau = false;
                    return [
                        'preview' => [
                            'id' => $ma,
                            'phanBo' => []
                        ]
                    ];
                }
                $this->doiChieuHangLoi($conn, $phieu);
                $sql = "UPDATE PhieuYCNhapKho SET trangThai='KHONG_CO_HANG_DAT',tgDP=NOW() WHERE maPYCN=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $ma);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                mysqli_commit($conn);
                $daBatDau = false;
                return $ma;
            }
            foreach ($chiTietTheoMa as $chiTiet) {
                if ($tongTheoChiTiet[$chiTiet['maCTYN']] !== kiemTraSoLuongBut($chiTiet['slDat'], true)) {
                    throw new InvalidArgumentException('Tổng phân bổ từng dòng phải bằng chính xác lượng QC đạt.');
                }
            }
            ksort($tongTheoKho);
            foreach ($tongTheoKho as $kho => $soLuong) {
                $cauSQL = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $cauSQL);
                mysqli_stmt_bind_param($stmt, 's', $kho);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan5 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan5[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $cap = tinhSucChuaKho($conn, $kho, $phieu['maMH']);
                if (!$cap['viTri'] || bccomp($cap['khaDung'], (string) $soLuong, 3) < 0) {
                    throw new InvalidArgumentException('Kho thiếu vị trí/sức chứa (đã tính lượng dành chỗ).');
                }
            }
            if (!$luuPhanBo) {
                mysqli_commit($conn);
                $daBatDau = false;
                return [
                    'preview' => [
                        'id' => $ma,
                        'phanBo' => array_values($dongHopLe)
                    ]
                ];
            }
            $sql = 'SELECT maPBN FROM PhanBoNhapKho WHERE maPYCN=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan6 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan6[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan6) {
                throw new InvalidArgumentException('Phiếu đã có phân bổ; không tạo lại.');
            }
            $this->doiChieuHangLoi($conn, $phieu);
            $cacNhom = [];
            foreach (array_keys($tongTheoKho) as $kho) {
                $cacNhom[$kho] = taoMaTuanTu($conn, 'PhanBoNhapKho', 'maNhomDP', 'GNTP');
            }
            foreach ($dongHopLe as $dong) {
                $sql = "INSERT INTO PhanBoNhapKho(maPBN,maPYCN,maCTYN,maKho,maTKDP,maNhomDP,slDieuPhoi,slDaNhap,trangThai)
                VALUES(?,?,?,?,?,?,?,0,'DA_DIEU_PHOI')";
                $thamSoTruyVan7 = [
                    taoMaTuanTu($conn, 'PhanBoNhapKho', 'maPBN', 'PBN'),
                    $ma,
                    $dong['ct'],
                    $dong['kho'],
                    $taiKhoan['maTK'],
                    $cacNhom[$dong['kho']],
                    (string) $dong['sl']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan7[0], $thamSoTruyVan7[1], $thamSoTruyVan7[2],
                $thamSoTruyVan7[3], $thamSoTruyVan7[4], $thamSoTruyVan7[5], $thamSoTruyVan7[6]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $cauSQL = "UPDATE PhieuYCNhapKho SET trangThai='DA_DIEU_PHOI',tgDP=NOW() WHERE maPYCN=? AND trangThai='CHO_DIEU_PHOI'";
            $stmt = mysqli_prepare($conn, $cauSQL);
            mysqli_stmt_bind_param($stmt, 's', $ma);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            $daBatDau = false;
            return $ma;
        } catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function doiChieuHangLoi($conn, $phieu)
    {
        $ketQuaQC = kiemTraNguonKiemDinh($phieu);
        $chiTietTheoMa = [];
        foreach ($phieu['chiTiet'] as $chiTiet) {
            $chiTietTheoMa[$chiTiet['maCTYN']] = $chiTiet;
        }
        foreach ($ketQuaQC['nhom'] as $i => $nhom) {
            if ($nhom['loai'] !== 'LOI') {
                continue;
            }
            if (!isset($chiTietTheoMa[$nhom['ct']]) || empty($nhom['maLoi']) || empty($nhom['moTa'])) {
                throw new InvalidArgumentException('Thiếu truy vết nhóm hàng lỗi.');
            }
            $ma = 'HL' . strtoupper(substr(hash('sha256', $phieu['maPYCN'] . '|' . $nhom['ct'] . '|' . $i), 0, 18));
            $sql = 'SELECT * FROM HangLoi WHERE maHL=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $dong = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $dong[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($dong) {
                if ($dong[0]['maCTYN'] !== $nhom['ct'] || $dong[0]['maLo'] !== $chiTietTheoMa[$nhom['ct']]['maLo'] || bccomp($dong[0]['slLoi'],
                (string) $nhom['sl'], 3) !== 0) {
                    throw new InvalidArgumentException('Hàng lỗi không khớp nguồn QC.');
                }
            } else {
                $sql = "INSERT INTO HangLoi(maHL,slLoi,loaiLoi,moTaLoi,ngayPH,trangThai,maCTYN,maLo)
            VALUES(?,?,?,?,CURRENT_DATE,'CHO_XU_LY',?,?)";
                $thamSoTruyVan10 = [
                    $ma,
                    (string) $nhom['sl'],
                    $nhom['maLoi'],
                    $nhom['moTa'],
                    $nhom['ct'],
                    $chiTietTheoMa[$nhom['ct']]['maLo']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan10[0], $thamSoTruyVan10[1], $thamSoTruyVan10[2],
                $thamSoTruyVan10[3], $thamSoTruyVan10[4], $thamSoTruyVan10[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        foreach ($chiTietTheoMa as $chiTiet) {
            $sql = 'SELECT COALESCE(SUM(slLoi),0) n FROM HangLoi WHERE maCTYN=? AND maLo=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $chiTiet['maCTYN'], $chiTiet['maLo']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan11 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan11[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $tong = $duLieuTruyVan11[0]['n'];
            if (bccomp($tong, $chiTiet['slLoi'], 3) !== 0) {
                throw new InvalidArgumentException('Tổng hàng lỗi không khớp QC; không cộng thêm để che sai lệch.');
            }
        }
    }
}
