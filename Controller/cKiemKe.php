<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mKiemKe.php';
class clsCKiemKe
{
    public function xuLy($action, $taiKhoan, $page)
    {
        $this->kiemTraYeuCau($action, $taiKhoan, $page);
        $model = new clsMKiemKe();
        $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
        $duLieu = [
            'loi' => [],
            'page' => $page,
            'snapshot' => null,
            'preview' => null,
            'message' => $_SESSION['tp_flash'] ?? ''
        ];
        unset($_SESSION['tp_flash']);
        try {
            if ($action === 'snapshot') {
                $duLieu['snapshot'] = $this->chotSoLieu($taiKhoan, $_POST);
            }
            if ($action === 'preview') {
                $duLieu['snapshot'] = $this->xemTruocKiemKe($taiKhoan, $_POST);
                $duLieu['preview'] = $_POST;
            }
            if ($action === 'create_round') {
                $this->taoDotKiemKe($taiKhoan, $_POST);
            }
            if ($action === 'save') {
                $id = $this->lapPhieuKiemKe($taiKhoan, $_POST);
            }
            if ($action === 'explain') {
                $id = $this->giaiTrinh($taiKhoan, $_POST);
            }
            if ($action === 'approve' || $action === 'reject') {
                if ($action === 'approve') {
                    $id = $this->pheDuyet($taiKhoan, $_POST);
                } else {
                    $id = $this->tuChoi($taiKhoan, $_POST);
                }
            }
            if (in_array($action, [
                'create_round',
                'save',
                'explain',
                'approve',
                'reject'
            ], true)) {
                $_SESSION['tp_flash'] = 'Đã lưu kết quả kiểm kê/xử lý.';
                header('Location: index.php?page=' . $page . ($id !== '' ? '&id=' . rawurlencode($id) : ''), true, 303);
                exit;
            }
        } catch (DomainException | InvalidArgumentException $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
            // Giữ số vừa nhập để QC sửa, không bắt kiểm đếm lại vì lỗi biểu mẫu.
            $ticket = docChuoi($_POST, 'ticket');
            if (in_array($action, ['preview', 'save'], true) && ($_SESSION['kiem_ke'][$ticket]['owner'] ?? '') === $taiKhoan['maTK']) {
                $duLieu['snapshot'] = $_SESSION['kiem_ke'][$ticket] + [
                    'ticket' => $ticket
                ];
                $duLieu['daNhap'] = $_POST;
            }
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('kiem_ke ' . $e->getMessage());
            $duLieu['loi'][] = 'Không thể lưu kết quả kiểm kê. Toàn bộ giao dịch đã được hoàn tác.';
        }
        return [
            'view' => 'View/kiemKe/quanLyKiemKe.php',
            'data' => array_merge($duLieu, $model->layDuLieu($taiKhoan, $page, $id))
        ];
    }

    private function kiemTraYeuCau($action, $taiKhoan, $page)
    {
        if ($page === 'lap_phieu_kiem_ke') {
            $roles = ['QC', 'ADMIN'];
        } else {
            if ($page === 'giai_trinh_kiem_ke') {
                $roles = ['NVDPK', 'ADMIN'];
            } else {
                $roles = ['GD', 'ADMIN'];
            }
        }
        if (!in_array($taiKhoan['maVT'], $roles, true)) {
            throw new DomainException('Không có quyền thực hiện bước kiểm kê này.');
        }
        if ($page === 'lap_phieu_kiem_ke') {
            $actions = [
                'view',
                'create_round',
                'snapshot',
                'preview',
                'save'
            ];
        } else {
            if ($page === 'giai_trinh_kiem_ke') {
                $actions = ['view', 'explain'];
            } else {
                $actions = [
                    'view',
                    'approve',
                    'reject'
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

    public function chotSoLieu($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->chotSoLieu($taiKhoan, $duLieuForm);
    }

    public function xemTruocKiemKe($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->xemTruoc($taiKhoan, $duLieuForm);
    }

    public function taoDotKiemKe($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->taoDot($taiKhoan, $duLieuForm);
    }

    public function lapPhieuKiemKe($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->lapPhieu($taiKhoan, $duLieuForm);
    }

    public function giaiTrinh($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->giaiTrinh($taiKhoan, $duLieuForm);
    }

    public function pheDuyet($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->xuLy($taiKhoan, $duLieuForm, true);
    }

    public function tuChoi($taiKhoan, $duLieuForm)
    {
        $model = new clsMKiemKe();
        return $model->xuLy($taiKhoan, $duLieuForm, false);
    }
}
