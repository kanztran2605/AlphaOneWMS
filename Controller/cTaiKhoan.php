<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mTaiKhoan.php';
include_once __DIR__ . '/cPhanQuyen.php';
class clsCTaiKhoan
{
    public function dangHoatDong($taiKhoan)
    {
        return $taiKhoan && $taiKhoan['trangThai'] === 'HOAT_DONG' && $taiKhoan['trangThaiVT'] === 'HOAT_DONG' && in_array($taiKhoan['maVT'],
        [
            'GD',
            'NVDPK',
            'NVQLK',
            'QC',
            'QUAN_DOC',
            'ADMIN'
        ], true);
    }

    public function dangNhap($tenDN, $matKhau)
    {
        $p = new clsMTaiKhoan();
        if ($tenDN === '' || strlen($tenDN) > 320 || $matKhau === '' || strlen($matKhau) > 4096) {
            return false;
        }
        $taiKhoan = $p->layTheoTenDN($tenDN);
        if (!$this->dangHoatDong($taiKhoan) || !password_verify($matKhau, $taiKhoan['matKhau'])) {
            return false;
        }
        // Chỉ lưu định danh; trạng thái và vai trò được đọc lại từ DB mỗi request.
        session_regenerate_id(true);
        $_SESSION = [
            'maTK' => $taiKhoan['maTK'],
            'maVT' => $taiKhoan['maVT']
        ];
        csrfToken();
        return true;
    }

    public function taiKhoanHienTai()
    {
        $p = new clsMTaiKhoan();
        if (empty($_SESSION['maTK']) || !is_string($_SESSION['maTK'])) {
            return null;
        }
        $taiKhoan = $p->layTheoMa($_SESSION['maTK']);
        if (!$this->dangHoatDong($taiKhoan)) {
            $this->xoaPhien();
            return null;
        }
        if (($_SESSION['maVT'] ?? '') !== $taiKhoan['maVT']) {
            session_regenerate_id(true);
        }
        $_SESSION['maVT'] = $taiKhoan['maVT'];
        return $taiKhoan;
    }

    public function xoaPhien()
    {
        $_SESSION = [];
        session_regenerate_id(true);
        csrfToken();
    }

