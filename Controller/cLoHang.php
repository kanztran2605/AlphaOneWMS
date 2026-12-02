<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mLoHang.php';
class clsCLoHang
{
    public function xuLy($action, $taiKhoan)
    {
        $this->kiemTraYeuCau($action, $taiKhoan);
        try {
            switch ($action) {
                case 'view':
                    return $this->layDanhSach();
                case 'add':
                    return $this->hienFormThem();
                case 'edit':
                    return $this->hienFormSua();
                case 'save':
                    return $this->themLoHang($taiKhoan);
                case 'save_raw':
                    return $this->themLoNguyenLieu($taiKhoan);
                case 'update':
                    return $this->capNhatLoHang($taiKhoan);
                case 'confirm_delete':
                    $ketQua = $this->layDanhSach();
                    $model = new clsMLoHang();
                    $ketQua['data']['loXoa'] = $model->layLoChoXoa(docChuoi($_GET, 'id'));
                    if ($ketQua['data']['loXoa']['lyDoChanXoa'] !== '') {
                        http_response_code(409);
                    }
                    return $ketQua;
                case 'delete':
                    return $this->xoaLoHang($taiKhoan);
            }
        } catch (DomainException $loi) {
            http_response_code(in_array($action, ['confirm_delete', 'delete'], true) ? 409 : 403);
            return $this->hienThiLoi($action, $loi->getMessage());
        } catch (InvalidArgumentException $loi) {
            http_response_code(422);
            return $this->hienThiLoi($action, $loi->getMessage());
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('quan_ly_lo_hang/' . $action . ' ' . get_class($loi));
            $thongBao = $action === 'delete' ? 'Không thể xóa lô hàng. Vui lòng thử lại.'
                : (in_array($action, ['view', 'confirm_delete'], true) ? 'Không thể tải danh sách lô hàng. Vui lòng thử lại.'
                : 'Không thể lưu dữ liệu. Giao dịch đã được hoàn tác; vui lòng thử lại.');
            return $this->hienThiLoi($action, $thongBao);
        }
    }

