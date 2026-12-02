<?php
defined('ALPHAONE') || exit;
// Chỉ trình bày tiêu đề và liên kết; quyền và nghiệp vụ vẫn do Controller kiểm tra.
$tenLoaiKho = [
    'nguyen_lieu' => 'Nguyên liệu',
    'thanh_pham' => 'Thành phẩm',
    'hang_loi' => 'Hàng lỗi'
];
$chieuKho = in_array($trangNghiepVu, ['dieu_phoi_xuat', 'lap_phieu_xuat'], true) ? 'Xuất' : 'Nhập';
$cacLoaiKho = $chieuKho === 'Xuất' ? ['nguyen_lieu', 'thanh_pham'] : [
    'nguyen_lieu',
    'thanh_pham',
    'hang_loi'
];
?>

<div class="page-heading warehouse-page-heading">
    <div>
        <span class="eyebrow"><?= e(mb_strtoupper($tenLoaiKho[$loaiNghiepVu], 'UTF-8')) ?></span>
        <h1><?= e($tieuDeNghiepVu) ?></h1>
    </div>

    <?php if (!$chiTietPhieu): ?>
    <a class="button secondary button-small" href="index.php?page=<?= e($trangNghiepVu) ?>">Chọn nghiệp vụ</a>
    <?php endif;
?>

</div>

<?php if (!$chiTietPhieu): ?>

<nav class="form-tools document-type-tabs" aria-label="Loại nghiệp vụ kho">

    <?php foreach ($cacLoaiKho as $maLoaiKho): ?>

    <a class="button document-type-tab <?= $loaiNghiepVu === $maLoaiKho ? 'active' : 'secondary' ?>"
    <?= $loaiNghiepVu === $maLoaiKho ? 'aria-current="page"' : '' ?>
    href="index.php?page=<?= e($trangNghiepVu) ?>&amp;loai=<?= e($maLoaiKho) ?>">
    <?= e($chieuKho.' '.mb_strtolower($tenLoaiKho[$maLoaiKho], 'UTF-8')) ?>
</a>

<?php endforeach;
?>

</nav>

<?php if ($trangNghiepVu === 'lap_phieu_nhap' || $trangNghiepVu === 'lap_phieu_xuat'): ?>

<div class="form-tools warehouse-history-links">
    <a
        class="button secondary button-small"
        href="index.php?page=lich_su_nhap_xuat&amp;loai=<?= $chieuKho === 'Nhập' ? 'nhap' : 'xuat' ?>&amp;che_do=chung_tu">Các phiếu <?= $chieuKho === 'Nhập' ? 'nhập' : 'xuất' ?> đã lập</a>
</div>

<?php endif;
?>

<?php endif;
?>

