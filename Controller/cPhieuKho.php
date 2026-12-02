<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mPhieuKho.php';
include_once __DIR__ . '/../Model/mTraCuu.php';
class clsCPhieuKho
{
    // Controller nhận yêu cầu, kiểm tra biểu mẫu rồi gọi đúng Model của chức năng.
    public function xuLy($action, $taiKhoan)
    {
        $this->kiemTraYeuCau($action, $taiKhoan);
        try {
            switch ($action) {
                case 'view':
                    return $this->hienThi($taiKhoan);
                case 'preview':
                    return $this->hienThi($taiKhoan, $this->xemTruocNhapKho($taiKhoan, $_POST));
                case 'confirm':
                    return $this->xacNhanNhapKho($taiKhoan, $_POST);
            }
        } catch (DomainException $loi) {
            http_response_code(403);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (InvalidArgumentException $loi) {
            http_response_code(422);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('lap_phieu_nhap' . ' ' . get_class($loi));
            return $this->hienThi($taiKhoan, [], ['Không thể lưu dữ liệu. Giao dịch đã được hoàn tác; vui lòng thử lại.']);
        }
    }

    private function kiemTraYeuCau($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVQLK', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền chức năng này.');
        }
        if (!in_array($action, [
            'view',
            'preview',
            'confirm'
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

    public function xemTruocNhapKho($taiKhoan, $duLieuForm)
    {
        $model = new clsMPhieuKho();
        return $model->xemTruoc($taiKhoan, $duLieuForm);
    }

    public function xacNhanNhapKho($taiKhoan, $duLieuForm)
    {
        $model = new clsMPhieuKho();
        $maPhieu = $model->xacNhan($taiKhoan, $duLieuForm);
        $_SESSION['tp_flash'] = 'Đã xác nhận phiếu nhập.';
        header('Location: index.php?page=lap_phieu_nhap&id=' . rawurlencode($maPhieu), true, 303);
        exit;
    }

    private function hienThi($taiKhoan, $ketQuaThaoTac = [], $danhSachLoi = [])
    {
        $model = new clsMPhieuKho();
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
        try {
            $traCuu = new clsMTraCuu();
            $danhSachPhieu = $traCuu->layDanhSach($taiKhoan, [
                'loai' => 'nhap',
                'che_do' => 'chung_tu',
                'trangThai' => '',
                'maKho' => '',
                'maMH' => '',
                'maLo' => '',
                'tu_ngay' => '',
                'den_ngay' => '',
                'trang' => 1
            ]);
            $duLieu['chungTuDaLap'] = $danhSachPhieu['dsPhieu'];
        } catch (DomainException $loi) {
            throw $loi;
        } catch (Throwable $loi) {
            http_response_code(503);
            $duLieu['chungTuDaLap'] = [];
            $duLieu['loi'][] = 'Không thể tải danh sách phiếu nhập. Vui lòng thử lại sau.';
            error_log('lap_phieu_nhap/danh_sach ' . get_class($loi));
        }
        foreach ($duLieu['nhom'] ?? [] as $dong) {
            $duLieu['dongMacDinh'][] = [
                'pb' => $dong['maPBN'],
                'vt' => '',
                'sl' => ''
            ];
        }
        return [
            'view' => 'View/kho/lapPhieuNhapKho.php',
            'data' => $duLieu
        ];
    }
}
