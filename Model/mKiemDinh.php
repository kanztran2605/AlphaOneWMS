<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMKiemDinh
{
    public function tieuChi()
    {
        $file = __DIR__ . '/../config/QC_TIEU_CHI.json';
        if (!is_file($file)) {
            return null;
        }
        $cfg = json_decode(file_get_contents($file), true);
        if (!is_array($cfg) || empty($cfg['approved']) || empty($cfg['criteria']) || empty($cfg['version']) || empty($cfg['activeFrom']) || empty($cfg['activeTo']) || date('Y-m-d') < $cfg['activeFrom'] || date('Y-m-d') > $cfg['activeTo']) {
            return null;
        }
        // Tiêu chí minh họa không được dùng làm tiêu chí kiểm định chính thức.
        if (in_array($cfg['scope'] ?? '', ['DEMO_ONLY', 'DEV_ONLY'], true)) {
            return null;
        }
        return $cfg;
    }

    public function layDuLieu($taiKhoan, $ma = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $sql = "SELECT p.maPYCN,p.ngayLap,p.trangThai,p.maTKLap,k.maKHSX,k.maDH,m.tenMH,t.tenDN AS nguoiLap
                FROM PhieuYCNhapKho p JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX
                JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX JOIN MatHang m ON m.maMH=ct.maMH JOIN TaiKhoan t ON t.maTK=p.maTKLap
                WHERE p.loaiNhap='NHAP_THANH_PHAM' ORDER BY CASE p.trangThai WHEN 'CHO_KIEM_DINH' THEN 0 ELSE 1 END,p.ngayLap DESC,p.maPYCN";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan1 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan1[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return [
                'dsPhieu' => $duLieuTruyVan1,
                'phieu' => $ma !== '' ? layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan) : null,
                'tieuChi' => $this->tieuChi()
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function luuNhap($taiKhoan, $phieu)
    {
        return $this->luuKetQuaKiemDinh($taiKhoan, $phieu, false);
    }

    public function hoanTat($taiKhoan, $phieu)
    {
        if (($phieu['confirmQC'] ?? '') !== '1') {
            throw new InvalidArgumentException('Cần xác nhận hoàn tất QC.');
        }
        return $this->luuKetQuaKiemDinh($taiKhoan, $phieu, true);
    }

    private function luuKetQuaKiemDinh($taiKhoan, $duLieuNhap, $hoanTat)
    {
        $ma = kiemTraMaChungTu($duLieuNhap['id'] ?? '');
        $phienBan = kiemTraSoLuongBut($duLieuNhap['version'] ?? '', true);
        $cacNhom = $duLieuNhap['nhom'] ?? [];
        if (!is_array($cacNhom) || count($cacNhom) > 100) {
            throw new InvalidArgumentException('Bảng nhóm kiểm định không hợp lệ.');
        }
        $tieuChi = $this->tieuChi();
        if (!$tieuChi) {
            throw new InvalidArgumentException('BLOCKED: chưa có bộ tiêu chí QC hiệu lực được xác nhận; không thể lưu/hoàn tất giả.');
        }
        $ghiChu = kiemTraVanBan($duLieuNhap['ghiChuKD'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            // Kiểm tra chính sách môi trường trước khi bắt đầu ghi.
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $taiKhoan = kiemTraQuyenThanhPham($conn, $taiKhoan, ['QC']);
            if (in_array($tieuChi['scope'] ?? '', ['DEMO_ONLY', 'DEV_ONLY'], true)) {
                throw new InvalidArgumentException('Bộ tiêu chí này chưa được phê duyệt để sử dụng trên hệ thống.');
            }
            $phieu = layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan, true);
            if (!array_key_exists('qcDuLieu', $phieu) || !array_key_exists('qcPhienBan', $phieu)) {
                throw new InvalidArgumentException('Chức năng lưu kết quả kiểm định hiện chưa sẵn sàng.');
            }
            if ($phieu['trangThai'] !== 'CHO_KIEM_DINH' || (int) $phieu['qcPhienBan'] !== $phienBan) {
                throw new InvalidArgumentException('Phiếu/QC đã thay đổi bởi phiên khác, vui lòng tải lại.');
            }
            if ($phieu['trangThaiKHSX'] !== 'SAN_SANG_SX') {
                throw new InvalidArgumentException('KHSX nguồn không còn hợp lệ.');
            }
            $chiTietTheoMa = [];
            $tongTheoChiTiet = [];
            foreach ($phieu['chiTiet'] as $chiTiet) {
                $chiTietTheoMa[$chiTiet['maCTYN']] = $chiTiet;
                $tongTheoChiTiet[$chiTiet['maCTYN']] = [
                    'dat' => 0,
                    'loi' => 0
                ];
            }
            $dongHopLe = [];
            foreach ($cacNhom as $nhom) {
                if (!is_array($nhom)) {
                    throw new InvalidArgumentException('Nhóm QC sai cấu trúc.');
                }
                if (($nhom['sl'] ?? '') === '' || ($nhom['sl'] ?? '') === '0') {
                    continue;
                }
                $chiTiet = kiemTraMaChungTu($nhom['ct'] ?? '');
                $soLuong = kiemTraSoLuongBut($nhom['sl'] ?? '');
                $loai = kiemTraVanBan($nhom['loai'] ?? '', 3);
                if (!isset($chiTietTheoMa[$chiTiet]) || !in_array($loai, ['DAT', 'LOI'], true)) {
                    throw new InvalidArgumentException('Nhóm QC sai chi tiết/phân loại.');
                }
                $checks = [];
                foreach ($tieuChi['criteria'] as $criterion) {
                    $ketQua = $nhom['checks'][$criterion['ma']] ?? '';
                    if (!in_array($ketQua, ['DAT', 'LOI'], true)) {
                        throw new InvalidArgumentException('Cần đánh giá đủ từng tiêu chí cho mỗi nhóm.');
                    }
                    if ($loai === 'DAT' && $ketQua === 'LOI') {
                        throw new InvalidArgumentException('Nhóm Đạt có tiêu chí Không đạt.');
                    }
                    $checks[$criterion['ma']] = $ketQua;
                }
                $maLoi = kiemTraVanBan($nhom['maLoi'] ?? '', 100);
                $moTa = kiemTraVanBan($nhom['moTa'] ?? '', 500);
                if ($loai === 'LOI' && ($maLoi === '' || $moTa === '')) {
                    throw new InvalidArgumentException('Mỗi nhóm lỗi cần mã/loại và mô tả lỗi.');
                }
                $tongTheoChiTiet[$chiTiet][$loai === 'DAT' ? 'dat' : 'loi'] += $soLuong;
                $dongHopLe[] = [
                    'ct' => $chiTiet,
                    'sl' => $soLuong,
                    'loai' => $loai,
                    'maLoi' => $maLoi,
                    'moTa' => $moTa,
                    'checks' => $checks
                ];
            }
            foreach ($tongTheoChiTiet as $chiTiet => $soLuong) {
                $tong = $soLuong['dat'] + $soLuong['loi'];
                $yc = kiemTraSoLuongBut($chiTietTheoMa[$chiTiet]['slYC']);
                if ($tong > $yc || ($hoanTat && $tong !== $yc)) {
                    throw new InvalidArgumentException('Tổng số đạt + lỗi phải bằng lượng yêu cầu khi hoàn tất; nháp không được vượt.');
                }
            }
            $json = json_encode([
                'version' => $phienBan + 1,
                'hoanTat' => $hoanTat,
                'nguoi' => $taiKhoan['maTK'],
                'thoiGian' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format(DATE_ATOM),
                'tieuChi' => $tieuChi,
                'ghiChu' => $ghiChu,
                'nhom' => $dongHopLe
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (strlen($json) > 100000) {
                throw new InvalidArgumentException('Dữ liệu QC quá lớn.');
            }
            if ($hoanTat) {
                foreach ($tongTheoChiTiet as $chiTiet => $soLuong) {
                    if ($soLuong['loi'] === 0) {
                        $ketQua = 'DAT_TOAN_BO';
                    } else {
                        if ($soLuong['dat'] === 0) {
                            $ketQua = 'KHONG_DAT';
                        } else {
                            $ketQua = 'DAT_MOT_PHAN';
                        }
                    }
                    $cauSQL = 'UPDATE ChiTietYCNhap SET slDat=?,slLoi=?,ketQuaKD=? WHERE maCTYN=? AND maPYCN=?';
                    $thamSoTruyVan2 = [
                        (string) $soLuong['dat'],
                        (string) $soLuong['loi'],
                        $ketQua,
                        $chiTiet,
                        $ma
                    ];
                    $stmt = mysqli_prepare($conn, $cauSQL);
                    mysqli_stmt_bind_param($stmt, 'sssss', $thamSoTruyVan2[0], $thamSoTruyVan2[1], $thamSoTruyVan2[2],
                    $thamSoTruyVan2[3], $thamSoTruyVan2[4]);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                foreach ($dongHopLe as $i => $nhom) {
                    if ($nhom['loai'] !== 'LOI') {
                        continue;
                    }
                    $maHL = 'HL' . strtoupper(substr(hash('sha256', $ma . '|' . $nhom['ct'] . '|' . $i), 0, 18));
                    $sqlLenh = 'SELECT maHL FROM HangLoi WHERE maHL=?';
                    $stmt = mysqli_prepare($conn, $sqlLenh);
                    mysqli_stmt_bind_param($stmt, 's', $maHL);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan3 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan3[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    if ($duLieuTruyVan3) {
                        throw new InvalidArgumentException('Hàng lỗi đã tồn tại; không ghi trùng.');
                    }
                    $cauSQL = "INSERT INTO HangLoi(maHL,slLoi,loaiLoi,moTaLoi,ngayPH,trangThai,maCTYN,maLo)
                        VALUES(?,?,?,?,CURRENT_DATE,'CHO_XU_LY',?,?)";
                    $thamSoTruyVan4 = [
                        $maHL,
                        (string) $nhom['sl'],
                        $nhom['maLoi'],
                        $nhom['moTa'],
                        $nhom['ct'],
                        $chiTietTheoMa[$nhom['ct']]['maLo']
                    ];
                    $stmt = mysqli_prepare($conn, $cauSQL);
                    mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan4[0], $thamSoTruyVan4[1], $thamSoTruyVan4[2],
                    $thamSoTruyVan4[3], $thamSoTruyVan4[4], $thamSoTruyVan4[5]);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            if ($hoanTat) {
                $sql = "UPDATE PhieuYCNhapKho SET qcDuLieu=?,qcPhienBan=qcPhienBan+1,trangThai='CHO_DIEU_PHOI',
                maTKQC=?,ngayKD=CURRENT_DATE,ghiChuKD=? WHERE maPYCN=? AND qcPhienBan=? AND trangThai='CHO_KIEM_DINH'";
            } else {
                $sql = "UPDATE PhieuYCNhapKho SET qcDuLieu=?,qcPhienBan=qcPhienBan+1 WHERE maPYCN=? AND qcPhienBan=? AND trangThai='CHO_KIEM_DINH'";
            }
            if ($hoanTat) {
                $params = [
                    $json,
                    $taiKhoan['maTK'],
                    $ghiChu,
                    $ma,
                    (string) $phienBan
                ];
            } else {
                $params = [
                    $json,
                    $ma,
                    (string) $phienBan
                ];
            }
            $stmt = mysqli_prepare($conn, $sql);
            if ($hoanTat) {
                mysqli_stmt_bind_param($stmt, 'sssss',
                    $params[0], $params[1], $params[2], $params[3], $params[4]);
            } else {
                mysqli_stmt_bind_param($stmt, 'sss', $params[0], $params[1], $params[2]);
            }
            mysqli_stmt_execute($stmt);
            $duLieuTruyVan5 = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan5 !== 1) {
                throw new InvalidArgumentException('QC đã được phiên khác cập nhật.');
            }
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
}
