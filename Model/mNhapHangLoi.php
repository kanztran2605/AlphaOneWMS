<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMNhapHangLoi
{
    public function deXuatXuLy($taiKhoan, $data, $gui = false)
    {
        $hl = kiemTraMaChungTu($data['maHL'] ?? '');
        $lyDo = kiemTraVanBan($data['lyDo'] ?? '');
        $pa = kiemTraVanBan($data['phuongAnDX'] ?? '', 100);
        if ($lyDo === '' || !in_array($pa, [
            'SUA_CHUA_TAI_XU_LY',
            'TRA_NCC',
            'LOAI_BO'
        ], true)) {
            throw new InvalidArgumentException('Cần lý do và phương án xử lý hợp lệ.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            kiemTraPhanCongKho($conn, $taiKhoan, 'KXL01');
            $this->sucChua($conn);
            $sql = "SELECT h.*,l.maMH FROM HangLoi h JOIN LoHang l ON l.maLo=h.maLo WHERE h.maHL=? AND h.trangThai='CHO_XU_LY' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $hl);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan1 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan1[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ds = $duLieuTruyVan1;
            if (!$ds) {
                throw new InvalidArgumentException('Hàng lỗi không còn chờ xử lý.');
            }
            $h = $ds[0];
            $duLieuTruyVan2 = [];
            if ($pa === 'TRA_NCC') {
                $sql = 'SELECT maMH FROM NguyenLieu WHERE maMH=?';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $h['maMH']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan2 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan2[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if ($pa === 'TRA_NCC' && !$duLieuTruyVan2) {
                throw new InvalidArgumentException('Chỉ nguyên liệu từ nhà cung cấp được đề xuất trả NCC.');
            }
            $sql = "SELECT COALESCE(SUM(n.slNhap),0) sl FROM ChiTietPhieuNhap n JOIN PhieuNhapKho p ON p.maPN=n.maPN WHERE n.maHL=? AND p.maKho='KXL01' AND p.loaiNhap='NHAP_HANG_LOI' AND p.trangThai='DA_XAC_NHAN'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $hl);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan3 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan3[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $nhap = $duLieuTruyVan3[0]['sl'];
            $sql = "SELECT COALESCE(SUM(t.slTon),0) sl FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK WHERE t.maLo=? AND v.maKho='KXL01'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $h['maLo']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan4 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan4[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ton = $duLieuTruyVan4[0]['sl'];
            if (bccomp($nhap, $h['slLoi'], 3) !== 0 || bccomp($ton, $h['slLoi'], 3) < 0) {
                throw new InvalidArgumentException('Hàng lỗi chưa thực nhập đủ hoặc không còn đủ tại KXL01.');
            }
            $sql = 'SELECT * FROM PhieuXuLyHangLoi WHERE maHL=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $hl);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan5 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan5[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $cu = $duLieuTruyVan5;
            $id = '';
            foreach ($cu as $p) {
                if (in_array($p['trangThai'], ['CHO_DUYET', 'DA_DUYET'], true)) {
                    throw new InvalidArgumentException('Bản ghi đã có phiếu chờ duyệt hoặc đã xử lý.');
                }
                if ($p['trangThai'] === 'BAN_NHAP' && $p['maTKLap'] === $taiKhoan['maTK']) {
                    $id = $p['maPXL'];
                }
            }
            if ($id === '') {
                $id = taoMaChungTu('XL');
                $sql = "INSERT INTO PhieuXuLyHangLoi(maPXL,ngayLap,lyDo,phuongAnDX,trangThai,maHL,maKho,maTKLap) VALUES(?,CURRENT_DATE,?,?,?,?,'KXL01',?)";
                $thamSoTruyVan6 = [
                    $id,
                    $lyDo,
                    $pa,
                    $gui ? 'CHO_DUYET' : 'BAN_NHAP',
                    $hl,
                    $taiKhoan['maTK']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan6[0], $thamSoTruyVan6[1], $thamSoTruyVan6[2],
                $thamSoTruyVan6[3], $thamSoTruyVan6[4], $thamSoTruyVan6[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $sql = 'UPDATE PhieuXuLyHangLoi SET lyDo=?,phuongAnDX=?,trangThai=? WHERE maPXL=?';
                $thamSoTruyVan7 = [
                    $lyDo,
                    $pa,
                    $gui ? 'CHO_DUYET' : 'BAN_NHAP',
                    $id
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan7[0], $thamSoTruyVan7[1], $thamSoTruyVan7[2],
                $thamSoTruyVan7[3]);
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

    public function layDeXuat($taiKhoan)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            kiemTraPhanCongKho($conn, $taiKhoan, 'KXL01');
            $sql = "SELECT h.*,m.tenMH,m.dvt FROM HangLoi h JOIN LoHang l ON l.maLo=h.maLo JOIN MatHang m ON m.maMH=l.maMH WHERE h.trangThai='CHO_XU_LY'
                AND h.slLoi=(SELECT COALESCE(SUM(n.slNhap),0) FROM ChiTietPhieuNhap n JOIN PhieuNhapKho p ON p.maPN=n.maPN WHERE n.maHL=h.maHL AND p.maKho='KXL01' AND p.loaiNhap='NHAP_HANG_LOI' AND p.trangThai='DA_XAC_NHAN')
                AND h.slLoi<=(SELECT COALESCE(SUM(t.slTon),0) FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK WHERE t.maLo=h.maLo AND v.maKho='KXL01')
                AND NOT EXISTS(SELECT 1 FROM PhieuXuLyHangLoi x WHERE x.maHL=h.maHL AND x.trangThai IN ('CHO_DUYET','DA_DUYET')) ORDER BY h.maHL";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan8 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan8[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = "SELECT p.*,h.maLo,h.trangThai AS trangThaiHL,l.maMH,m.tenMH
                FROM PhieuXuLyHangLoi p JOIN HangLoi h ON h.maHL=p.maHL
                JOIN LoHang l ON l.maLo=h.maLo JOIN MatHang m ON m.maMH=l.maMH
                WHERE p.maKho='KXL01' ORDER BY p.ngayLap DESC,p.maPXL";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan9 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan9[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            return [
                'hangLoi' => $duLieuTruyVan8,
                'dsDeXuat' => $duLieuTruyVan9
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function nguon($conn, $id, $choNguonCu = false)
    {
        $sql = "SELECT * FROM PhieuYCNhapKho WHERE maPYCN=? AND loaiNhap IN ('NHAP_NGUYEN_LIEU','NHAP_THANH_PHAM') FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan10 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan10[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p = $duLieuTruyVan10;
        if (!$p || !$p[0]['ngayKD']) {
            throw new InvalidArgumentException('Thiếu phiếu nguồn/kết quả kiểm định.');
        }
        $p = $p[0];
        if ($p['loaiNhap'] !== 'NHAP_THANH_PHAM' && !$choNguonCu) {
            throw new DomainException('Chức năng này chỉ nhận thành phẩm lỗi từ QC.');
        }
        if ($p['loaiNhap'] === 'NHAP_THANH_PHAM') {
            $src = layPhieuYeuCauThanhPham($conn, $id, [
                'maVT' => 'NVDPK'
            ], true);
            // Nguồn đã hoàn thành vẫn được dùng để nhập phần hàng lỗi còn chờ.
            if ($src['trangThaiKHSX'] === 'HOAN_THANH') {
                $src['trangThaiKHSX'] = 'SAN_SANG_SX';
            }
            kiemTraNguonKiemDinh($src);
        } else {
            $q = json_decode($p['qcDuLieu'] ?? '', true);
            if (($q['loai'] ?? '') !== 'NGUYEN_LIEU') {
                throw new InvalidArgumentException('Thiếu kiểm định đợt giao nguyên liệu.');
            }
        }
        $sql = 'SELECT h.*,y.maPYCN,y.slLoi slLoiNguon,l.maMH,m.tenMH,m.dvt FROM HangLoi h JOIN ChiTietYCNhap y ON y.maCTYN=h.maCTYN AND y.maLo=h.maLo JOIN LoHang l ON l.maLo=h.maLo JOIN MatHang m ON m.maMH=l.maMH WHERE y.maPYCN=? ORDER BY h.maHL FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan11 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan11[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p['loi'] = $duLieuTruyVan11;
        if (!$p['loi']) {
            throw new InvalidArgumentException('Phiếu nguồn không có bản ghi hàng lỗi.');
        }
        $tong = [];
        foreach ($p['loi'] as $h) {
            $tong[$h['maCTYN']] = bcadd($tong[$h['maCTYN']] ?? '0', $h['slLoi'], 3);
        }
        foreach ($p['loi'] as $h) {
            if (bccomp($tong[$h['maCTYN']], $h['slLoiNguon'], 3) !== 0) {
                throw new InvalidArgumentException('Bản ghi lỗi không khớp số lỗi kiểm định.');
            }
        }
        return $p;
    }

    public function sucChua($conn)
    {
        $sql = "SELECT maKho FROM Kho WHERE maKho='KXL01' AND loaiKho='HANG_LOI' AND trangThai='HOAT_DONG' FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan12 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan12[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$duLieuTruyVan12) {
            throw new InvalidArgumentException('Kho xử lý hàng lỗi chưa hoạt động.');
        }
        $sql = "SELECT t.maTK FROM PhanCongKho pc JOIN TaiKhoan t ON t.maTK=pc.maTK JOIN VaiTro v ON v.maVT=t.maVT WHERE pc.maKho='KXL01' AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan13 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan13[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        if (!$duLieuTruyVan13) {
            throw new InvalidArgumentException('Kho xử lý hàng lỗi chưa có NVQLK phụ trách.');
        }
        $sql = "SELECT v.*,v.sucChua-COALESCE((SELECT SUM(t.slTon) FROM TonKho t WHERE t.maVTK=v.maVTK),0) conLai FROM ViTriKho v WHERE v.maKho='KXL01' AND v.trangThai='HOAT_DONG' AND v.khuVuc IN ('HL_BUT','HL_VO','HL_CAI','HL_BO','HL_MUC') AND v.sucChua IS NOT NULL ORDER BY v.maVTK FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan14 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan14[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $ds = $duLieuTruyVan14;
        $donVi = [
            'HL_BUT' => 'Bút',
            'HL_VO' => 'Vỏ',
            'HL_CAI' => 'Cái',
            'HL_BO' => 'Bộ',
            'HL_MUC' => 'Chai/lọ'
        ];
        foreach ($ds as & $v) {
            $v['dvt'] = $donVi[$v['khuVuc']];
        }
        unset($v);
        return $ds;
    }

    public function layPhan($conn, $id, $taiKhoan)
    {
        kiemTraPhanCongKho($conn, $taiKhoan, 'KXL01');
        $sql = "SELECT * FROM PhieuYCNhapKho WHERE maPYCN=? AND loaiNhap='NHAP_HANG_LOI' FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan15 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan15[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p = $duLieuTruyVan15;
        if (!$p) {
            throw new InvalidArgumentException('Phiếu nhập hàng lỗi không tồn tại.');
        }
        $p = $p[0];
        $nguon = $this->nguon($conn, $p['maPYCNguon'], true);
        $map = json_decode($p['qcDuLieu'] ?? '', true)['hangLoi'] ?? [];
        $sql = 'SELECT b.*,y.maLo,l.maMH,m.tenMH,m.dvt FROM PhanBoNhapKho b JOIN ChiTietYCNhap y ON y.maCTYN=b.maCTYN AND y.maPYCN=b.maPYCN JOIN LoHang l ON l.maLo=y.maLo JOIN MatHang m ON m.maMH=l.maMH WHERE b.maPYCN=? FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $id);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan16 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan16[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $p['phan'] = $duLieuTruyVan16;
        $loi = array_column($nguon['loi'], null, 'maHL');
        foreach ($p['phan'] as & $b) {
            $h = $loi[$map[$b['maCTYN']] ?? ''] ?? null;
            if (!$h || $h['maLo'] !== $b['maLo'] || $b['maKho'] !== 'KXL01' || bccomp($h['slLoi'], $b['slDieuPhoi'],
            3) !== 0) {
                throw new InvalidArgumentException('Phần hàng lỗi không khớp nguồn.');
            }
            $b['maHL'] = $h['maHL'];
            $b['conNhap'] = bcsub($b['slDieuPhoi'], $b['slDaNhap'], 3);
        }
        unset($b);
        return $p;
    }

    public function layDuLieu($taiKhoan, $id = '', $nhap = false)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraQuyenThanhPham($conn, $taiKhoan, $nhap ? ['NVQLK'] : ['NVDPK']);
            if ($nhap) {
                kiemTraPhanCongKho($conn, $taiKhoan, 'KXL01');
            }
            // Lấy thêm người lập và KHSX để bảng hàng lỗi có đủ thông tin như các loại nhập khác.
            $sql = "SELECT p.maPYCN,p.ngayLap,p.ngayKD,p.loaiNhap,p.trangThai,p.maTKLap,k.maKHSX,kh.maDH FROM PhieuYCNhapKho p
                LEFT JOIN ChiTietKHSX k ON k.maCTKHSX=p.maCTKHSX
                LEFT JOIN KeHoachSX kh ON kh.maKHSX=k.maKHSX
                WHERE p.loaiNhap='NHAP_THANH_PHAM' AND EXISTS(SELECT 1 FROM ChiTietYCNhap y JOIN HangLoi h ON h.maCTYN=y.maCTYN AND h.maLo=y.maLo WHERE y.maPYCN=p.maPYCN) AND NOT EXISTS(SELECT 1 FROM PhieuYCNhapKho f WHERE f.maPYCNguon=p.maPYCN AND f.loaiNhap='NHAP_HANG_LOI') ORDER BY p.maPYCN";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan17 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan17[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ds = $duLieuTruyVan17;
            $sql = "SELECT p.*,kh.maKHSX,kh.maDH FROM PhieuYCNhapKho p
                LEFT JOIN PhieuYCNhapKho s ON s.maPYCN=p.maPYCNguon
                LEFT JOIN ChiTietKHSX k ON k.maCTKHSX=s.maCTKHSX
                LEFT JOIN DonBoSungNL d ON d.maDBS=s.maDBS
                LEFT JOIN KeHoachSX kh ON kh.maKHSX=COALESCE(k.maKHSX,d.maKHSX)
                WHERE p.loaiNhap='NHAP_HANG_LOI' ORDER BY p.ngayLap DESC,p.maPYCN";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan18 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan18[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $phieu = $duLieuTruyVan18;
            $phanChoNhap = [];
            if ($nhap) {
                // KXL01 đã được kiểm tra phân công ở trên, giữ nguyên từng dòng phân bổ.
                $sql = "SELECT b.maKho,b.maPYCN,b.slDieuPhoi,b.slDaNhap,y.maLo,l.maMH,m.tenMH,m.dvt,
                    p.maPYCNguon,p.trangThai,kh.maKHSX,kh.maDH,b.slDieuPhoi-b.slDaNhap AS conNhap
                    FROM PhanBoNhapKho b JOIN PhieuYCNhapKho p ON p.maPYCN=b.maPYCN
                    JOIN ChiTietYCNhap y ON y.maCTYN=b.maCTYN AND y.maPYCN=b.maPYCN
                    JOIN LoHang l ON l.maLo=y.maLo JOIN MatHang m ON m.maMH=l.maMH
                    LEFT JOIN PhieuYCNhapKho s ON s.maPYCN=p.maPYCNguon
                    LEFT JOIN ChiTietKHSX k ON k.maCTKHSX=s.maCTKHSX
                    LEFT JOIN DonBoSungNL d ON d.maDBS=s.maDBS
                    LEFT JOIN KeHoachSX kh ON kh.maKHSX=COALESCE(k.maKHSX,d.maKHSX)
                    WHERE p.loaiNhap='NHAP_HANG_LOI' AND p.trangThai='DA_DIEU_PHOI'
                    AND b.maKho='KXL01' AND b.slDaNhap<b.slDieuPhoi
                    ORDER BY p.ngayLap DESC,p.maPYCN,b.maNhomDP,b.maPBN";
                $phanChoNhap = mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);
            }
            return [
                'dsNguon' => $ds,
                'dsPhieu' => $phieu,
                'phanChoNhap' => $phanChoNhap,
                'phieu' => $id !== '' ? ($nhap ? $this->layPhan($conn, $id, $taiKhoan) : $this->nguon($conn, $id)) : null,
                'viTri' => $this->sucChua($conn)
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function dieuPhoi($taiKhoan, $id, $note)
    {
        $id = kiemTraMaChungTu($id);
        $note = kiemTraVanBan($note);
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $vt = $this->sucChua($conn);
            $sql = "SELECT maPYCN FROM PhieuYCNhapKho WHERE maPYCNguon=? AND loaiNhap='NHAP_HANG_LOI' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan19 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan19[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $cu = $duLieuTruyVan19;
            if ($cu) {
                mysqli_commit($conn);
                return $cu[0]['maPYCN'];
            }
            $src = $this->nguon($conn, $id);
            // Giữ sức chứa riêng từng đơn vị, không cộng bút với mực hoặc linh kiện.
            $can = [];
            $trong = [];
            foreach ($src['loi'] as $h) {
                $can[$h['dvt']] = bcadd($can[$h['dvt']] ?? '0', $h['slLoi'], 3);
            }
            foreach ($vt as $v) {
                $trong[$v['dvt']] = bcadd($trong[$v['dvt']] ?? '0', $v['conLai'], 3);
            }
            $sql = "SELECT b.slDieuPhoi,b.slDaNhap,m.dvt FROM PhanBoNhapKho b JOIN ChiTietYCNhap y ON y.maCTYN=b.maCTYN AND y.maPYCN=b.maPYCN JOIN LoHang l ON l.maLo=y.maLo JOIN MatHang m ON m.maMH=l.maMH WHERE b.maKho='KXL01' AND b.trangThai='DA_DIEU_PHOI' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan20 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan20[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $cho = $duLieuTruyVan20;
            foreach ($cho as $b) {
                $can[$b['dvt']] = bcadd($can[$b['dvt']] ?? '0', bcsub($b['slDieuPhoi'], $b['slDaNhap'], 3), 3);
            }
            foreach ($can as $dvt => $sl) {
                if (bccomp($sl, $trong[$dvt] ?? '0', 3) > 0) {
                    throw new InvalidArgumentException('Kho xử lý hàng lỗi không đủ sức chứa cho đơn vị ' . $dvt);
                }
            }
            $ma = taoMaTuanTu($conn, 'PhieuYCNhapKho', 'maPYCN', 'YCNHL');
            $nhom = taoMaTuanTu($conn, 'PhanBoNhapKho', 'maNhomDP', 'GNHL');
            $map = [];
            $sql = "INSERT INTO PhieuYCNhapKho(maPYCN,ngayLap,loaiNhap,trangThai,tgDP,ghiChu,maPYCNguon,maTKLap) VALUES(?,CURRENT_DATE,'NHAP_HANG_LOI','DA_DIEU_PHOI',NOW(),?,?,?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $ma, $note, $id, $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($src['loi'] as $h) {
                $ct = taoMaChungTu('YN');
                $map[$ct] = $h['maHL'];
                $sql = 'INSERT INTO ChiTietYCNhap(maCTYN,maPYCN,maLo,slYC) VALUES(?,?,?,?)';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $ct, $ma, $h['maLo'], $h['slLoi']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sql = "INSERT INTO PhanBoNhapKho(maPBN,maPYCN,maCTYN,maKho,maTKDP,maNhomDP,slDieuPhoi,trangThai) VALUES(?,?,?,'KXL01',?,?,?,'DA_DIEU_PHOI')";
                $thamSoTruyVan23 = [
                    taoMaTuanTu($conn, 'PhanBoNhapKho', 'maPBN', 'PBN'),
                    $ma,
                    $ct,
                    $taiKhoan['maTK'],
                    $nhom,
                    $h['slLoi']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan23[0], $thamSoTruyVan23[1], $thamSoTruyVan23[2],
                $thamSoTruyVan23[3], $thamSoTruyVan23[4], $thamSoTruyVan23[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $sql = 'UPDATE PhieuYCNhapKho SET qcDuLieu=? WHERE maPYCN=?';
            $thamSoTruyVan24 = [json_encode([
                'hangLoi' => $map
            ], JSON_THROW_ON_ERROR), $ma];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $thamSoTruyVan24[0], $thamSoTruyVan24[1]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $ma;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function nhap($taiKhoan, $data, $luu = false)
    {
        $ticket = $data['ticket'] ?? '';
        if ($luu) {
            if (!is_string($ticket) || ($_SESSION['nhap_loi'][$ticket]['owner'] ?? '') !== $taiKhoan['maTK']) {
                throw new DomainException('Bản xem trước không hợp lệ.');
            }
            $data = $_SESSION['nhap_loi'][$ticket];
            if (isset($data['daLuu'])) {
                return $data['daLuu'];
            }
        }
        $id = kiemTraMaChungTu($data['id'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
            $vt = array_column($this->sucChua($conn), null, 'maVTK');
            $p = $this->layPhan($conn, $id, $taiKhoan);
            if ($p['trangThai'] !== 'DA_DIEU_PHOI') {
                throw new InvalidArgumentException('Phiếu không còn chờ nhập.');
            }
            $pb = array_column($p['phan'], null, 'maPBN');
            $tong = [];
            $tongVT = [];
            $rows = [];
            $donVi = [];
            $nhap = $data['nhap'] ?? [];
            if (!is_array($nhap) || count($nhap) > 300) {
                throw new InvalidArgumentException('Dòng nhập không hợp lệ.');
            }
            foreach ($nhap as $r) {
                if (($r['sl'] ?? '') === '' || ($r['sl'] ?? '') === '0') {
                    continue;
                }
                $b = kiemTraMaChungTu($r['pb'] ?? '');
                $v = kiemTraMaChungTu($r['vt'] ?? '');
                $sl = kiemTraSoLuongDuong($r['sl'] ?? '');
                if (!isset($pb[$b], $vt[$v])) {
                    throw new InvalidArgumentException('Phần/vị trí ngoài kho được giao.');
                }
                if ($pb[$b]['dvt'] !== $vt[$v]['dvt']) {
                    throw new InvalidArgumentException('Vị trí hàng lỗi không đúng đơn vị tính.');
                }
                kiemTraSoLuongTheoDonVi($sl, $pb[$b]['dvt']);
                $sql = 'SELECT DISTINCT m.dvt FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo JOIN MatHang m ON m.maMH=l.maMH WHERE t.maVTK=? AND t.slTon>0';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $v);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan25 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan25[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $tonCu = $duLieuTruyVan25;
                foreach ($tonCu as $t) {
                    if ($t['dvt'] !== $pb[$b]['dvt']) {
                        throw new InvalidArgumentException('Vị trí đang chứa hàng khác đơn vị tính.');
                    }
                }
                $donVi[$v][$pb[$b]['dvt']] = true;
                if (count($donVi[$v]) > 1) {
                    throw new InvalidArgumentException('Không cộng chung sức chứa khác đơn vị.');
                }
                $tong[$b] = bcadd($tong[$b] ?? '0', $sl, 3);
                $tongVT[$v] = bcadd($tongVT[$v] ?? '0', $sl, 3);
                $rows[] = [
                    'pb' => $b,
                    'vt' => $v,
                    'sl' => $sl
                ];
            }
            if (!$rows) {
                throw new InvalidArgumentException('Cần ít nhất một dòng thực nhập dương.');
            }
            foreach ($tong as $b => $sl) {
                if (bccomp($sl, $pb[$b]['conNhap'], 3) > 0) {
                    throw new InvalidArgumentException('Vượt số lỗi còn chờ nhập.');
                }
            }
            foreach ($tongVT as $v => $sl) {
                if (bccomp($sl, $vt[$v]['conLai'], 3) > 0) {
                    throw new InvalidArgumentException('Vị trí không đủ sức chứa.');
                }
            }
            if (!$luu) {
                mysqli_commit($conn);
                $ticket = bin2hex(random_bytes(16));
                $_SESSION['nhap_loi'][$ticket] = [
                    'owner' => $taiKhoan['maTK'],
                    'id' => $id,
                    'nhap' => $nhap
                ];
                return [
                    'ticket' => $ticket,
                    'rows' => $rows
                ];
            }
            $maPN = taoMaTuanTu($conn, 'PhieuNhapKho', 'maPN', 'PNHL');
            $sql = "INSERT INTO PhieuNhapKho(maPN,ngayNhap,loaiNhap,trangThai,maPYCN,maKho,maTKLap) VALUES(?,NOW(),'NHAP_HANG_LOI','DA_XAC_NHAN',?,'KXL01',?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sss', $maPN, $id, $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($rows as $r) {
                $b = $pb[$r['pb']];
                $sql = 'INSERT INTO ChiTietPhieuNhap(maCTPN,slNhap,maPN,maLo,maVTK,maHL,maPBN) VALUES(?,?,?,?,?,?,?)';
                $thamSoTruyVan27 = [
                    taoMaChungTu('IN'),
                    $r['sl'],
                    $maPN,
                    $b['maLo'],
                    $r['vt'],
                    $b['maHL'],
                    $r['pb']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sssssss', $thamSoTruyVan27[0], $thamSoTruyVan27[1], $thamSoTruyVan27[2],
                $thamSoTruyVan27[3], $thamSoTruyVan27[4], $thamSoTruyVan27[5], $thamSoTruyVan27[6]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $sql = 'INSERT INTO TonKho(maTon,slTon,maLo,maVTK) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE slTon=slTon+VALUES(slTon),ngayCN=NOW()';
                $thamSoTruyVan28 = [
                    taoMaChungTu('TK'),
                    $r['sl'],
                    $b['maLo'],
                    $r['vt']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan28[0], $thamSoTruyVan28[1], $thamSoTruyVan28[2],
                $thamSoTruyVan28[3]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            foreach ($tong as $b => $sl) {
                $sql = "UPDATE PhanBoNhapKho SET slDaNhap=slDaNhap+?,trangThai=IF(slDaNhap=slDieuPhoi,'DA_NHAP_KHO','DA_DIEU_PHOI') WHERE maPBN=? AND maPYCN=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'sss', $sl, $b, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $sql = 'SELECT maPBN FROM PhanBoNhapKho WHERE maPYCN=? AND slDaNhap<slDieuPhoi';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan30 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan30[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan30) {
                $sql = "UPDATE PhieuYCNhapKho SET trangThai='DA_NHAP_KHO' WHERE maPYCN=?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            $_SESSION['nhap_loi'][$ticket]['daLuu'] = $maPN;
            return $maPN;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
