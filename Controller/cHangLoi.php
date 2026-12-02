<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mHangLoi.php';
class clsCHangLoi
{
    public function xuLy($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['GD', 'ADMIN'], true)) {
            throw new DomainException('Chỉ Giám đốc/Admin được xử lý yêu cầu hàng lỗi.');
        }
        if (!in_array($action, [
            'view',
            'approve',
            'reject'
        ], true)) {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== ($action === 'view' ? 'GET' : 'POST')) {
            http_response_code(405);
            throw new LogicException('Phương thức không hợp lệ.');
        }
        if ($action !== 'view' && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        $model = new clsMHangLoi();
        $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        $duLieu = [
            'loi' => [],
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        try {
            if ($action !== 'view') {
                $model->xuLy($taiKhoan, $_POST, $action === 'approve');
                $_SESSION['tp_flash'] = 'Đã ghi nhận quyết định xử lý hàng lỗi.';
                header('Location: index.php?page=xu_ly_hang_loi&id=' . rawurlencode($id), true, 303);
                exit;
            }
        } catch (DomainException | InvalidArgumentException $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('xu_ly_hang_loi ' . $e->getMessage());
            $duLieu['loi'][] = 'Không thể xử lý yêu cầu. Giao dịch đã được hoàn tác.';
        }
        return [
            'view' => 'View/hangLoi/xuLyYeuCauHangLoi.php',
            'data' => array_merge($duLieu, $model->layDuLieu($taiKhoan, $id))
        ];
    }
}
