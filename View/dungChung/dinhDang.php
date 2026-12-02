<?php
defined('ALPHAONE') || exit;
// Chỉ đổi cách hiển thị, giữ chuỗi DECIMAL chính xác, không dùng float.
function dinhDangSoLuong($giaTri)
{
    if ($giaTri === null || $giaTri === '') {
        return '0';
    }
    $chuoi = (string) $giaTri;
    if (!preg_match('/^(-?)(\d+)(?:\.(\d+))?$/D', $chuoi, $phan)) {
        return $chuoi;
    }
    $nguyen = ltrim($phan[2], '0');
    $nguyen = $nguyen === '' ? '0' : $nguyen;
    $le = rtrim($phan[3] ?? '', '0');
    $dau = $phan[1] === '-' && ($nguyen !== '0' || $le !== '') ? '-' : '';
    return $dau . preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $nguyen) . ($le !== '' ? ',' . $le : '');
}
// Đổi mã trạng thái kỹ thuật thành nhãn ngắn, đồng nhất trên các màn hình.
function nhanTrangThaiHienThi($trangThai)
{
    $nhan = [
        'CHO_DUYET' => 'Chờ duyệt',
        'SAN_SANG_SX' => 'Sẵn sàng sản xuất',
        'HOAN_THANH' => 'Hoàn thành',
        'CHO_BO_SUNG_NL' => 'Chờ bổ sung nguyên liệu',
        'TU_CHOI' => 'Từ chối',
        'CHO_KIEM_DINH' => 'Chờ kiểm định',
        'CHO_DIEU_PHOI' => 'Chờ điều phối',
        'DA_DIEU_PHOI' => 'Đã điều phối',
        'DA_NHAP_KHO' => 'Đã nhập kho',
        'DA_XUAT_KHO' => 'Đã xuất kho',
        'BAN_NHAP' => 'Bản nháp',
        'CHO_GIAI_TRINH' => 'Chờ giải trình',
        'CHO_GD_XU_LY' => 'Chờ Giám đốc xử lý',
        'CHO_PHE_DUYET' => 'Chờ phê duyệt',
        'DA_PHE_DUYET' => 'Đã phê duyệt',
        'DA_DUYET' => 'Đã duyệt',
        'CHO_XU_LY' => 'Chờ xử lý',
        'CHO_SUA_CHUA_TAI_XU_LY' => 'Chờ sửa chữa / tái xử lý',
        'CHO_QC_KIEM_TRA_LAI' => 'Chờ QC kiểm tra lại',
        'CHO_TRA_NCC' => 'Chờ trả nhà cung cấp',
        'CHO_LOAI_BO' => 'Chờ loại bỏ',
        'MOI_TAO' => 'Mới tạo',
        'KHONG_CO_HANG_DAT' => 'Không có hàng đạt',
        'CHO_NHAP_NL' => 'Chờ nhập nguyên liệu',
        'DA_LAP_PHIEU_NHAP' => 'Đã lập phiếu nhập',
        'DA_XAC_NHAN' => 'Đã xác nhận',
        'CHO_XAC_NHAN' => 'Chờ xác nhận',
        'HUY' => 'Đã hủy',
        'DANG_LUU_KHO' => 'Đang lưu kho',
        'DANG_XU_LY' => 'Đang xử lý',
        'DANG_THUC_HIEN' => 'Đang thực hiện',
        'HOAN_TAT' => 'Hoàn tất',
        'CHUA_LAP' => 'Chưa lập',
        'MOI' => 'Mới',
        'HOAT_DONG' => 'Hoạt động',
        'NGUNG_SU_DUNG' => 'Ngừng sử dụng',
        'KHOA' => 'Khóa',
        'DAT' => 'Đạt',
        'LOI' => 'Lỗi',
        'DAT_TOAN_BO' => 'Đạt toàn bộ',
        'DAT_MOT_PHAN' => 'Đạt một phần',
        'KHONG_DAT' => 'Không đạt'
    ];
    return $nhan[$trangThai] ?? (string) $trangThai;
}
function maDonBoSungHienThi($maDon)
{
    static $maCu = null;
    $maCu ??= require __DIR__ . '/../../config/ma_don_bo_sung.php';
    if (preg_match('/^DBS([0-9]{4,5})$/D', $maDon, $phan)) {
        return 'DBS' . str_pad((string)(int)$phan[1], 4, '0', STR_PAD_LEFT);
    }
    return $maCu[$maDon] ?? 'Đơn bổ sung cũ';
}
function lopTrangThaiHienThi($trangThai)
{
    if (in_array($trangThai, ['CHUA_LAP', 'BAN_NHAP'], true)) return 'neutral';
    $thanhCong = [
        'DA_PHE_DUYET',
        'DA_DUYET',
        'SAN_SANG_SX',
        'HOAN_THANH',
        'DA_NHAP_KHO',
        'DA_XAC_NHAN',
        'HOAN_TAT',
        'HOAT_DONG',
        'DAT',
        'DAT_TOAN_BO'
    ];
    $canhBao = [
        'CHO_GIAI_TRINH',
        'CHO_GD_XU_LY',
        'CHO_PHE_DUYET',
        'CHO_XU_LY',
        'CHO_SUA_CHUA_TAI_XU_LY',
        'CHO_QC_KIEM_TRA_LAI',
        'CHO_TRA_NCC',
        'CHO_LOAI_BO',
        'CHO_DUYET',
        'CHO_BO_SUNG_NL',
        'CHO_KIEM_DINH',
        'CHO_DIEU_PHOI',
        'CHO_NHAP_NL',
        'CHO_XAC_NHAN',
        'DAT_MOT_PHAN'
    ];
    $loi = [
        'TU_CHOI',
        'KHONG_CO_HANG_DAT',
        'HUY',
        'NGUNG_SU_DUNG',
        'KHOA',
        'LOI',
        'KHONG_DAT'
    ];
    if (in_array($trangThai, $thanhCong, true)) {
        return 'success';
    }
    if (in_array($trangThai, $canhBao, true)) {
        return 'warning';
    }
    if (in_array($trangThai, $loi, true)) {
        return 'danger';
    }
    return 'info';
}
// Tên nghiệp vụ của tài khoản, dùng thay cho tên đăng nhập trên chứng từ.
function tenTaiKhoanHienThi($maTaiKhoan, $tenDangNhap = '')
{
    static $danhSachTen = null;
    if ($danhSachTen === null) {
        $danhSachTen = include __DIR__ . '/../../config/tai_khoan_hien_thi.php';
    }
    return $danhSachTen[$maTaiKhoan] ?? ($tenDangNhap !== '' ? $tenDangNhap : $maTaiKhoan);
}
// Chuẩn hiển thị vị trí: chỉ dùng dữ liệu thật đang có trong database.
function nhanViTriKho($maKho, $maViTri, $khuVuc, $conLai = null, $donVi = '', $tenKho = '')
{
    $maKho = trim((string) $maKho);
    $tenKho = trim((string) $tenKho);
    $nhan = 'Kho ' . $maKho . ($tenKho !== '' ? ' – ' . $tenKho : '');
    $nhan .= ' — Vị trí: ' . trim((string) $maViTri);
    if ((string) $khuVuc !== '') {
        $nhan .= ' - Khu: ' . trim((string) $khuVuc);
    }
    if ($conLai !== null) {
        $nhan .= ' — Còn ' . dinhDangSoLuong($conLai) . ($donVi !== '' ? ' ' . $donVi : '');
    }
    return $nhan;
}
function dinhDangNgayGio($giaTri)
{
    if ($giaTri === null || $giaTri === '') {
        return 'Chưa xác nhận';
    }
    $thoiGian = strtotime((string) $giaTri);
    if ($thoiGian === false) {
        return (string) $giaTri;
    }
    return strlen((string) $giaTri) <= 10 ? date('d/m/Y', $thoiGian) : date('d/m/Y H:i', $thoiGian);
}
include_once __DIR__ . '/hienThiKho.php';