    public function dangXuat()
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_destroy();
    }

    public function quanLy($action, $nguoiDung)
    {
        $p = new clsMTaiKhoan();
        // Bảo vệ tại Controller, không chỉ dựa vào menu/index.
        if (!$this->dangHoatDong($nguoiDung) || $nguoiDung['maVT'] !== 'ADMIN') {
            throw new DomainException('Chỉ Admin được quản lý tài khoản.');
        }
        $views = [
            'view' => 'quanLyTaiKhoan.php',
            'add' => 'frmThemTaiKhoan.php',
            'edit' => 'frmSuaTaiKhoan.php',
            'phan_cong_kho' => 'frmPhanCongKho.php',
            'phan_cong_xuong' => 'frmPhanCongXuong.php',
            'khoa' => 'quanLyTaiKhoan.php',
            'mo_khoa' => 'quanLyTaiKhoan.php'
        ];
        if (!isset($views[$action])) {
            throw new InvalidArgumentException('Thao tác tài khoản không hợp lệ.');
        }
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (in_array($action, ['khoa', 'mo_khoa'], true) && !$post) {
            http_response_code(405);
            header('Allow: POST');
            throw new LogicException('Khóa/mở khóa chỉ nhận POST.');
        }
        if ($post && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.');
        }
        if ($post && $action === 'view') {
            throw new InvalidArgumentException('Danh sách chỉ nhận GET.');
        }
        $duLieu = [
            'view' => 'View/admin/' . $views[$action],
            'loi' => [],
            'thongBao' => '',
            'dsTaiKhoan' => [],
            'dsVaiTro' => $p->layVaiTro(),
            'dsKho' => [],
            'dsXuong' => [],
            'daChon' => [],
            'form' => [
                'maTK' => '',
                'tenDN' => '',
                'email' => '',
                'sdt' => '',
                'maVT' => '',
                'trangThai' => 'HOAT_DONG'
            ]
        ];
        $duLieu['thongBao'] = $_SESSION['thongBaoTaiKhoan'] ?? '';
        unset($_SESSION['thongBaoTaiKhoan']);
        if (!in_array($action, ['view', 'add'], true)) {
            // Mã đích luôn được đọc lại từ DB, không tin dữ liệu form.
            $id = docChuoi($_GET, 'id');
            $taiKhoan = $p->layTheoMa($id);
            if (!$taiKhoan) {
                http_response_code(404);
                throw new LogicException('Không tìm thấy tài khoản.');
            }
            $duLieu['form'] = $taiKhoan;
        }
        if ($action === 'phan_cong_kho' || $action === 'phan_cong_xuong') {
            $duLieu = $this->chuanBiPhanCong($action, $post, $duLieu, $id);
        }
        if ($post && in_array($action, ['add', 'edit'], true)) {
            $duLieu = $this->kiemTraFormTaiKhoan($action, $duLieu);
        }
        if (in_array($action, [
            'view',
            'khoa',
            'mo_khoa'
        ], true)) {
            $duLieu['tuKhoa'] = docChuoi($_GET, 'tu_khoa');
            $duLieu['dsTaiKhoan'] = $p->layDanhSach($duLieu['tuKhoa']);
        }
        if ($post && !$duLieu['loi']) {
            try {
                if ($action === 'phan_cong_kho' || $action === 'phan_cong_xuong') {
                    $p->luuPhanCong($action, $id, $duLieu['daChon'], $nguoiDung['maTK']);
                } else {
                    $p->luuTaiKhoan($action, $duLieu['form'], $_POST['matKhau'] ?? '', $nguoiDung['maTK']);
                }
                $_SESSION['thongBaoTaiKhoan'] = 'Đã lưu thay đổi tài khoản/phân công thành công.';
                header('Location: index.php?page=quan_ly_tai_khoan', true, 303);
                exit;
            } catch (DomainException $e) {
                $duLieu['loi'][] = $e->getMessage();
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) {
                    throw $e;
                }
                $duLieu['loi'][] = 'Mã tài khoản, tên đăng nhập hoặc email đã được sử dụng.';
            }
        }
        if ($post && $duLieu['loi']) {
            http_response_code(422);
        }
        return $duLieu;
    }

    private function chuanBiPhanCong($action, $post, $duLieu, $id)
    {
        $p = new clsMTaiKhoan();
        $laKho = $action === 'phan_cong_kho';
        if ($laKho) {
            $vaiTroCan = 'NVQLK';
        } else {
            $vaiTroCan = 'QUAN_DOC';
        }
        if ($duLieu['form']['maVT'] !== $vaiTroCan || $duLieu['form']['trangThai'] !== 'HOAT_DONG' || $duLieu['form']['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ phân công cho tài khoản/vai trò đang hoạt động và đúng NVQLK/Quản đốc.');
        }
        if ($laKho) {
            $cot = 'maKho';
        } else {
            $cot = 'maX';
        }
        if ($laKho) {
            $ds = $p->layKho();
        } else {
            $ds = $p->layXuong();
        }
        $duLieu[$laKho ? 'dsKho' : 'dsXuong'] = $ds;
        if ($laKho) {
            $phanCong = $p->layPhanCongKho($id);
        } else {
            $phanCong = $p->layPhanCongXuong($id);
        }
        $duLieu['daChon'] = array_column($phanCong, $cot);
        if ($post) {
            $chon = $_POST['phan_cong'] ?? [];
            if (!is_array($chon)) {
                throw new InvalidArgumentException('Danh sách phân công không hợp lệ.');
            }
            $maHopLe = [];
            foreach ($ds as $dong) {
                if ($dong['trangThai'] === 'HOAT_DONG') {
                    $maHopLe[] = $dong[$cot];
                }
            }
            foreach ($chon as $ma) {
                if (!is_string($ma) || !in_array($ma, $maHopLe, true)) {
                    $duLieu['loi'][] = 'Kho/xưởng không tồn tại hoặc đã ngừng hoạt động.';
                    break;
                }
            }
            if (!$duLieu['loi']) {
                $duLieu['daChon'] = array_values(array_unique($chon));
            }
        }
        return $duLieu;
    }

    private function kiemTraFormTaiKhoan($action, $duLieu)
    {
        foreach ([
            'tenDN',
            'email',
            'sdt',
            'maVT'
        ] as $cot) {
            $duLieu['form'][$cot] = docChuoi($_POST, $cot);
        }
        if ($action === 'add') {
            $duLieu['form']['maTK'] = docChuoi($_POST, 'maTK');
        }
        $form = $duLieu['form'];
        $matKhau = $_POST['matKhau'] ?? '';
        if (!is_string($matKhau)) {
            throw new InvalidArgumentException('Mật khẩu không hợp lệ.');
        }
        if ($form['maTK'] === '' || mb_strlen($form['maTK']) > 20 || $form['tenDN'] === '' || mb_strlen($form['tenDN']) > 80) {
            $duLieu['loi'][] = 'Mã tài khoản bắt buộc, tối đa 20 ký tự; tên đăng nhập bắt buộc, tối đa 80 ký tự.';
        }
        if (($action === 'add' || $matKhau !== '') && (strlen($matKhau) < 8 || strlen($matKhau) > 72 || strpos($matKhau, "\0") !== false)) {
            $duLieu['loi'][] = 'Mật khẩu cần từ 8 đến 72 byte.';
        }
        if (($form['email'] !== '' && (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 150)) || mb_strlen($form['sdt']) > 20) {
            $duLieu['loi'][] = 'Email hoặc số điện thoại không hợp lệ.';
        }
        $vaiTroHoatDong = [];
        foreach ($duLieu['dsVaiTro'] as $dong) {
            if ($dong['trangThai'] === 'HOAT_DONG') {
                $vaiTroHoatDong[] = $dong['maVT'];
            }
        }
        if (!in_array($form['maVT'], $vaiTroHoatDong, true)) {
            $duLieu['loi'][] = 'Phải chọn một trong 6 vai trò đang hoạt động có thật trong DB.';
        }
        return $duLieu;
    }
}
