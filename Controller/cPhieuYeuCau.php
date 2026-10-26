<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mPhieuYeuCau.php';
class clsCPhieuYeuCau
{
    // Controller nhận yêu cầu, kiểm tra biểu mẫu rồi gọi đúng Model của chức năng.

    public function xuLy($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['QUAN_DOC', 'ADMIN'], true)
         || $taiKhoan['trangThai'] !== 'HOAT_DONG'
         || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Không có quyền chức năng này.');
        }
        if (!in_array($action, ['view', 'save'], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        $phuongThuc = $action === 'view' ? 'GET' : 'POST';
        if ($_SERVER['REQUEST_METHOD'] !== $phuongThuc) {
            http_response_code(405);
            header('Allow: ' . $phuongThuc);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        $model = new clsMPhieuYeuCau();
        $duLieu = [
        'loi' => [], 'post' => $_POST, 'preview' => null, 'previewNhap' => null,
        'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        $ma = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        try {
            if ($action !== 'view') {
                $cauHinh = include __DIR__ . '/../config.php';
                if ($cauHinh['db_name'] === 'alphaone'
                    || ($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true) {
                    throw new DomainException('Chức năng ghi nghiệp vụ chưa được mở trên hệ thống chính. Chỉ được xem dữ liệu.');
                }
            }
            if ($ma !== '') {
                $ma = kiemTraMaChungTu($ma);
            }
            if ($action === 'save') {
                $ketQua = $model->lapPhieuYeuCau($taiKhoan, $_POST);
            }
            if ($action !== 'view') {
                if (is_array($ketQua)) {
                    // Xem trước chỉ trả dữ liệu để View hiển thị, chưa tạo chứng từ.
                    $duLieu = array_merge($duLieu, $ketQua);
                }
                else {
                    $thongBao = 'Đã lưu thành công.';
                    $_SESSION['tp_flash'] = $thongBao;
                    header('Location: index.php?page=yeu_cau_nhap_thanh_pham&id=' . rawurlencode($ketQua), true, 303);
                    exit;
                }
            }
        }
        catch (DomainException $loi) {
            http_response_code(403);
            $duLieu['loi'][] = $loi->getMessage();
        }
        catch (InvalidArgumentException $loi) {
            http_response_code(422);
            $duLieu['loi'][] = $loi->getMessage();
        }
        catch (Throwable $loi) {
            http_response_code(503);
            error_log('yeu_cau_nhap_thanh_pham/' . $action . ' ' . get_class($loi) . ' code=' . $loi->getCode());
            $duLieu['loi'][] = 'Không thể lưu dữ liệu. Giao dịch đã được hoàn tác; vui lòng thử lại.';
        }
        try {
            $duLieu = array_merge($duLieu, $model->layDuLieu($taiKhoan, $ma));
        }
        catch (DomainException $loi) {
            throw $loi;
        }
        catch (Throwable $loi) {
            if (http_response_code() < 400) {
                http_response_code($loi instanceof InvalidArgumentException ? 422 : 503);
            }
            $duLieu['loi'][] = $loi instanceof InvalidArgumentException
            ? $loi->getMessage() : 'Chưa tải được dữ liệu. Vui lòng thử lại sau.';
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
        return ['view' => 'View/yeuCau/lapYeuCauNhapThanhPham.php', 'data' => $duLieu];
    }
}
