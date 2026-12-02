<?php
defined('ALPHAONE') || exit;

function hienThiKeHoachDonHang($dong)
{
    $maDonHang = $dong['maDHHienThi'] ?? $dong['maDH'] ?? '';
    $maKeHoach = $dong['maKHSXHienThi'] ?? $dong['maKHSX'] ?? '';
    if ($maKeHoach !== ''): ?>
        <span class="table-subline">KHSX: <?= e($maKeHoach) ?></span>
    <?php endif;
    if ($maDonHang !== ''): ?>
        <span class="table-subline">Đơn hàng: <?= e($maDonHang) ?></span>
    <?php endif;
}

// Ba mẫu HTML nhỏ dùng chung. Không đọc SQL hoặc xử lý nghiệp vụ trong View.
function hienThiViTriKho($maKho, $maViTri, $khuVuc, $conLai = null, $donVi = '', $tenKho = '')
{
    $chuThich = nhanViTriKho($maKho, $maViTri, $khuVuc, $conLai, $donVi, $tenKho);
    $tenKho = trim((string)$tenKho);
    ?>
    <span class="wms-location" title="<?= e($chuThich) ?>">
        <span class="wms-location__name">Kho <?= e($maKho) ?><?php if ($tenKho !== ''): ?> – <?= e($tenKho) ?><?php endif; ?></span>
        <span class="wms-location__meta">Vị trí: <?= e($maViTri) ?><?php if ($khuVuc !== ''): ?> - Khu: <?= e($khuVuc) ?><?php endif; ?></span>
        <?php if ($conLai !== null): ?>
            <span class="wms-location__capacity">Còn <?= e(dinhDangSoLuong($conLai)) ?><?php if ($donVi !== ''): ?> <?= e($donVi) ?><?php endif; ?></span>
        <?php endif; ?>
    </span>
    <?php
}

function hienThiLoaiNghiepVuKho($loaiNghiepVu)
{
    $loaiNghiepVu = (string)$loaiNghiepVu;
    if (substr($loaiNghiepVu, 0, 5) === 'NHAP_') {
        $lop = 'inbound';
        $chieu = 'Nhập';
    } elseif (substr($loaiNghiepVu, 0, 5) === 'XUAT_') {
        $lop = 'outbound';
        $chieu = 'Xuất';
    } else {
        $lop = 'neutral';
        $chieu = 'Nghiệp vụ';
    }

    if (substr($loaiNghiepVu, -11) === 'NGUYEN_LIEU') {
        $loaiHang = 'nguyên liệu';
    } elseif (substr($loaiNghiepVu, -10) === 'THANH_PHAM') {
        $loaiHang = 'thành phẩm';
    } elseif (substr($loaiNghiepVu, -8) === 'HANG_LOI') {
        $loaiHang = 'hàng lỗi';
    } else {
        $loaiHang = 'khác';
    }
    $nhan = $chieu . ' ' . $loaiHang;
    ?>
    <span class="operation-label operation-label--<?= e($lop) ?>"><?= e($nhan) ?></span>
    <?php
}

function hienThiTrangThai($trangThai, $nhanRieng = null)
{
    $lop = lopTrangThaiHienThi($trangThai);
    if ($nhanRieng === null) {
        $nhanRieng = nhanTrangThaiHienThi($trangThai);
    }
    ?>
    <span class="status-label status-label--<?= e($lop) ?>"><?= e($nhanRieng) ?></span>
    <?php
}
