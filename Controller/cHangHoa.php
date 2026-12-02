<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mHangHoa.php';
class clsCHangHoa
{
    public function xuLy($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVQLK', 'ADMIN'], true)) {
            throw new DomainException('Không có quyền quản lý hàng hóa.');
        }
        if (!in_array($action, [
            'view',
            'add',
            'save',
            'edit',
            'update',
            'delete'
        ], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        $laPost = in_array($action, ['save', 'update', 'delete'], true);
        if ($_SERVER['REQUEST_METHOD'] !== ($laPost ? 'POST' : 'GET')) {
            http_response_code(405);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($laPost && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        $boLoc = [
            'tuKhoa' => docChuoi($_GET, 'tu_khoa'),
            'loaiHang' => docChuoi($_GET, 'loai_hang'),
            'trangThai' => docChuoi($_GET, 'trang_thai')
        ];
        if (!in_array($boLoc['loaiHang'], [
            '',
            'SAN_PHAM',
            'NGUYEN_LIEU'
        ], true) || !in_array($boLoc['trangThai'], [
            '',
            'DANG_KINH_DOANH',
            'NGUNG_KINH_DOANH'
        ], true)) {
            throw new InvalidArgumentException('Bộ lọc không hợp lệ.');
        }
        $model = new clsMHangHoa();
        $maChon = docChuoi($_GET, 'id', docChuoi($_POST, 'maMH'));
        if ($maChon !== '') {
            $maChon = kiemTraMaChungTu($maChon);
        }
        $duLieu = [
            'loi' => [],
            'thongBao' => $_SESSION['hh_flash'] ?? '',
            'boLoc' => $boLoc,
            'post' => $_POST
        ];
        unset($_SESSION['hh_flash']);
        try {
            if ($action === 'save') {
                $maChon = $this->themHangHoa($taiKhoan, $_POST);
            } elseif ($action === 'update') {
                $maChon = $this->capNhatHangHoa($taiKhoan, $_POST);
            } elseif ($action === 'delete') {
                $this->xoaHangHoa($taiKhoan, docChuoi($_POST, 'maMH'));
            }
            if ($laPost) {
                $_SESSION['hh_flash'] = $action === 'delete' ? 'Đã xóa mặt hàng thành công.' : 'Đã lưu thông tin hàng hóa.';
                header('Location: index.php?page=quan_ly_hang_hoa', true, 303);
                exit;
            }
        } catch (DomainException | InvalidArgumentException $loi) {
            http_response_code($loi instanceof DomainException ? 409 : 422);
            $duLieu['loi'][] = $loi->getMessage();
        }
        if ($action === 'view' || $action === 'delete') {
            $duLieu = array_merge($duLieu, $model->layDuLieu($boLoc));
            return [
                'view' => 'View/hangHoa/quanLyHangHoa.php',
                'data' => $duLieu
            ];
        }
        if ($action === 'edit' && !$duLieu['loi']) {
            $duLieu = array_merge($duLieu, $model->layDuLieu([
                'tuKhoa' => '',
                'loaiHang' => '',
                'trangThai' => ''
            ], $maChon));
        }
        if (in_array($action, ['edit', 'update'], true)) {
            $duLieu['cheDo'] = 'edit';
        } else {
            $duLieu['cheDo'] = 'add';
        }
        return [
            'view' => 'View/hangHoa/formHangHoa.php',
            'data' => $duLieu
        ];
    }

    public function themHangHoa($taiKhoan, $duLieuForm)
    {
        $model = new clsMHangHoa();
        return $model->them($taiKhoan, $duLieuForm);
    }

    public function capNhatHangHoa($taiKhoan, $duLieuForm)
    {
        $model = new clsMHangHoa();
        return $model->capNhat($taiKhoan, $duLieuForm);
    }

    public function xoaHangHoa($taiKhoan, $maMH)
    {
        if (!in_array($taiKhoan['maVT'], ['NVQLK', 'ADMIN'], true)) {
            throw new DomainException('Không có quyền xóa hàng hóa.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfHopLe()) {
            throw new DomainException('Xóa hàng hóa phải dùng POST và CSRF hợp lệ.');
        }
        $model = new clsMHangHoa();
        return $model->xoa($taiKhoan, $maMH);
    }
}
