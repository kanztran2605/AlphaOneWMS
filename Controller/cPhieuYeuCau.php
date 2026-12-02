<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mPhieuYeuCau.php';
class clsCPhieuYeuCau
{
    // Controller nhận yêu cầu, kiểm tra biểu mẫu rồi gọi đúng Model của chức năng.
    public function xuLy($action, $taiKhoan)
    {
        $this->kiemTraYeuCau($action, $taiKhoan);
        try {
            switch ($action) {
                case 'view':
                    return $this->hienThi($taiKhoan);
                case 'save':
                    return $this->lapPhieu($taiKhoan, $_POST);
            }
        } catch (DomainException $loi) {
            http_response_code(403);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (InvalidArgumentException $loi) {
            http_response_code(422);
            return $this->hienThi($taiKhoan, [], [$loi->getMessage()]);
        } catch (Throwable $loi) {
            http_response_code(503);
            error_log('yeu_cau_nhap_thanh_pham' . ' ' . get_class($loi));
            return $this->hienThi($taiKhoan, [], ['Không thể lưu dữ liệu. Giao dịch đã được hoàn tác; vui lòng thử lại.']);
        }
    }

    private function kiemTraYeuCau($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['QUAN_DOC', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền chức năng này.');
        }
        if (!in_array($action, ['view', 'save'], true)) {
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

    public function lapPhieu($taiKhoan, $duLieuForm)
    {
        $model = new clsMPhieuYeuCau();
        $maPhieu = $model->lapPhieuYeuCau($taiKhoan, $duLieuForm);
        $_SESSION['tp_flash'] = 'Đã lưu thành công.';
        header('Location: index.php?page=yeu_cau_nhap_thanh_pham&id=' . rawurlencode($maPhieu), true, 303);
        exit;
    }

    private function hienThi($taiKhoan, $ketQuaThaoTac = [], $danhSachLoi = [])
    {
        $model = new clsMPhieuYeuCau();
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
        // Chọn và lọc kế hoạch tại Controller; View chỉ hiển thị danh sách đã chuẩn bị.
        $keHoachChon = docChuoi($_GET, 'khsx');
        if ($keHoachChon === '') {
            $maChiTiet = docChuoi($_POST, 'maCTKHSX');
            foreach ($duLieu['dsNoiDung'] ?? [] as $dong) {
                if ($dong['maCTKHSX'] === $maChiTiet) {
                    $keHoachChon = $dong['maKHSX'];
                    break;
                }
            }
            if ($keHoachChon === '') {
                $keHoachChon = $duLieu['phieu']['maKHSX'] ?? '';
            }
        }
        if ($keHoachChon === '') {
            $keHoachChon = $duLieu['dsNoiDung'][0]['maKHSX'] ?? '';
        }
        $duLieu['khsxChon'] = $keHoachChon;
        $duLieu['dsNoiDungTatCa'] = $duLieu['dsNoiDung'] ?? [];
        $noiDungDaChon = [];
        foreach ($duLieu['dsNoiDung'] ?? [] as $dong) {
            if ($dong['maKHSX'] === $keHoachChon) {
                $noiDungDaChon[] = $dong;
            }
        }
        $loDaChon = [];
        foreach ($duLieu['dsLo'] ?? [] as $dong) {
            if ($dong['maKHSX'] === $keHoachChon) {
                $loDaChon[] = $dong;
            }
        }
        $duLieu['dsNoiDung'] = $noiDungDaChon;
        $duLieu['dsLo'] = $loDaChon;
        return [
            'view' => 'View/yeuCau/lapYeuCauNhapThanhPham.php',
            'data' => $duLieu
        ];
    }
}
