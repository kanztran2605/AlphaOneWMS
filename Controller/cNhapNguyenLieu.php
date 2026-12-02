<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mNhapNguyenLieu.php';
class clsCNhapNguyenLieu
{
    public function xuLy($action, $taiKhoan, $nhapKho = false)
    {
        $this->kiemTraYeuCau($action, $taiKhoan, $nhapKho);
        $data = [
            'loi' => [],
            'post' => $_POST,
            'preview' => null,
            'previewNhap' => null,
            'nhapKho' => $nhapKho,
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        try {
            switch ($action) {
                case 'preview':
                    if ($nhapKho) {
                        $data['previewNhap'] = $this->xemTruocNhap($taiKhoan, $_POST);
                    } else {
                        $data['preview'] = $this->xemTruocDieuPhoi($taiKhoan, $_POST);
                    }
                    break;
                case 'allocate':
                    $this->luuDieuPhoi($taiKhoan, $_POST);
                    break;
                case 'cancel':
                    $this->huyLuongCho($taiKhoan, $_POST);
                    break;
                case 'confirm':
                    $this->xacNhanNhap($taiKhoan, $_POST);
                    break;
            }
        } catch (DomainException $loi) {
            http_response_code(403);
            $data['loi'][] = $loi->getMessage();
        } catch (InvalidArgumentException $loi) {
            http_response_code(422);
            $data['loi'][] = $loi->getMessage();
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('nhap_nguyen_lieu/' . $action . ' ' . get_class($loi));
            if ($nhapKho) {
                $data['loi'][] = 'Không thể xác nhận nhập nguyên liệu. Giao dịch đã được hoàn tác.';
            } else {
                $data['loi'][] = 'Không thể điều phối phiếu yêu cầu nhập nguyên liệu. Vui lòng thử lại.';
            }
        }
        return $this->hienThi($action, $taiKhoan, $nhapKho, $data);
    }

    private function kiemTraYeuCau($action, $taiKhoan, $nhapKho)
    {
        if ($nhapKho) {
            $vaiTro = ['NVQLK', 'ADMIN'];
        } else {
            $vaiTro = ['NVDPK', 'ADMIN'];
        }
        if (!in_array($taiKhoan['maVT'], $vaiTro, true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền thao tác nguyên liệu tại trang này.');
        }
        if ($nhapKho) {
            $hopLe = [
                'view',
                'preview',
                'confirm'
            ];
        } else {
            $hopLe = [
                'view',
                'preview',
                'allocate',
                'cancel'
            ];
        }
        if (!in_array($action, $hopLe, true)) {
            throw new InvalidArgumentException('Thao tác nguyên liệu không hợp lệ.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($action === 'view' ? 'GET' : 'POST')) {
            http_response_code(405);
            header('Allow: ' . ($action === 'view' ? 'GET' : 'POST'));
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
    }

    public function xemTruocNhap($taiKhoan, $duLieuForm)
    {
        $model = new clsMNhapNguyenLieu();
        return $model->xemTruocNhap($taiKhoan, $duLieuForm);
    }

    public function xemTruocDieuPhoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMNhapNguyenLieu();
        return $model->dieuPhoi($taiKhoan, $duLieuForm, false);
    }

    public function luuDieuPhoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMNhapNguyenLieu();
        $id = $model->dieuPhoi($taiKhoan, $duLieuForm, true);
        $_SESSION['tp_flash'] = 'Điều phối đợt nguyên liệu thành công. Chỉ lượng đạt được giao cho NVQLK; tồn kho chưa thay đổi.';
        header('Location: index.php?page=dieu_phoi_nhap&loai=nguyen_lieu&id=' . rawurlencode($id), true, 303);
        exit;
    }

    public function huyLuongCho($taiKhoan, $duLieuForm)
    {
        $model = new clsMNhapNguyenLieu();
        $id = $model->huyPhanCho($taiKhoan, $duLieuForm);
        $_SESSION['tp_flash'] = 'Đã hủy đúng lượng còn chờ, không thay đổi tồn kho.';
        header('Location: index.php?page=dieu_phoi_nhap&loai=nguyen_lieu&id=' . rawurlencode($id), true, 303);
        exit;
    }

    public function xacNhanNhap($taiKhoan, $duLieuForm)
    {
        $model = new clsMNhapNguyenLieu();
        $phieuNhap = $model->xacNhanNhap($taiKhoan, $duLieuForm);
        $_SESSION['tp_flash'] = 'Đã xác nhận nhập nguyên liệu và đối chiếu điều kiện sản xuất.';
        header('Location: index.php?page=lich_su_nhap_xuat&loai=nhap&che_do=chung_tu&id=' . rawurlencode($phieuNhap['maPN']) . '&nguon=' . rawurlencode($phieuNhap['maPYCN']),
        true, 303);
        exit;
    }

    private function hienThi($action, $taiKhoan, $nhapKho, $data)
    {
        $model = new clsMNhapNguyenLieu();
        $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        $dbs = docChuoi($_GET, 'dbs', docChuoi($_POST, 'maDBS'));
        $nhom = docChuoi($_GET, 'nhom', docChuoi($_POST, 'nhom'));
        foreach ([
            $id,
            $dbs,
            $nhom
        ] as $ma) if ($ma !== '') {
            kiemTraMaChungTu($ma);
        }
        try {
            $data = array_merge($data, $model->layDuLieu($taiKhoan, $dbs, $id, $nhom));
        } catch (DomainException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $data['loi'][] = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('nguyen_lieu/doc ' . get_class($e) . ' code=' . $e->getCode());
            $data['loi'][] = 'Không thể tải dữ liệu nguyên liệu. Vui lòng thử lại sau.';
        }
        if (is_string($_POST['nonce'] ?? null)) {
            $data['nonce'] = $_POST['nonce'];
        } else {
            $data['nonce'] = bin2hex(random_bytes(16));
        }
        if ($action === 'view') {
            $_SESSION['raw_form'][$data['nonce']] = $taiKhoan['maTK'];
            if (count($_SESSION['raw_form']) > 20) {
                array_shift($_SESSION['raw_form']);
            }
        }
        $data['nonceHuy'] = bin2hex(random_bytes(16));
        $data['maDBS'] = $dbs;
        $data['maNhom'] = $nhom;
        return [
            'view' => 'View/dieuPhoi/nhapNguyenLieu.php',
            'data' => $data
        ];
    }
}
