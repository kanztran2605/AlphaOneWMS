<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/cPhanQuyen.php';
class clsCTaiKhoan
{
    public $model;

    public function __construct()
    {
        $this->model = new clsMTaiKhoan();
    }

    public function dangHoatDong($tk)
    {
        return $tk && $tk['trangThai'] === 'HOAT_DONG' && $tk['trangThaiVT'] === 'HOAT_DONG'
         && in_array($tk['maVT'], ['GD', 'NVDPK', 'NVQLK', 'QC', 'QUAN_DOC', 'ADMIN'], true);
    }

    public function dangNhap($tenDN, $matKhau)
    {
        if ($tenDN === '' || strlen($tenDN) > 320 || $matKhau === '' || strlen($matKhau) > 4096) {
            return false;
        }
        $tk = $this->model->layTheoTenDN($tenDN);
        if (!$this->dangHoatDong($tk) || !password_verify($matKhau, $tk['matKhau'])) {
            return false;
        }
        // Chỉ lưu định danh; trạng thái và vai trò được đọc lại từ DB mỗi request.
        session_regenerate_id(true);
        $_SESSION = ['maTK' => $tk['maTK'], 'maVT' => $tk['maVT']];
        csrfToken();
        return true;
    }

    public function taiKhoanHienTai()
    {
        if (empty($_SESSION['maTK']) || !is_string($_SESSION['maTK'])) {
            return null;
        }
        $tk = $this->model->layTheoMa($_SESSION['maTK']);
        if (!$this->dangHoatDong($tk)) {
            $this->xoaPhien();
            return null;
        }
        if (($_SESSION['maVT'] ?? '') !== $tk['maVT']) {
            session_regenerate_id(true);
        }
        $_SESSION['maVT'] = $tk['maVT'];
        return $tk;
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
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $cookie['path'],
        'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }

    public function quanLy($action, $nguoiDung)
    {
        // Bảo vệ tại Controller, không chỉ dựa vào menu/index.
        if (!$this->dangHoatDong($nguoiDung) || $nguoiDung['maVT'] !== 'ADMIN') {
            throw new DomainException('Chỉ Admin được quản lý tài khoản.');
        }
        $views = ['view' => 'quanLyTaiKhoan.php', 'add' => 'frmThemTaiKhoan.php',
        'edit' => 'frmSuaTaiKhoan.php', 'phan_cong_kho' => 'frmPhanCongKho.php',
        'phan_cong_xuong' => 'frmPhanCongXuong.php',
        'khoa' => 'quanLyTaiKhoan.php', 'mo_khoa' => 'quanLyTaiKhoan.php'];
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
        $duLieu = ['view' => 'View/admin/' . $views[$action], 'loi' => [], 'thongBao' => '',
        'dsTaiKhoan' => [], 'dsVaiTro' => $this->model->layVaiTro(),
        'dsKho' => [], 'dsXuong' => [], 'daChon' => [],
        'form' => ['maTK' => '', 'tenDN' => '', 'email' => '', 'sdt' => '',
        'maVT' => '', 'trangThai' => 'HOAT_DONG']];
        if (!in_array($action, ['view', 'add'], true)) {
            // Mã đích luôn được đọc lại từ DB, không tin dữ liệu form.
            $id = docChuoi($_GET, 'id');
            $tk = $this->model->layTheoMa($id);
            if (!$tk) {
                http_response_code(404);
                throw new LogicException('Không tìm thấy tài khoản.');
            }
            $duLieu['form'] = $tk;
        }
        if ($action === 'phan_cong_kho' || $action === 'phan_cong_xuong') {
            $laKho = $action === 'phan_cong_kho';
            $vaiTroCan = $laKho ? 'NVQLK' : 'QUAN_DOC';
            if ($duLieu['form']['maVT'] !== $vaiTroCan || $duLieu['form']['trangThai'] !== 'HOAT_DONG'
             || $duLieu['form']['trangThaiVT'] !== 'HOAT_DONG') {
                throw new DomainException('Chỉ phân công cho tài khoản/vai trò đang hoạt động và đúng NVQLK/Quản đốc.');
            }
            $cot = $laKho ? 'maKho' : 'maX';
            $ds = $laKho ? $this->model->layKho() : $this->model->layXuong();
            $duLieu[$laKho ? 'dsKho' : 'dsXuong'] = $ds;
            $phanCong = $laKho ? $this->model->layPhanCongKho($id) : $this->model->layPhanCongXuong($id);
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
        }
        if ($post && in_array($action, ['add', 'edit'], true)) {
            foreach (['tenDN', 'email', 'sdt', 'maVT'] as $cot) {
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
            if (($action === 'add' || $matKhau !== '') && (strlen($matKhau) < 8 || strlen($matKhau) > 72)) {
                $duLieu['loi'][] = 'Mật khẩu cần từ 8 đến 72 byte.';
            }
            if (($form['email'] !== '' && (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 150))
             || mb_strlen($form['sdt']) > 20) {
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
        }
        if (in_array($action, ['view', 'khoa', 'mo_khoa'], true)) {
            $duLieu['tuKhoa'] = docChuoi($_GET, 'tu_khoa');
            $duLieu['dsTaiKhoan'] = $this->model->layDanhSach($duLieu['tuKhoa']);
        }
        if ($post) {
            // Hàng rào M1: không ghi bảng dù form hợp lệ.
            http_response_code($duLieu['loi'] ? 422 : 409);
            $duLieu['thongBao'] = $duLieu['loi'] ? 'Biểu mẫu có lỗi; chưa ghi dữ liệu.'
            : 'Thông tin hợp lệ. Chức năng lưu tài khoản và phân công hiện chưa được kích hoạt.';
        }
        return $duLieu;
    }
}
