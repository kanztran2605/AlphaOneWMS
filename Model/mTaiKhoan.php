<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
include_once __DIR__ . '/mChinhSachGhiNghiepVu.php';

class clsMTaiKhoan
{
    // Khóa theo cùng thứ tự để hai Admin không cùng loại bỏ người quản trị cuối.
    private function kiemTraQuanTri($conn, $maAdmin)
    {
        kiemTraGhiNghiepVu($conn);
        $vaiTro = [];
        $kq = mysqli_query($conn, 'SELECT maVT,trangThai FROM VaiTro ORDER BY maVT FOR UPDATE');
        while ($row = mysqli_fetch_assoc($kq)) {
            $vaiTro[$row['maVT']] = $row['trangThai'];
        }
        $taiKhoan = [];
        $kq = mysqli_query($conn, 'SELECT maTK,maVT,trangThai FROM TaiKhoan ORDER BY maTK FOR UPDATE');
        while ($row = mysqli_fetch_assoc($kq)) {
            $taiKhoan[$row['maTK']] = $row;
        }
        $admin = $taiKhoan[$maAdmin] ?? null;
        if (!$admin || $admin['maVT'] !== 'ADMIN' || $admin['trangThai'] !== 'HOAT_DONG'
            || ($vaiTro['ADMIN'] ?? '') !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Admin đang hoạt động được quản lý tài khoản.');
        }
        return ['taiKhoan' => $taiKhoan, 'vaiTro' => $vaiTro];
    }

