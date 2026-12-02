<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mNhapHangLoi.php';
class clsCDeXuatHangLoi
{
    public function xuLy($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['ADMIN', 'NVQLK'], true)) {
            throw new DomainException('Không có quyền lập phiếu xử lý hàng lỗi.');
        }
        if (!in_array($action, [
            'view',
            'draft',
            'preview',
            'submit'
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
        $model = new clsMNhapHangLoi();
        $data = [
            'loi' => [],
            'preview' => null,
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        try {
            if ($action === 'preview') {
                $data['preview'] = [
                    'maHL' => kiemTraMaChungTu($_POST['maHL'] ?? ''),
                    'lyDo' => kiemTraVanBan($_POST['lyDo'] ?? ''),
                    'phuongAnDX' => kiemTraVanBan($_POST['phuongAnDX'] ?? '', 100)
                ];
            }
            if ($action === 'draft' || $action === 'submit') {
                $id = $model->deXuatXuLy($taiKhoan, $_POST, $action === 'submit');
                $_SESSION['tp_flash'] = 'Đã lưu phiếu xử lý ' . $id;
                header('Location: index.php?page=lap_yc_xu_ly_hang_loi&id=' . rawurlencode($id), true, 303);
                exit;
            }
        } catch (DomainException | InvalidArgumentException $e) {
            http_response_code(422);
            $data['loi'][] = $e->getMessage();
        }
        $data = array_merge($data, $model->layDeXuat($taiKhoan));
        $data['phieu'] = null;
        $id = docChuoi($_GET, 'id');
        if ($id !== '') {
            $id = kiemTraMaChungTu($id);
            foreach ($data['dsDeXuat'] as $phieu) {
                if ($phieu['maPXL'] === $id) {
                    $data['phieu'] = $phieu;
                    break;
                }
            }
            if (!$data['phieu']) {
                throw new InvalidArgumentException('Phiếu xử lý không tồn tại hoặc ngoài phạm vi phụ trách.');
            }
        }
        return [
            'view' => 'View/hangLoi/deXuatXuLy.php',
            'data' => $data
        ];
    }
}
