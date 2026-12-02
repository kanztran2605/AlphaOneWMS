<?php
defined('ALPHAONE') || exit;
// Chỉ nhận URL của index.php trong ứng dụng. Không nhận token, POST hay URL ngoài.
function urlNoiBoPhieu($url, $navigation, $tuThamChieu = false)
{
    if (!is_string($url) || strlen($url) > 3000) return '';
    $parts = parse_url($url);
    if ($parts === false || isset($parts['user']) || isset($parts['pass'])) return '';
    if (isset($parts['host'])) {
        if (!$tuThamChieu || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)) return '';
        $authority = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (strcasecmp($authority, $_SERVER['HTTP_HOST'] ?? '') !== 0) return '';
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '/AlphaOneWMS/index.php';
    if (!in_array($parts['path'] ?? '', ['index.php', $script], true)) return '';
    parse_str($parts['query'] ?? '', $query);
    if (!is_string($query['page'] ?? null) || !isset($navigation[$query['page']])) return '';
    if (isset($query['action']) && $query['action'] !== 'view') return '';
    $keys = [
        'page',
        'action',
        'loai',
        'chieu',
        'che_do',
        'maPhieu',
        'maKho',
        'maMH',
        'maLo',
        'trangThai',
        'tu_ngay',
        'den_ngay',
        'tuNgay',
        'denNgay',
        'trang',
        'tu_khoa',
        'trang_thai',
        'id',
        'nhom',
        'dbs',
        'maDH',
        'maKHSX',
        'maCTKHSX',
        'khsx',
        'nguon',
        'form'
    ];
    $clean = [];
    foreach ($keys as $key) {
        if (isset($query[$key]) && is_string($query[$key]) && strlen($query[$key]) <= 160) $clean[$key] = $query[$key];
    }
    return 'index.php?' . http_build_query($clean);
}
function chuanBiGiaoDienPhieu($page, $action, $data, $taiKhoan, $navigation)
{
    $pages = [
        'dieu_phoi_nhap',
        'dieu_phoi_xuat',
        'lap_phieu_nhap',
        'lap_phieu_xuat',
        'yeu_cau_nhap_thanh_pham',
        'yeu_cau_xuat_nguyen_lieu',
        'kiem_dinh_thanh_pham',
        'tien_do_dieu_phoi',
        'lich_su_nhap_xuat',
        'lap_phieu_kiem_ke',
        'giai_trinh_kiem_ke',
        'xu_ly_chenh_lech',
        'lap_yc_xu_ly_hang_loi',
        'xu_ly_hang_loi',
        'duyet_ke_hoach',
        'xem_ke_hoach',
        'tien_do_san_xuat'
    ];
    $result = [
        'chiTiet' => false,
        'quayLai' => ''
    ];
    if (!$taiKhoan || !in_array($page, $pages, true)) return $result;
    $selected = [];
    foreach ([
        'id',
        'nhom',
        'dbs',
        'maDH',
        'maKHSX',
        'maCTKHSX',
        'khsx',
        'form'
    ] as $key) {
        if (is_string($_GET[$key] ?? null) && $_GET[$key] !== '') $selected[$key] = $_GET[$key];
    }
    $detail = $selected !== [];
    if ($action !== 'view' && !in_array($action, ['import', 'template'], true)) $detail = true;
    // Có bản xem trước hoặc phiếu thực tế sau POST vẫn giữ màn hình xử lý riêng.
    foreach ([
        'phieu',
        'phieuNhap',
        'previewNhap',
        'previewPhanBo',
        'snapshot'
    ] as $key) {
        if (!empty($data[$key])) $detail = true;
    }
    $current = urlNoiBoPhieu('index.php?' . http_build_query($_GET), $navigation);
    $fallback = [
        'page' => $page
    ];
    foreach ([
        'loai',
        'chieu',
        'che_do'
    ] as $key) {
        if (is_string($_GET[$key] ?? null)) $fallback[$key] = $_GET[$key];
    }
    $fallback = 'index.php?' . http_build_query($fallback);
    $owner = $taiKhoan['maTK'];
    $key = $page . '|' . hash('sha256', json_encode($selected));
    if (!$detail && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['phieu_danh_sach'][$owner][$page] = $current ? : $fallback;
    }
    if ($detail) {
        $previous = urlNoiBoPhieu($_GET['ve'] ?? '', $navigation);
        if ($previous === '') $previous = urlNoiBoPhieu($_SERVER['HTTP_REFERER'] ?? '', $navigation, true);
        $back = $_SESSION['phieu_quay_lai'][$owner][$key] ?? '';
        $last = $_SESSION['phieu_vua_xem'][$owner] ?? [];
        if ($previous === '' && ($last['chiTiet'] ?? true) === false) $previous = $last['url'] ?? '';
        // Khi bấm Quay lại giữa hai chi tiết, không tạo vòng quay lại lẫn nhau.
        if (($_GET['quay_ve'] ?? '') !== '1' && $previous !== '' && $previous !== $current) $back = $previous;
        if ($back === '') $back = $_SESSION['phieu_danh_sach'][$owner][$page] ?? $fallback;
        $back = urlNoiBoPhieu($back, $navigation) ? : $fallback;
        $_SESSION['phieu_quay_lai'][$owner][$key] = $back;
        if (count($_SESSION['phieu_quay_lai'][$owner]) > 60) array_shift($_SESSION['phieu_quay_lai'][$owner]);
        $result['quayLai'] = $back . '&quay_ve=1';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['phieu_vua_xem'][$owner] = [
            'url' => $current ? : $fallback,
            'chiTiet' => $detail
        ];
    }
    $result['chiTiet'] = $detail;
    return $result;
}
