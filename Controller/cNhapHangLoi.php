<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mNhapHangLoi.php';
class clsCNhapHangLoi
{
    public function xuLy($action, $taiKhoan, $nhap = false)
    {
        if (!in_array($taiKhoan['maVT'], $nhap ? ['NVQLK', 'ADMIN'] : ['NVDPK', 'ADMIN'], true)) {
            throw new DomainException('Không có quyền nhập hàng lỗi.');
        }
        if (!in_array($action, $nhap ? [
            'view',
            'preview',
            'confirm'
        ] : ['view', 'allocate'], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($action === 'view' ? 'GET' : 'POST')) {
            http_response_code(405);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        $model = new clsMNhapHangLoi();
        $data = [
            'loi' => [],
            'preview' => null,
            'nhapKho' => $nhap,
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        try {
            if ($action === 'allocate') {
                $this->dieuPhoiHangLoi($taiKhoan, $_POST, $id);
            }
            if ($action === 'preview') {
                $data['preview'] = $this->xemTruocNhap($taiKhoan, $_POST, $id);
            }
            if ($action === 'confirm') {
                $this->xacNhanNhap($taiKhoan, $_POST, $id);
            }
        } catch (DomainException | InvalidArgumentException $e) {
            http_response_code($e instanceof DomainException ? 403 : 422);
            $data['loi'][] = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('nhap_hang_loi ' . $e->getMessage());
            $data['loi'][] = 'Không thể lưu phiếu hàng lỗi. Giao dịch đã được hoàn tác.';
        }
        $data = array_merge($data, $model->layDuLieu($taiKhoan, $id, $nhap));
        return [
            'view' => 'View/hangLoi/nhapHangLoi.php',
            'data' => $data
        ];
    }

    public function dieuPhoiHangLoi($taiKhoan, $duLieuForm, $id)
    {
        $model = new clsMNhapHangLoi();
        $ma = $model->dieuPhoi($taiKhoan, $id, docChuoi($duLieuForm, 'ghiChu'));
        $_SESSION['tp_flash'] = 'Đã điều phối hàng lỗi vào KXL01. Tồn chưa thay đổi.';
        header('Location: index.php?page=dieu_phoi_nhap&loai=hang_loi', true, 303);
        exit;
    }

    public function xemTruocNhap($taiKhoan, $duLieuForm, $id)
    {
        $model = new clsMNhapHangLoi();
        $data['preview'] = $model->nhap($taiKhoan, $duLieuForm);
        return $data['preview'];
    }

    public function xacNhanNhap($taiKhoan, $duLieuForm, $id)
    {
        $model = new clsMNhapHangLoi();
        $ticket = docChuoi($duLieuForm, 'ticket');
        $nguon = $_SESSION['nhap_loi'][$ticket]['id'] ?? '';
        $pn = $model->nhap($taiKhoan, $duLieuForm, true);
        $_SESSION['tp_flash'] = 'Đã xác nhận nhập hàng lỗi ' . $pn;
        if ($nguon !== '') {
            $url = 'index.php?page=lich_su_nhap_xuat&loai=nhap&id=' . rawurlencode($pn) . '&nguon=' . rawurlencode($nguon);
        } else {
            $url = 'index.php?page=lap_phieu_nhap&loai=hang_loi';
        }
        header('Location: ' . $url, true, 303);
        exit;
    }
}