    private function kiemTraYeuCau($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền chức năng này.');
        }
        if (!in_array($action, [
            'view',
            'add',
            'edit',
            'save',
            'save_raw',
            'update',
            'confirm_delete',
            'delete'
        ], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        if (in_array($action, [
            'save',
            'save_raw',
            'update',
            'delete'
        ], true)) {
            $phuongThuc = 'POST';
        } else {
            $phuongThuc = 'GET';
        }
        if ($_SERVER['REQUEST_METHOD'] !== $phuongThuc) {
            http_response_code(405);
            header('Allow: ' . $phuongThuc);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($phuongThuc === 'POST') {
            if (!csrfHopLe()) {
                throw new DomainException('Phiên biểu mẫu không hợp lệ.');
            }
            $cauHinh = include __DIR__ . '/../config.php';
            if (($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true) {
                throw new DomainException('Chức năng ghi nghiệp vụ đang tạm khóa.');
            }
        }
    }

    public function layDanhSach()
    {
        $model = new clsMLoHang();
        $boLoc = [
            'tuKhoa' => docChuoi($_GET, 'tu_khoa'),
            'trangThai' => docChuoi($_GET, 'trang_thai'),
            'maLo' => docChuoi($_GET, 'ma_lo'),
            'maMH' => docChuoi($_GET, 'ma_hang'),
            'maKho' => docChuoi($_GET, 'ma_kho'),
            'tuNgay' => docChuoi($_GET, 'tu_ngay'),
            'denNgay' => docChuoi($_GET, 'den_ngay')
        ];
        $duLieu = [
            'dsLo' => $model->layDanhSach($boLoc),
            'boLoc' => $boLoc,
            'loi' => [],
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        return [
            'view' => 'View/loHang/quanLyLoHang.php',
            'data' => $duLieu
        ];
    }

    public function hienFormThem()
    {
        $model = new clsMLoHang();
        $duLieu = $model->layDuLieuForm();
        $duLieu += [
            'cheDo' => 'add',
            'post' => $_POST,
            'loi' => []
        ];
        return [
            'view' => 'View/loHang/frmThemLoHang.php',
            'data' => $duLieu
        ];
    }

    public function hienFormSua()
    {
        $maLo = kiemTraMaChungTu(docChuoi($_GET, 'id', docChuoi($_POST, 'maLo')));
        $model = new clsMLoHang();
        $duLieu = [
            'chiTietLo' => $model->layChiTiet($maLo),
            'cheDo' => 'edit',
            'post' => $_POST,
            'loi' => []
        ];
        return [
            'view' => 'View/loHang/frmSuaLoHang.php',
            'data' => $duLieu
        ];
    }

    public function themLoHang($taiKhoan)
    {
        $model = new clsMLoHang();
        $model->themLoHang($taiKhoan, $_POST);
        $this->veDanhSach('Đã tạo lô thành phẩm ở trạng thái Đang lưu kho; tồn kho chưa thay đổi.');
    }

    public function themLoNguyenLieu($taiKhoan)
    {
        $model = new clsMLoHang();
        $model->themLoNguyenLieu($taiKhoan, $_POST);
        $this->veDanhSach('Đã khai báo lô nguyên liệu; tồn kho chưa thay đổi.');
    }

    public function capNhatLoHang($taiKhoan)
    {
        $model = new clsMLoHang();
        $model->capNhatLoHang($taiKhoan, $_POST);
        $this->veDanhSach('Đã cập nhật thông tin lô hàng.');
    }

    public function xoaLoHang($taiKhoan)
    {
        $this->kiemTraYeuCau('delete', $taiKhoan);
        $model = new clsMLoHang();
        $model->xoaLoHang($taiKhoan, docChuoi($_POST, 'maLo'));
        $this->veDanhSach('Đã xóa lô hàng thành công.', true);
    }

    private function veDanhSach($thongBao, $giuBoLoc = false)
    {
        $_SESSION['tp_flash'] = $thongBao;
        $thamSo = ['page' => 'quan_ly_lo_hang'];
        if ($giuBoLoc) {
            // Chỉ mang ngữ cảnh tìm kiếm về danh sách; không dùng cho quyền/DELETE.
            foreach (['tu_khoa', 'trang_thai', 'ma_lo', 'ma_hang', 'ma_kho', 'tu_ngay', 'den_ngay'] as $ten) {
                if (isset($_GET[$ten]) && is_string($_GET[$ten])) {
                    $thamSo[$ten] = trim($_GET[$ten]);
                }
            }
        }
        header('Location: index.php?' . http_build_query($thamSo), true, 303);
        exit;
    }

    private function hienThiLoi($action, $thongBao)
    {
        try {
            if (in_array($action, ['edit', 'update'], true)) {
                $ketQua = $this->hienFormSua();
            } else {
                if (in_array($action, ['view', 'confirm_delete', 'delete'], true)) {
                    $ketQua = $this->layDanhSach();
                } else {
                    $ketQua = $this->hienFormThem();
                }
            }
        } catch (DomainException $loi) {
            throw $loi;
        } catch (Throwable $loi) {
            $boLoc = [];
            foreach (['tuKhoa' => 'tu_khoa', 'trangThai' => 'trang_thai', 'maLo' => 'ma_lo', 'maMH' => 'ma_hang',
                'maKho' => 'ma_kho', 'tuNgay' => 'tu_ngay', 'denNgay' => 'den_ngay'] as $cot => $thamSo) {
                $boLoc[$cot] = is_string($_GET[$thamSo] ?? null) ? trim($_GET[$thamSo]) : '';
            }
            $ketQua = [
                'view' => 'View/loHang/quanLyLoHang.php',
                'data' => [
                    'dsLo' => [],
                    'loi' => [],
                    'boLoc' => $boLoc
                ]
            ];
        }
        $ketQua['data']['loi'][] = $thongBao;
        return $ketQua;
    }
}