    public function luuTaiKhoan($action, $form, $matKhau, $maAdmin)
    {
        if (!in_array($action, ['add', 'edit', 'khoa', 'mo_khoa'], true)) {
            throw new DomainException('Thao tác tài khoản không hợp lệ.');
        }
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            mysqli_begin_transaction($conn);
            $duLieu = $this->kiemTraQuanTri($conn, $maAdmin);
            $maTK = $form['maTK'];
            $cu = $duLieu['taiKhoan'][$maTK] ?? null;
            if ($action === 'add' && $cu) {
                throw new DomainException('Mã tài khoản đã được sử dụng.');
            }
            if ($action !== 'add' && !$cu) {
                throw new DomainException('Tài khoản không còn tồn tại.');
            }
            $maVT = $action === 'add' || $action === 'edit' ? $form['maVT'] : $cu['maVT'];
            $trangThai = $action === 'add' || $action === 'mo_khoa' ? 'HOAT_DONG' : $cu['trangThai'];
            if ($action === 'khoa') {
                $trangThai = 'KHOA';
            }
            if ($action !== 'khoa' && (!in_array($maVT, ['ADMIN','GD','NVDPK','NVQLK','QC','QUAN_DOC'], true)
                || ($duLieu['vaiTro'][$maVT] ?? '') !== 'HOAT_DONG')) {
                throw new DomainException('Vai trò không tồn tại hoặc đã ngừng hoạt động.');
            }
            if ($cu && $cu['maVT'] === 'ADMIN' && $cu['trangThai'] === 'HOAT_DONG'
                && ($maVT !== 'ADMIN' || $trangThai !== 'HOAT_DONG')) {
                $soAdmin = 0;
                foreach ($duLieu['taiKhoan'] as $tk) {
                    if ($tk['maVT'] === 'ADMIN' && $tk['trangThai'] === 'HOAT_DONG') {
                        $soAdmin++;
                    }
                }
                if ($soAdmin <= 1) {
                    throw new DomainException('Không thể khóa hoặc đổi vai trò Admin hoạt động cuối cùng.');
                }
            }
            if ($action === 'add' || $action === 'edit') {
                $tenDN = $form['tenDN'];
                $email = $form['email'] === '' ? null : $form['email'];
                $sdt = $form['sdt'] === '' ? null : $form['sdt'];
                if ($maTK === '' || mb_strlen($maTK) > 20 || trim($tenDN) === '' || mb_strlen($tenDN) > 80
                    || ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150))
                    || ($sdt !== null && !preg_match('/^\+?[0-9][0-9 ().-]{2,19}$/D', $sdt))) {
                    throw new DomainException('Mã, tên đăng nhập, email hoặc số điện thoại không hợp lệ.');
                }
                if (!is_string($matKhau) || (($action === 'add' || $matKhau !== '')
                    && (strlen($matKhau) < 8 || strlen($matKhau) > 72 || strpos($matKhau, "\0") !== false))) {
                    throw new DomainException('Mật khẩu cần từ 8 đến 72 byte và không chứa ký tự null.');
                }
                if ($cu && $maVT !== $cu['maVT']) {
                    $stmt = mysqli_prepare($conn, 'SELECT (SELECT COUNT(*) FROM PhanCongKho WHERE maTK=?) + (SELECT COUNT(*) FROM PhanCongXuong WHERE maTK=?) AS soPhanCong');
                    mysqli_stmt_bind_param($stmt, 'ss', $maTK, $maTK);
                    mysqli_stmt_execute($stmt);
                    $soPhanCong = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['soPhanCong'];
                    mysqli_stmt_close($stmt);
                    if ($soPhanCong > 0) {
                        throw new DomainException('Hãy gỡ phân công kho/xưởng trước khi đổi vai trò.');
                    }
                }
                if ($action === 'add') {
                    $hash = password_hash($matKhau, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, 'INSERT INTO TaiKhoan (maTK,tenDN,matKhau,email,sdt,maVT,trangThai) VALUES (?,?,?,?,?,?,?)');
                    mysqli_stmt_bind_param($stmt, 'sssssss', $maTK, $tenDN, $hash, $email, $sdt, $maVT, $trangThai);
                } else {
                    $stmt = mysqli_prepare($conn, 'UPDATE TaiKhoan SET tenDN=?,email=?,sdt=?,maVT=?,ngayCN=NOW() WHERE maTK=?');
                    mysqli_stmt_bind_param($stmt, 'sssss', $tenDN, $email, $sdt, $maVT, $maTK);
                }
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if ($action === 'edit' && $matKhau !== '') {
                    $hash = password_hash($matKhau, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, 'UPDATE TaiKhoan SET matKhau=? WHERE maTK=?');
                    mysqli_stmt_bind_param($stmt, 'ss', $hash, $maTK);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE TaiKhoan SET trangThai=?,ngayCN=NOW() WHERE maTK=?');
                mysqli_stmt_bind_param($stmt, 'ss', $trangThai, $maTK);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            return true;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    public function luuPhanCong($action, $maTK, $danhSach, $maAdmin)
    {
        if (!in_array($action, ['phan_cong_kho', 'phan_cong_xuong'], true) || !is_array($danhSach)) {
            throw new DomainException('Phân công không hợp lệ.');
        }
        $laKho = $action === 'phan_cong_kho';
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            mysqli_begin_transaction($conn);
            $duLieu = $this->kiemTraQuanTri($conn, $maAdmin);
            $tk = $duLieu['taiKhoan'][$maTK] ?? null;
            $vaiTroCan = $laKho ? 'NVQLK' : 'QUAN_DOC';
            if (!$tk || $tk['maVT'] !== $vaiTroCan || $tk['trangThai'] !== 'HOAT_DONG'
                || ($duLieu['vaiTro'][$vaiTroCan] ?? '') !== 'HOAT_DONG') {
                throw new DomainException('Tài khoản/vai trò phải đang hoạt động và đúng NVQLK/Quản đốc.');
            }
            // Các câu SQL cố định, không nhận tên bảng/cột từ biểu mẫu.
            if ($laKho) {
                $sqlDanhSach = 'SELECT maKho AS ma,trangThai FROM Kho ORDER BY maKho FOR UPDATE';
                $sqlCu = 'SELECT maKho AS ma FROM PhanCongKho WHERE maTK=?';
                $sqlXoa = 'DELETE FROM PhanCongKho WHERE maTK=?';
                $sqlThem = 'INSERT INTO PhanCongKho (maTK,maKho) VALUES (?,?)';
            } else {
                $sqlDanhSach = 'SELECT maX AS ma,trangThai FROM Xuong ORDER BY maX FOR UPDATE';
                $sqlCu = 'SELECT maX AS ma FROM PhanCongXuong WHERE maTK=?';
                $sqlXoa = 'DELETE FROM PhanCongXuong WHERE maTK=?';
                $sqlThem = 'INSERT INTO PhanCongXuong (maTK,maX) VALUES (?,?)';
            }
            $trangThai = [];
            $kq = mysqli_query($conn, $sqlDanhSach);
            while ($row = mysqli_fetch_assoc($kq)) {
                $trangThai[$row['ma']] = $row['trangThai'];
            }
            foreach ($danhSach as $ma) {
                if (!is_string($ma) || ($trangThai[$ma] ?? '') !== 'HOAT_DONG') {
                    throw new DomainException('Kho/xưởng không tồn tại hoặc đã ngừng hoạt động.');
                }
            }
            // Checkbox bị vô hiệu không được gửi lên: giữ phân công cũ ở nơi đã ngừng hoạt động.
            $stmt = mysqli_prepare($conn, $sqlCu);
            mysqli_stmt_bind_param($stmt, 's', $maTK);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($kq)) {
                if (($trangThai[$row['ma']] ?? '') !== 'HOAT_DONG') {
                    $danhSach[] = $row['ma'];
                }
            }
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($conn, $sqlXoa);
            mysqli_stmt_bind_param($stmt, 's', $maTK);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($conn, $sqlThem);
            foreach (array_unique($danhSach) as $ma) {
                mysqli_stmt_bind_param($stmt, 'ss', $maTK, $ma);
                mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return true;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $p->dongketnoi($conn);
        }
    }

