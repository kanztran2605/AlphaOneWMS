<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mTaiKhoan.php';
// Các hàm nhỏ dùng cho form và xuất HTML.
function e($giaTri)
{
    return htmlspecialchars((string) $giaTri, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function docChuoi($nguon, $ten, $macDinh = '')
{
    if (!isset($nguon[$ten])) {
        return $macDinh;
    }
    if (!is_string($nguon[$ten])) {
        throw new InvalidArgumentException('Tham số yêu cầu không hợp lệ.');
    }
    return trim($nguon[$ten]);
}
function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrfHopLe()
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
class clsCPhanQuyen
{
    public $maVaiTro = [
        'GD',
        'NVDPK',
        'NVQLK',
        'QC',
        'QUAN_DOC',
        'ADMIN'
    ];


    public function layNavigation()
    {
        // CSV là nguồn chung của whitelist route và quyền menu, không nhận tên file từ GET.
        $file = fopen(__DIR__ . '/../config/NAVIGATION_RBAC.csv', 'r');
        if (!$file) {
            throw new RuntimeException('Không đọc được ma trận Navigation.');
        }
        $ds = [];
        fgetcsv($file);
        while (($dong = fgetcsv($file)) !== false) {
            if (count($dong) !== 12) {
                fclose($file);
                throw new RuntimeException('Ma trận Navigation không hợp lệ.');
            }
            $page = $dong[2];
            if (!preg_match('/^[a-z_]+$/D', $page) || isset($ds[$page]) || !preg_match('~^View/[a-zA-Z]+/[a-zA-Z]+\.php$~D',
            $dong[3]) || !preg_match('~^Controller/c[a-zA-Z]+\.php$~D', $dong[4])) {
                fclose($file);
                throw new RuntimeException('Whitelist Navigation không hợp lệ.');
            }
            $quyen = [];
            foreach ($this->maVaiTro as $i => $maVT) {
                if (trim($dong[6 + $i]) === 'X') {
                    $quyen[] = $maVT;
                }
            }
            $ds[$page] = [
                'nhom' => $dong[0],
                'ten' => $dong[1],
                'view' => $dong[3],
                'controller' => $dong[4],
                'quyen' => $quyen
            ];
        }
        fclose($file);
        // Người dùng đã chốt tách tra cứu hàng hóa và lô thành hai mục riêng.
        if (count($ds) !== 23) {
            throw new RuntimeException('Navigation phải có đúng 23 chức năng.');
        }
        return $ds;
    }

    public function duocTruyCap($page, $maVT, $navigation)
    {
        if (!in_array($maVT, $this->maVaiTro, true)) {
            return false;
        }
        if ($page === 'trang_chu') {
            return true;
        }
        return isset($navigation[$page]) && in_array($maVT, $navigation[$page]['quyen'], true);
    }

    public function trangMacDinh($maVT)
    {
        if (in_array($maVT, ['GD', 'ADMIN'], true)) {
            return 'bao_cao_nxt';
        } else {
            return 'trang_chu';
        }
    }

    public function kiemTraPhanCong($page, $taiKhoan)
    {
        $p = new clsMTaiKhoan();
        if ($page === 'trang_chu' || !in_array($taiKhoan['maVT'], ['NVQLK', 'QUAN_DOC'], true)) {
            return [];
        }
        $laKho = $taiKhoan['maVT'] === 'NVQLK';
        if ($laKho) {
            $cot = 'maKho';
        } else {
            $cot = 'maX';
        }
        if ($laKho) {
            $ds = $p->layPhanCongKho($taiKhoan['maTK']);
        } else {
            $ds = $p->layPhanCongXuong($taiKhoan['maTK']);
        }
        $phanCongHoatDong = [];
        foreach ($ds as $dong) {
            if ($dong['trangThai'] === 'HOAT_DONG') {
                $phanCongHoatDong[] = $dong;
            }
        }
        $ds = $phanCongHoatDong;
        if (!$ds) {
            throw new DomainException('Bạn chưa được phân công ' . ($laKho ? 'kho' : 'xưởng') . ' đang hoạt động. Vui lòng liên hệ Admin.');
        }
        // Kiểm tra cả GET và POST; không tin mã kho/xưởng từ hidden input.
        foreach ([$_GET, $_POST] as $nguon) {
            $ma = docChuoi($nguon, $cot);
            if ($ma !== '' && !in_array($ma, array_column($ds, $cot), true)) {
                throw new DomainException('Kho/xưởng yêu cầu nằm ngoài phạm vi được phân công.');
            }
        }
        return $ds;
    }
}
