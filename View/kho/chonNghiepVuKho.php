<?php
defined('ALPHAONE') || exit;
$dieuPhoi = $duLieu['dieuPhoi'];
$nhap = $duLieu['nhap'];
$pageChon = $duLieu['page'];
$hanhDong = $dieuPhoi ? 'Điều phối yêu cầu ' : 'Lập phiếu ';
$chieu = $nhap ? 'nhập' : 'xuất';
if ($dieuPhoi && $nhap) {
    $moTaNL = 'Nhận đợt giao từ nhà cung cấp, ghi kết quả kiểm định bên ngoài và phân bổ kho.';
    $moTaTP = 'Phân bổ thành phẩm đã được QC xác nhận đạt.';
} elseif ($dieuPhoi) {
    $moTaNL = 'Nhận yêu cầu Quản đốc từ KHSX sẵn sàng sản xuất.';
    $moTaTP = 'Phân bổ thành phẩm đúng đơn hàng, KHSX và hạn giao.';
} elseif ($nhap) {
    $moTaNL = 'Xác nhận phần nguyên liệu được giao cho kho phụ trách.';
    $moTaTP = 'Nhập thành phẩm QC đạt theo phần điều phối, hỗ trợ nhập từng phần.';
} else {
    $moTaNL = 'Xuất đủ phần nguyên liệu do điều phối giao.';
    $moTaTP = 'Xác nhận xuất giao thành phẩm đúng lô và đơn hàng.';
}
$muc = [
    'nguyen_lieu' => ['Nguyên liệu', 'M12 3 3 8v9l9 5 9-5V8L12 3Zm0 0v19M3 8l9 5 9-5', $moTaNL],
    'thanh_pham' => ['Thành phẩm', 'm4 7 8-4 8 4v13H4V7Zm4 13v-8h8v8M4 7h16', $moTaTP],
    'hang_loi' => [
        'Hàng lỗi', 'M12 3 2 21h20L12 3Zm0 6v5m0 3v1',
        $dieuPhoi ? 'Chuyển hàng lỗi có kết quả kiểm định đến kho xử lý KXL01.' : 'Nhập hàng lỗi theo phần điều phối vào kho KXL01.'
    ]
];
if (!$nhap) unset($muc['hang_loi']);
?>

<div class="page-heading">
    <div><span class="eyebrow"><?= $dieuPhoi?'ĐIỀU PHỐI KHO':'NHẬP – XUẤT KHO' ?></span>
        <h1><?= e($hanhDong.$chieu.' kho') ?></h1>
    </div>
</div>
<div class="warehouse-action-grid">

    <?php foreach($muc as $key=>$item): ?>

    <a
        class="warehouse-action-card warehouse-action-card--<?= e($key) ?>"
        href="index.php?page=<?= e($pageChon) ?>&amp;action=view&amp;loai=<?= e($key) ?>">
        <span class="warehouse-action-icon"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="<?= e($item[1]) ?>"/></svg></span>
        <span class="warehouse-action-title"><?= e($hanhDong.$chieu.' '.mb_strtolower($item[0])) ?></span>
        <span class="warehouse-action-description"><?= e($item[2]) ?></span>
        <span class="warehouse-action-link">Mở chức năng <span aria-hidden="true">→</span></span>
    </a>

    <?php endforeach;
?>

</div>