    private function themTenHienThi($row)
    {
        if (!$row) return null;
        $ten = include __DIR__ . '/../config/tai_khoan_hien_thi.php';
        $row['tenHienThi'] = $ten[$row['maTK']] ?? ($row['tenVT'] ?? $row['tenDN']);
        return $row;
    }

    public function layTheoTenDN($tenDN)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT t.maTK,t.tenDN,t.matKhau,t.maVT,
            t.trangThai,v.tenVT,v.trangThai AS trangThaiVT
            FROM TaiKhoan t JOIN VaiTro v ON t.maVT=v.maVT WHERE t.tenDN=? LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $tenDN);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($kq);
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        return $this->themTenHienThi($row);
    }

    public function layTheoMa($maTK)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT t.maTK,t.tenDN,t.email,t.sdt,t.trangThai,
            t.ngayTao,t.ngayCN,t.maVT,v.tenVT,v.trangThai AS trangThaiVT
            FROM TaiKhoan t LEFT JOIN VaiTro v ON t.maVT=v.maVT WHERE t.maTK=? LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maTK);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($kq);
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        return $this->themTenHienThi($row);
    }

    public function layDanhSach($tuKhoa = '')
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $tim = '%' . $tuKhoa . '%';
        $sql = 'SELECT t.maTK,t.tenDN,t.email,t.sdt,t.maVT,
            t.trangThai,v.tenVT FROM TaiKhoan t LEFT JOIN VaiTro v ON t.maVT=v.maVT
            WHERE t.maTK LIKE ? OR t.tenDN LIKE ? ORDER BY t.maTK';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $tim, $tim);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $ds[] = $this->themTenHienThi($row);
        }
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        return $ds;
    }

    public function layVaiTro()
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = "SELECT maVT,tenVT,trangThai FROM VaiTro
            WHERE maVT IN ('GD','NVDPK','NVQLK','QC','QUAN_DOC','ADMIN') ORDER BY maVT";
        $kq = mysqli_query($conn, $sql);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) $ds[] = $row;
        $p->dongketnoi($conn);
        return $ds;
    }

    public function layKho()
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT maKho,tenKho,trangThai FROM Kho ORDER BY maKho';
        $kq = mysqli_query($conn, $sql);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) $ds[] = $row;
        $p->dongketnoi($conn);
        return $ds;
    }

    public function layXuong()
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT maX,tenX,trangThai FROM Xuong ORDER BY maX';
        $kq = mysqli_query($conn, $sql);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) $ds[] = $row;
        $p->dongketnoi($conn);
        return $ds;
    }

    public function layPhanCongKho($maTK)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT k.maKho,k.tenKho,k.trangThai FROM PhanCongKho p
            JOIN Kho k ON p.maKho=k.maKho WHERE p.maTK=? ORDER BY k.maKho';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maTK);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) $ds[] = $row;
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        return $ds;
    }

    public function layPhanCongXuong($maTK)
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        $sql = 'SELECT x.maX,x.tenX,x.trangThai FROM PhanCongXuong p
            JOIN Xuong x ON p.maX=x.maX WHERE p.maTK=? ORDER BY x.maX';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maTK);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $ds = [];
        while ($row = mysqli_fetch_assoc($kq)) $ds[] = $row;
        mysqli_stmt_close($stmt);
        $p->dongketnoi($conn);
        return $ds;
    }
}
