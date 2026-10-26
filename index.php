<?php
define('ALPHAONE', true);
date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.save_path', 'C:/xampp/alphaone-sessions/main');
session_name('ALPHAONEWMSSESSID');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/AlphaOneWMS/']);
session_start();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
include_once __DIR__ . '/Controller/cTaiKhoan.php';
$cauHinh = include __DIR__ . '/config.php';
$phanQuyen = new clsCPhanQuyen();
$cTaiKhoan = new clsCTaiKhoan();
$navigation = [];
$taiKhoan = null;
$page = '';
$action = 'view';
$loi = '';
$tenDN = '';
$tieuDe = 'Đăng nhập';
$view = 'View/frmLogin.php';
$phamVi = [];
try {
    $navigation = $phanQuyen->layNavigation();
    $page = docChuoi($_GET, 'page');
    $action = docChuoi($_GET, 'action', 'view');
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        throw new LogicException('Phương thức yêu cầu không được hỗ trợ.');
    }
    // Whitelist gồm đúng 22 dòng CSV và ba trang hệ thống.
    if ($page !== '' && !isset($navigation[$page]) && !in_array($page, ['trang_chu', 'login', 'logout'], true)) {
        http_response_code(404);
        throw new LogicException('Trang không tồn tại.');
    }
    // Logout vẫn thực hiện được khi DB đang tạm ngắt kết nối.
    if ($page === 'logout') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            throw new LogicException('Đăng xuất chỉ nhận POST.');
        }
        if (!csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ.');
        }
        $cTaiKhoan->dangXuat();
        header('Location: index.php?page=login', true, 303);
        exit;
    }
    $taiKhoan = $cTaiKhoan->taiKhoanHienTai();
    if (!$taiKhoan) {
        if ($page !== '' && $page !== 'login') {
            header('Location: index.php?page=login', true, 302);
            exit;
        }
        if ($action !== 'view') {
            throw new InvalidArgumentException('Thao tác đăng nhập không hợp lệ.');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfHopLe()) {
                throw new DomainException('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.');
            }
            $tenDN = docChuoi($_POST, 'tenDN');
            // Không trim mật khẩu vì khoảng trắng có thể thuộc mật khẩu.
            $matKhau = $_POST['matKhau'] ?? '';
            if (!is_string($matKhau)) {
                throw new InvalidArgumentException('Mật khẩu không hợp lệ.');
            }
            if ($cTaiKhoan->dangNhap($tenDN, $matKhau)) {
                header('Location: index.php?page=' . $phanQuyen->trangMacDinh($_SESSION['maVT']), true, 303);
                exit;
            }
            http_response_code(401);
            $loi = 'Thông tin đăng nhập không hợp lệ hoặc tài khoản/vai trò đã ngừng hoạt động.';
        }
    }
    else {
        if ($page === '' || $page === 'login') {
            header('Location: index.php?page=' . $phanQuyen->trangMacDinh($taiKhoan['maVT']), true, 302);
            exit;
        }
        if (!$phanQuyen->duocTruyCap($page, $taiKhoan['maVT'], $navigation)) {
            throw new DomainException('Bạn không có quyền truy cập chức năng này.');
        }
        $phamVi = $phanQuyen->kiemTraPhanCong($page, $taiKhoan);
        if ($page === 'quan_ly_tai_khoan') {
            $tieuDe = 'Quản lý tài khoản';
            $duLieu = $cTaiKhoan->quanLy($action, $taiKhoan);
            $view = $duLieu['view'];
        }
        elseif ($page === 'duyet_ke_hoach') {
            // M2: Controller tự kiểm tra GET/POST, CSRF và trạng thái Giám đốc/Admin.
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cKeHoachSX.php';
            $cKeHoachSX = new clsCKeHoachSX();
            $ketQuaKHSX = $cKeHoachSX->xuLy($action, $taiKhoan);
            $duLieu = $ketQuaKHSX['data'];
            $view = $ketQuaKHSX['view'];
        }
        elseif ($page === 'quan_ly_lo_hang') {
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cLoHang.php';
            $controller = new clsCLoHang();
            $ketQua = $controller->xuLy($action, $taiKhoan);
            $duLieu = $ketQua['data'];
            $view = $ketQua['view'];
        }
        elseif ($page === 'yeu_cau_nhap_thanh_pham') {
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cPhieuYeuCau.php';
            $controller = new clsCPhieuYeuCau();
            $ketQua = $controller->xuLy($action, $taiKhoan);
            $duLieu = $ketQua['data'];
            $view = $ketQua['view'];
        }
        elseif ($page === 'kiem_dinh_thanh_pham') {
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cKiemDinh.php';
            $controller = new clsCKiemDinh();
            $ketQua = $controller->xuLy($action, $taiKhoan);
            $duLieu = $ketQua['data'];
            $view = $ketQua['view'];
        }
        elseif ($page === 'dieu_phoi_nhap') {
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cDieuPhoi.php';
            $controller = new clsCDieuPhoi();
            $ketQua = $controller->xuLy($action, $taiKhoan);
            $duLieu = $ketQua['data'];
            $view = $ketQua['view'];
        }
        elseif ($page === 'lap_phieu_nhap') {
            $tieuDe = $navigation[$page]['ten'];
            include_once __DIR__ . '/Controller/cPhieuKho.php';
            $controller = new clsCPhieuKho();
            $ketQua = $controller->xuLy($action, $taiKhoan);
            $duLieu = $ketQua['data'];
            $view = $ketQua['view'];
        }
        else {
            if ($action !== 'view') {
                throw new InvalidArgumentException('M1 chỉ hỗ trợ xem khung chức năng này.');
            }
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                http_response_code(405);
                header('Allow: GET');
                throw new LogicException('Chức năng này chỉ nhận GET trong M1.');
            }
            if ($page === 'trang_chu') {
                $tieuDe = 'Trang chủ';
                $view = 'View/trangChu.php';
            }
            else {
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/' . $navigation[$page]['controller'];
                $view = $navigation[$page]['view'];
                if ($page === 'bao_cao_nxt') {
                    $cBaoCao = new clsCBaoCao();
                    $duLieu = $cBaoCao->chuanBi($taiKhoan);
                }
                elseif ($page === 'xem_ke_hoach') {
                    $cKeHoachSX = new clsCKeHoachSX();
                    $duLieu = $cKeHoachSX->thongBaoKetQua($taiKhoan);
                }
            }
        }
    }
}
catch (DomainException $e) {
    http_response_code(403);
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
}
catch (InvalidArgumentException $e) {
    http_response_code(400);
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
}
catch (LogicException $e) {
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
}
catch (Throwable $e) {
    http_response_code(503);
    $loi = 'Không thể tải dữ liệu từ alphaone hoặc cấu hình Navigation. Vui lòng kiểm tra kết nối và cấu trúc DB.';
    $view = 'View/errors/403.php';
}
include_once __DIR__ . '/View/header.php';
if ($taiKhoan) {
    include_once __DIR__ . '/View/menu.php';
}
include_once __DIR__ . '/' . $view;
include_once __DIR__ . '/View/footer.php';
