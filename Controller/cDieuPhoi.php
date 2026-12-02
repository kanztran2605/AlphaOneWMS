<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mDieuPhoi.php';
class clsCDieuPhoi
{
    public function xuLy($action, $taiKhoan)
    {
        $this->kiemTraYeuCau($action, $taiKhoan);
        try {
            switch ($action) {
                case 'view':
                    return $this->hienThi($taiKhoan);
                case 'preview':
                    return $this->hienThi($taiKhoan, $this->xemTruocDieuPhoi($taiKhoan, $_POST));
                case 'allocate':
                    return $this->dieuPhoiNhap($taiKhoan, $_POST);
            }
        } catch (DomainException $loi) {
            http_response_code(403);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (InvalidArgumentException $loi) {
            http_response_code(422);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('dieu_phoi_nhap' . ' ' . get_class($loi));
            return $this->hienThi($taiKhoan, [], ['Không thể lưu dữ liệu. Giao dịch đã được hoàn tác; vui lòng thử lại.']);
        }
    }

    private function kiemTraYeuCau($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền chức năng này.');
        }
        if (!in_array($action, [
            'view',
            'preview',
            'allocate'
        ], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        if ($action === 'view') {
            $phuongThuc = 'GET';
        } else {
            $phuongThuc = 'POST';
        }
        if ($_SERVER['REQUEST_METHOD'] !== $phuongThuc) {
            http_response_code(405);
            header('Allow: ' . $phuongThuc);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        if ($action !== 'view') {
            $cauHinh = include __DIR__ . '/../config.php';
            if (($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true) {
                throw new DomainException('Chức năng ghi nghiệp vụ đang tạm khóa.');
            }
        }
    }

    public function xemTruocDieuPhoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMDieuPhoi();
        return $model->xemTruoc($taiKhoan, $duLieuForm);
    }

    public function dieuPhoiNhap($taiKhoan, $duLieuForm)
    {
        $model = new clsMDieuPhoi();
        $maPhieu = $model->dieuPhoi($taiKhoan, $duLieuForm);
        $_SESSION['tp_flash'] = 'Đã lưu thành công.';
        header('Location: index.php?page=dieu_phoi_nhap&id=' . rawurlencode($maPhieu), true, 303);
        exit;
    }

    private function hienThi($taiKhoan, $ketQuaThaoTac = [], $danhSachLoi = [])
    {
        $model = new clsMDieuPhoi();
        $duLieu = [
            'loi' => [],
            'post' => $_POST,
            'preview' => null,
            'previewNhap' => null,
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        $duLieu = array_merge($duLieu, $ketQuaThaoTac);
        $duLieu['loi'] = array_merge($duLieu['loi'], $danhSachLoi);
        $ma = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        try {
            if ($ma !== '') {
                $ma = kiemTraMaChungTu($ma);
            }
            $duLieu = array_merge($duLieu, $model->layDuLieu($taiKhoan, $ma));
        } catch (DomainException $loi) {
            throw $loi;
        } catch (Throwable $loi) {
            if (http_response_code() < 400) {
                http_response_code($loi instanceof InvalidArgumentException ? 422 : 503);
            }
            if ($loi instanceof InvalidArgumentException) {
                $duLieu['loi'][] = $loi->getMessage();
            } else {
                $duLieu['loi'][] = 'Chưa tải được dữ liệu. Vui lòng thử lại sau.';
            }
        }
        $duLieu['dongMacDinh'] = [];
        foreach ($duLieu['phieu']['chiTiet'] ?? [] as $dong) {
            $duLieu['dongMacDinh'][] = [
                'ct' => $dong['maCTYN'],
                'sl' => $dong['slDat'] ?? '0',
                'kho' => ''
            ];
        }
        return [
            'view' => 'View/dieuPhoi/dieuPhoiYCNhapKho.php',
            'data' => $duLieu
        ];
    }
}
