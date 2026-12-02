<?php
define('ALPHAONE', true);
// URL thống nhất với đường dẫn cookie; Apache Windows vẫn nhận URL khác hoa/thường.
$duongDanChuan = '/AlphaOneWMS/index.php';
$duongDanHienTai = $_SERVER['SCRIPT_NAME'] ?? '';
if (strcasecmp($duongDanHienTai, $duongDanChuan) === 0 && $duongDanHienTai !== $duongDanChuan) {
    $truyVan = http_build_query($_GET);
    $dich = $duongDanChuan . ($truyVan !== '' ? '?' . $truyVan : '');
    header('Cache-Control: no-store');
    header('Location: ' . $dich, true, $_SERVER['REQUEST_METHOD'] === 'POST' ? 307 : 302);
    exit;
}
include_once __DIR__ . '/View/dungChung/dinhDang.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.save_path', 'C:/xampp/tmp');
session_name('ALPHAONEWMSSESSID');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path' => '/AlphaOneWMS/'
]);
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
    if ($page === 'tien_do_dieu_phoi_nhap' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $thamSo = $_GET;
        $thamSo['page'] = 'tien_do_dieu_phoi';
        $thamSo['chieu'] = 'nhap';
        header('Location: index.php?' . http_build_query($thamSo), true, 302);
        exit;
    }
    // Giữ link tra cứu cũ; menu mới chỉ có hai trang tra cứu riêng biệt.
    if ($page === 'tra_cuu_lo_hang_hang_hoa' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $thamSo = $_GET;
        if (docChuoi($_GET, 'maLo') !== '') {
            $thamSo['page'] = 'tra_cuu_lo_hang';
        } else {
            $thamSo['page'] = 'tra_cuu_hang_hoa';
        }
        header('Location: index.php?' . http_build_query($thamSo), true, 302);
        exit;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        throw new LogicException('Phương thức yêu cầu không được hỗ trợ.');
    }
    // Whitelist lấy từ CSV và ba trang hệ thống.
    if ($page !== '' && !isset($navigation[$page]) && !in_array($page, [
        'trang_chu',
        'login',
        'logout'
    ], true)) {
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
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['loiDangNhap'])) {
            $loi = $_SESSION['loiDangNhap'];
            unset($_SESSION['loiDangNhap']);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfHopLe()) {
                // Từ chối POST cũ, cấp lại biểu mẫu bằng GET; không bỏ kiểm tra CSRF.
                $_SESSION['loiDangNhap'] = 'Biểu mẫu đăng nhập đã hết hạn. Vui lòng đăng nhập lại.';
                header('Location: /AlphaOneWMS/index.php?page=login', true, 303);
                exit;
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
    } else {
        if ($page === '' || $page === 'login') {
            header('Location: index.php?page=' . $phanQuyen->trangMacDinh($taiKhoan['maVT']), true, 302);
            exit;
        }
        if (!$phanQuyen->duocTruyCap($page, $taiKhoan['maVT'], $navigation)) {
            throw new DomainException('Bạn không có quyền truy cập chức năng này.');
        }
        $phamVi = $phanQuyen->kiemTraPhanCong($page, $taiKhoan);
        switch ($page) {
            case 'quan_ly_tai_khoan':
                $tieuDe = 'Quản lý tài khoản';
                $duLieu = $cTaiKhoan->quanLy($action, $taiKhoan);
                $view = $duLieu['view'];
                break;
            case 'quan_ly_hang_hoa':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cHangHoa.php';
                $controller = new clsCHangHoa();
                $ketQua = $controller->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'duyet_ke_hoach':
                // Controller kiểm tra GET/POST, CSRF và quyền Giám đốc/Admin.
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cKeHoachSX.php';
                $cKeHoachSX = new clsCKeHoachSX();
                $ketQuaKHSX = $cKeHoachSX->xuLy($action, $taiKhoan);
                $duLieu = $ketQuaKHSX['data'];
                $view = $ketQuaKHSX['view'];
                break;
            case 'quan_ly_lo_hang':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cLoHang.php';
                $controller = new clsCLoHang();
                $ketQua = $controller->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'yeu_cau_nhap_thanh_pham':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cPhieuYeuCau.php';
                $controller = new clsCPhieuYeuCau();
                $ketQua = $controller->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'kiem_dinh_thanh_pham':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cKiemDinh.php';
                $controller = new clsCKiemDinh();
                $ketQua = $controller->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'dieu_phoi_nhap':
            case 'dieu_phoi_xuat':
            case 'lap_phieu_nhap':
            case 'lap_phieu_xuat':
                $tieuDe = $navigation[$page]['ten'];
                $dieuPhoi = in_array($page, ['dieu_phoi_nhap', 'dieu_phoi_xuat'], true);
                $nhap = in_array($page, ['dieu_phoi_nhap', 'lap_phieu_nhap'], true);
                $loai = docChuoi($_GET, 'loai');
                $id = docChuoi($_GET, 'id', docChuoi($_POST, 'id'));
                $nhom = docChuoi($_GET, 'nhom', docChuoi($_POST, 'nhom'));
                $maDH = docChuoi($_GET, 'maDH', docChuoi($_POST, 'maDH'));
                $ticket = docChuoi($_POST, 'ticket');
                // Xác nhận dùng nguồn đã lưu tại server, kể cả URL cũ thiếu loại.
                if ($ticket !== '') {
                    if ($page === 'lap_phieu_nhap') {
                        if (!$id) {
                            $id = ($_SESSION['tp_nhap'][$ticket]['id'] ?? '');
                        }
                        if (!$id) {
                            $id = ($_SESSION['nhap_loi'][$ticket]['id'] ?? '');
                        }
                        if (!$nhom) {
                            $nhom = ($_SESSION['raw_nhap'][$ticket]['nhom'] ?? '');
                        }
                    } elseif ($page === 'lap_phieu_xuat') {
                        if (!$nhom) {
                            $nhom = ($_SESSION['xuat_kho'][$ticket]['nhom'] ?? '');
                        }
                    } elseif ($page === 'dieu_phoi_xuat') {
                        $nguon = $_SESSION['xuat_dieu_phoi'][$ticket]['data'] ?? [];
                        if (!$id) {
                            $id = ($nguon['id'] ?? '');
                        }
                        if (!$maDH) {
                            $maDH = ($nguon['maDH'] ?? '');
                        }
                    }
                }
                if ($nhap) {
                    include_once __DIR__ . '/Model/mPhieuKho.php';
                    $modelPhieu = new clsMPhieuKho();
                } else {
                    include_once __DIR__ . '/Model/mXuatKho.php';
                    $modelPhieu = new clsMXuatKho();
                }
                $loaiTuNguon = $modelPhieu->xacDinhLoaiChungTu($id, $nhom, $maDH);
                if ($loai === '') {
                    $loai = $loaiTuNguon;
                }
                if ($loai === '' && $action === 'view' && $_SERVER['REQUEST_METHOD'] === 'GET' && $id === '' && $nhom === '' && $maDH === '') {
                    $ketQua = [
                        'view' => 'View/kho/chonNghiepVuKho.php',
                        'data' => [
                            'page' => $page,
                            'dieuPhoi' => $dieuPhoi,
                            'nhap' => $nhap
                        ]
                    ];
                } else {
                    if ($nhap) {
                        $cacLoai = [
                            'nguyen_lieu',
                            'thanh_pham',
                            'hang_loi'
                        ];
                    } else {
                        $cacLoai = ['nguyen_lieu', 'thanh_pham'];
                    }
                    if (!in_array($loai, $cacLoai, true)) {
                        throw new InvalidArgumentException('Không xác định được loại nghiệp vụ từ chứng từ. Vui lòng chọn lại.');
                    }
                    $nguonLoiThanhPham = $page === 'dieu_phoi_nhap' && $loai === 'hang_loi' && $loaiTuNguon === 'thanh_pham';
                    if ($loaiTuNguon !== '' && $loai !== $loaiTuNguon && !$nguonLoiThanhPham) {
                        throw new DomainException('Bạn không được phép truy cập chức năng này.');
                    }
                    if (!$dieuPhoi) {
                        kiemTraLoaiKhoPhuTrach($taiKhoan, $loai);
                    }
                    $_GET['loai'] = $loai;
                    // Gọi thẳng Controller của đúng nghiệp vụ, không qua Controller chuyển tiếp.
                    if ($nhap && $loai === 'nguyen_lieu') {
                        include_once __DIR__ . '/Controller/cNhapNguyenLieu.php';
                        $controller = new clsCNhapNguyenLieu();
                        $ketQua = $controller->xuLy($action, $taiKhoan, !$dieuPhoi);
                    } elseif ($nhap && $loai === 'hang_loi') {
                        include_once __DIR__ . '/Controller/cNhapHangLoi.php';
                        $controller = new clsCNhapHangLoi();
                        $ketQua = $controller->xuLy($action, $taiKhoan, !$dieuPhoi);
                    } elseif ($page === 'dieu_phoi_nhap') {
                        include_once __DIR__ . '/Controller/cDieuPhoi.php';
                        $controller = new clsCDieuPhoi();
                        $ketQua = $controller->xuLy($action, $taiKhoan);
                    } elseif ($page === 'lap_phieu_nhap') {
                        include_once __DIR__ . '/Controller/cPhieuKho.php';
                        $controller = new clsCPhieuKho();
                        $ketQua = $controller->xuLy($action, $taiKhoan);
                    } else {
                        include_once __DIR__ . '/Controller/cXuatKho.php';
                        $controller = new clsCXuatKho();
                        $ketQua = $controller->xuLy($action, $taiKhoan, $page);
                    }
                }
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'tien_do_dieu_phoi':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cTienDoDieuPhoi.php';
                $controllerTienDoDieuPhoi = new clsCTienDoDieuPhoi();
                $ketQua = $controllerTienDoDieuPhoi->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'yeu_cau_xuat_nguyen_lieu':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cXuatKho.php';
                $controller = new clsCXuatKho();
                $ketQua = $controller->xuLy($action, $taiKhoan, $page);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'tra_cuu_hang_hoa':
            case 'tra_cuu_lo_hang':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cTraCuuHangLo.php';
                $controllerTraCuuHangLo = new clsCTraCuuHangLo();
                $ketQua = $controllerTraCuuHangLo->xuLy($action, $taiKhoan, $page);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'xu_ly_hang_loi':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cHangLoi.php';
                $controllerHangLoi = new clsCHangLoi();
                $ketQua = $controllerHangLoi->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'lap_phieu_kiem_ke':
            case 'giai_trinh_kiem_ke':
            case 'xu_ly_chenh_lech':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cKiemKe.php';
                $controllerKiemKe = new clsCKiemKe();
                $ketQua = $controllerKiemKe->xuLy($action, $taiKhoan, $page);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'lap_yc_xu_ly_hang_loi':
                $tieuDe = $navigation[$page]['ten'];
                include_once __DIR__ . '/Controller/cDeXuatHangLoi.php';
                $controller = new clsCDeXuatHangLoi();
                $ketQua = $controller->xuLy($action, $taiKhoan);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'lich_su_nhap_xuat':
                $tieuDe = 'Lịch sử nhập - xuất kho';
                include_once __DIR__ . '/Controller/cTraCuu.php';
                $controller = new clsCTraCuu();
                $ketQua = $controller->xuLy($action, $taiKhoan, $page);
                $duLieu = $ketQua['data'];
                $view = $ketQua['view'];
                break;
            case 'bao_cao_nxt':
            case 'xem_ke_hoach':
            case 'tien_do_san_xuat':
            case 'trang_chu':
            default:
                if ($action !== 'view') {
                    throw new InvalidArgumentException('Thao tác không được hỗ trợ tại trang này.');
                }
                if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                    http_response_code(405);
                    header('Allow: GET');
                    throw new LogicException('Chức năng này chỉ nhận GET.');
                }
                if ($page === 'trang_chu') {
                    $tieuDe = 'Trang chủ';
                    $view = 'View/trangChu.php';
                } else {
                    $tieuDe = $navigation[$page]['ten'];
                    $view = $navigation[$page]['view'];
                    if ($page === 'bao_cao_nxt') {
                        include_once __DIR__ . '/Controller/cBaoCao.php';
                        $cBaoCao = new clsCBaoCao();
                        $duLieu = $cBaoCao->chuanBi($taiKhoan);
                    } elseif ($page === 'xem_ke_hoach') {
                        include_once __DIR__ . '/Controller/cKeHoachSX.php';
                        $cKeHoachSX = new clsCKeHoachSX();
                        $duLieu = $cKeHoachSX->thongBaoKetQua($taiKhoan);
                    } elseif ($page === 'tien_do_san_xuat') {
                        include_once __DIR__ . '/Controller/cKeHoachSX.php';
                        $cKeHoachSX = new clsCKeHoachSX();
                        $ketQua = $cKeHoachSX->xemTienDo($taiKhoan);
                        $duLieu = $ketQua['data'];
                        $view = $ketQua['view'];
                    }
                }
                break;
        }
    }
} catch (DomainException $e) {
    http_response_code(403);
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
} catch (LogicException $e) {
    $loi = $e->getMessage();
    $view = 'View/errors/403.php';
} catch (Throwable $e) {
    http_response_code(503);
    $loi = 'Không thể tải dữ liệu của bản MVC hoặc cấu hình Navigation. Vui lòng kiểm tra kết nối và cấu trúc DB.';
    $view = 'View/errors/403.php';
}
include_once __DIR__ . '/View/header.php';
if ($taiKhoan) {
    include_once __DIR__ . '/View/menu.php';
}
include_once __DIR__ . '/View/dungChung/dieuHuongPhieu.php';
$giaoDienPhieu = chuanBiGiaoDienPhieu($page, $action, $duLieu ?? [], $taiKhoan, $navigation);
$chiTietPhieu = $giaoDienPhieu['chiTiet'] && $view !== 'View/errors/403.php';
if ($chiTietPhieu) {
    echo '<div class="document-workspace">';
    include __DIR__ . '/View/dungChung/quayLaiPhieu.php';
}
include_once __DIR__ . '/' . $view;
if ($chiTietPhieu) {
    echo '</div>';
}
include_once __DIR__ . '/View/footer.php';
