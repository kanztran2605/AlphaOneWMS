<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mXuatKho.php';
class clsCXuatKho
{
    public function xuLy($action, $taiKhoan, $page)
    {
        $this->kiemTraYeuCau($action, $taiKhoan, $page);
        $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        if ($page === 'yeu_cau_xuat_nguyen_lieu') {
            $loai = 'nguyen_lieu';
        } else {
            $loai = docChuoi($_GET, 'loai');
        }
        $data = [
            'loi' => [],
            'preview' => null,
            'previewPhanBo' => null
        ];
        try {
            switch ($action) {
                case 'cancel':
                    $this->huyPhanXuat($taiKhoan, $_POST);
                    break;
                case 'create':
                    $id = $this->lapYeuCauXuat($taiKhoan, $_POST);
                    break;
                case 'preview_allocate':
                    $data['previewPhanBo'] = $this->xemTruocDieuPhoi($taiKhoan, $_POST);
                    break;
                case 'allocate':
                    $id = $this->luuDieuPhoi($taiKhoan, $_POST);
                    break;
                case 'preview':
                    $data['preview'] = $this->xemTruocXuat($taiKhoan, $_POST);
                    break;
                case 'confirm':
                    $this->xacNhanXuat($taiKhoan, $_POST, $loai);
                    break;
            }
            if (in_array($action, ['create', 'allocate'], true)) {
                $_SESSION['tp_flash'] = 'Đã lưu yêu cầu xuất kho ' . $id;
                header('Location: index.php?page=' . $page . '&id=' . rawurlencode($id), true, 303);
                exit;
            }
        } catch (DomainException | InvalidArgumentException $loi) {
            http_response_code($loi instanceof DomainException ? 403 : 422);
            $data['loi'][] = $loi->getMessage();
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('xuat_kho: ' . get_class($loi));
            $data['loi'][] = 'Không thể lưu dữ liệu xuất kho. Giao dịch đã được hoàn tác.';
        }
        return $this->hienThi($taiKhoan, $page, $id, $loai, $data);
    }

    private function kiemTraYeuCau($action, $taiKhoan, $page)
    {
        if ($page === 'yeu_cau_xuat_nguyen_lieu') {
            $quyen = ['QUAN_DOC', 'ADMIN'];
        } else {
            if ($page === 'dieu_phoi_xuat') {
                $quyen = ['NVDPK', 'ADMIN'];
            } else {
                $quyen = ['NVQLK', 'ADMIN'];
            }
        }
        if (!in_array($taiKhoan['maVT'], $quyen, true)) {
            throw new DomainException('Không có quyền xuất kho tại trang này.');
        }
        if ($page === 'yeu_cau_xuat_nguyen_lieu') {
            $actions = ['view', 'create'];
        } else {
            if ($page === 'dieu_phoi_xuat') {
                $actions = [
                    'view',
                    'preview_allocate',
                    'allocate',
                    'cancel'
                ];
            } else {
                $actions = [
                    'view',
                    'preview',
                    'confirm'
                ];
            }
        }
        if (!in_array($action, $actions, true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($action === 'view' ? 'GET' : 'POST')) {
            http_response_code(405);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
    }

    public function huyPhanXuat($taiKhoan, $duLieuForm)
    {
        $model = new clsMXuatKho();
        $id = $model->huyPhanXuat($taiKhoan, docChuoi($duLieuForm, 'nhom'), docChuoi($duLieuForm, 'lyDo'));
        $_SESSION['tp_flash'] = 'Đã hủy phần chưa xuất và giải phóng đúng lượng chờ.';
        header('Location: index.php?page=dieu_phoi_xuat&id=' . rawurlencode($id), true, 303);
        exit;
    }

    public function lapYeuCauXuat($taiKhoan, $duLieuForm)
    {
        $model = new clsMXuatKho();
        $id = $model->lapYeuCau($taiKhoan, docChuoi($duLieuForm, 'maCTKHSX'));
        return $id;
    }

    public function xemTruocDieuPhoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMXuatKho();
        $data['previewPhanBo'] = $model->dieuPhoi($taiKhoan, $duLieuForm, false);
        $ticket = bin2hex(random_bytes(16));
        $_SESSION['xuat_dieu_phoi'][$ticket] = [
            'owner' => $taiKhoan['maTK'],
            'data' => $duLieuForm
        ];
        $data['previewPhanBo']['ticket'] = $ticket;
        return $data['previewPhanBo'];
    }

    public function luuDieuPhoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMXuatKho();
        $ticket = docChuoi($duLieuForm, 'ticket');
        if ($ticket === '' || ($_SESSION['xuat_dieu_phoi'][$ticket]['owner'] ?? '') !== $taiKhoan['maTK']) {
            throw new DomainException('Bản xem trước điều phối không hợp lệ.');
        }
        $id = $model->dieuPhoi($taiKhoan, $_SESSION['xuat_dieu_phoi'][$ticket]['data']);
        unset($_SESSION['xuat_dieu_phoi'][$ticket]);
        return $id;
    }

    public function xemTruocXuat($taiKhoan, $duLieuForm)
    {
        $model = new clsMXuatKho();
        $data['preview'] = $model->xuat($taiKhoan, $duLieuForm);
        // Lưu nguồn để mở đúng chi tiết sau xác nhận, không lấy từ hidden input.
        $_SESSION['xuat_kho'][$data['preview']['ticket']]['maPYCX'] = $data['preview']['phan'][0]['maPYCX'];
        return $data['preview'];
    }

    public function xacNhanXuat($taiKhoan, $duLieuForm, $loai)
    {
        $model = new clsMXuatKho();
        $ticket = docChuoi($duLieuForm, 'ticket');
        $nguon = $_SESSION['xuat_kho'][$ticket]['maPYCX'] ?? '';
        $maPX = $model->xuat($taiKhoan, $duLieuForm, true);
        $_SESSION['tp_flash'] = 'Đã xác nhận phiếu xuất ' . $maPX;
        if ($nguon !== '') {
            $url = 'index.php?page=lich_su_nhap_xuat&loai=xuat&id=' . rawurlencode($maPX) . '&nguon=' . rawurlencode($nguon);
        } else {
            $url = 'index.php?page=lap_phieu_xuat&loai=' . $loai;
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function hienThi($taiKhoan, $page, $id, $loai, $data)
    {
        $model = new clsMXuatKho();
        $nhom = docChuoi($_GET, 'nhom', docChuoi($_POST, 'nhom'));
        $data += [
            'message' => $_SESSION['tp_flash'] ?? '',
            'page' => $page,
            'nhom' => $nhom
        ];
        unset($_SESSION['tp_flash']);
        $data = array_merge($data, $model->layDuLieu($taiKhoan, $id, $nhom, docChuoi($_GET, 'maDH')));
        if ($loai === 'thanh_pham') {
            $maLoai = 'XUAT_THANH_PHAM';
        } else {
            $maLoai = 'XUAT_NGUYEN_LIEU';
        }
        $data['loai'] = $loai;
        foreach ($data['dsPhieu'] as $key => $p) {
            if ($p['loaiXuat'] !== $maLoai) {
                unset($data['dsPhieu'][$key]);
            }
        }
        foreach ($data['phan'] as $key => $b) {
            if ($b['loaiXuat'] !== $maLoai) {
                unset($data['phan'][$key]);
            }
        }
        return [
            'view' => 'View/kho/xuatKho.php',
            'data' => $data
        ];
    }
}
