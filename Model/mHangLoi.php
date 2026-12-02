<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMHangLoi
{
    public function layDuLieu($taiKhoan, $id = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $nguoiXem = kiemTraQuyenThanhPham($conn, $taiKhoan, ['GD']);
            $sql = "SELECT p.*,h.maLo,h.slLoi,h.loaiLoi,h.moTaLoi,h.trangThai trangThaiHL,l.maMH,m.tenMH,m.dvt,t.tenDN nguoiLap
                FROM PhieuXuLyHangLoi p JOIN HangLoi h ON h.maHL=p.maHL JOIN LoHang l ON l.maLo=h.maLo
                JOIN MatHang m ON m.maMH=l.maMH JOIN TaiKhoan t ON t.maTK=p.maTKLap
                WHERE p.trangThai<>'BAN_NHAP' OR ?='ADMIN'
                ORDER BY (p.trangThai='CHO_DUYET') DESC,p.ngayLap DESC,p.maPXL";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $nguoiXem['maVT']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan1 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan1[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ds = $duLieuTruyVan1;
            $phieu = null;
            foreach ($ds as $p) {
                if ($p['maPXL'] === $id) {
                    $phieu = $p;
                }
            }
            if ($id !== '' && !$phieu) {
                throw new InvalidArgumentException('Phiếu xử lý hàng lỗi không tồn tại.');
            }
            return [
                'dsPhieu' => $ds,
                'phieu' => $phieu
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function xuLy($taiKhoan, $data, $duyet)
    {
        $id = kiemTraMaChungTu($data['id'] ?? '');
        $lyDo = kiemTraVanBan($data['lyDoTC'] ?? '');
        $phuongAn = kiemTraVanBan($data['phuongAn'] ?? '', 100);
        $khac = kiemTraVanBan($data['phuongAnKhac'] ?? '', 80);
        $trangThai = [
            'SUA_CHUA_TAI_XU_LY' => 'CHO_SUA_CHUA_TAI_XU_LY',
            'TRA_NCC' => 'CHO_TRA_NCC',
            'LOAI_BO' => 'CHO_LOAI_BO',
            'KHAC' => 'CHO_XU_LY'
        ];
        if (!$duyet && $lyDo === '') {
            throw new InvalidArgumentException('Bắt buộc nhập lý do từ chối.');
        }
        if ($duyet && (!isset($trangThai[$phuongAn]) || ($phuongAn === 'KHAC' && $khac === ''))) {
            throw new InvalidArgumentException('Chọn phương án hợp lệ và mô tả nếu chọn Khác.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['GD']);
            $sql = "SELECT maKho FROM Kho WHERE maKho='KXL01' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan2 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan2[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = 'SELECT p.*,h.slLoi,h.maLo,h.trangThai trangThaiHL,l.maMH FROM PhieuXuLyHangLoi p JOIN HangLoi h ON h.maHL=p.maHL JOIN LoHang l ON l.maLo=h.maLo WHERE maPXL=? FOR UPDATE';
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
            $ds = $duLieuTruyVan3;
            if (!$ds || $ds[0]['trangThai'] !== 'CHO_DUYET') {
                throw new InvalidArgumentException('Phiếu không còn ở trạng thái Chờ duyệt.');
            }
            $p = $ds[0];
            if ($p['maKho'] !== 'KXL01') {
                throw new InvalidArgumentException('Phiếu xử lý phải thuộc kho xử lý hàng lỗi KXL01.');
            }
            if ($duyet) {
                if ($p['trangThaiHL'] !== 'CHO_XU_LY') {
                    throw new InvalidArgumentException('Hàng lỗi đã có phương án xử lý.');
                }
                $duLieuTruyVan4 = [];
                if ($phuongAn === 'TRA_NCC') {
                    $sql = 'SELECT maMH FROM NguyenLieu WHERE maMH=?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 's', $p['maMH']);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan4 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan4[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                }
                if ($phuongAn === 'TRA_NCC' && !$duLieuTruyVan4) {
                    throw new InvalidArgumentException('Trả nhà cung cấp chỉ áp dụng cho nguyên liệu.');
                }
                $sql = "SELECT COALESCE(SUM(n.slNhap),0) sl FROM ChiTietPhieuNhap n JOIN PhieuNhapKho pn ON pn.maPN=n.maPN WHERE n.maHL=? AND pn.maKho='KXL01' AND pn.trangThai='DA_XAC_NHAN' AND pn.loaiNhap='NHAP_HANG_LOI'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $p['maHL']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan5 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan5[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $nhap = $duLieuTruyVan5[0]['sl'];
                $sql = "SELECT COALESCE(SUM(t.slTon),0) sl FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK WHERE t.maLo=? AND v.maKho='KXL01'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $p['maLo']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan6 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan6[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $ton = $duLieuTruyVan6[0]['sl'];
                if (bccomp($nhap, $p['slLoi'], 3) !== 0 || bccomp($ton, $p['slLoi'], 3) < 0) {
                    throw new InvalidArgumentException('Hàng lỗi chưa nhập đủ hoặc tồn KXL01 đã thay đổi.');
                }
                $sql = 'UPDATE HangLoi SET trangThai=? WHERE maHL=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ss', $trangThai[$phuongAn], $p['maHL']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $sql = 'UPDATE PhieuXuLyHangLoi SET trangThai=?,phuongAnDuyet=?,lyDoTC=?,maTKDuyet=?,tgXL=NOW() WHERE maPXL=?';
            $thamSoTruyVan8 = [
                $duyet ? 'DA_DUYET' : 'TU_CHOI',
                $duyet ? ($phuongAn === 'KHAC' ? 'KHAC: ' . $khac : $phuongAn) : null,
                $duyet ? null : $lyDo,
                $taiKhoan['maTK'],
                $id
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssss', $thamSoTruyVan8[0], $thamSoTruyVan8[1], $thamSoTruyVan8[2], $thamSoTruyVan8[3],
            $thamSoTruyVan8[4]);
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
}
