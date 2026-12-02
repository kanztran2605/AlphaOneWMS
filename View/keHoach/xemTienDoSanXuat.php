<?php
defined('ALPHAONE') || exit;
?>

<div class="page-heading">
    <div><span class="eyebrow">KẾ HOẠCH SẢN XUẤT</span>
        <h1>Xem tiến độ sản xuất</h1>
    </div>
</div>

<?php foreach ($duLieu['loi'] as $loi): ?>
<p class="notice error" role="alert"><?= e($loi) ?></p>
<?php endforeach;
?>

<?php if ($duLieu['thongBao'] !== ''): ?>
<p class="notice info"><?= e($duLieu['thongBao']) ?></p>
<?php endif;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Kế hoạch thuộc xưởng phụ trách</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã KHSX</th>
                    <th>Đơn hàng</th>
                    <th>Thời gian</th>
                    <th>Xưởng</th>
                    <th>Trạng thái</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>

                <?php if (!$duLieu['dsKeHoach']): ?>
                <tr>
                    <td colspan="6" class="empty">Chưa có kế hoạch sản xuất phù hợp.</td>
                </tr>

                <?php else: foreach ($duLieu['dsKeHoach'] as $keHoach): ?>
                <tr>
                    <td><span class="document-code"><?= e($keHoach['maKHSX']) ?></span>
                    </td>
                    <td><?= e($keHoach['maDH']) ?></td>
                    <td><?= e(dinhDangNgayGio($keHoach['ngayBD'])) ?> – <?= e(dinhDangNgayGio($keHoach['ngayHT'])) ?></td>
                    <td><?= e($keHoach['dsXuong']) ?></td>
                    <td><?php hienThiTrangThai($keHoach['trangThai']); ?></td>
                    <td><a href="index.php?page=tien_do_san_xuat&amp;action=view&amp;maKHSX=<?= rawurlencode($keHoach['maKHSX']) ?>">Xem nội dung</a>
                    </td>
                </tr>
                <?php endforeach;
endif;
?>

            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php if ($duLieu['keHoach']): ?>
<section class="panel">
    <div class="section-heading">
        <h2>Nội dung sản xuất của <?= e($duLieu['keHoach']['maKHSX']) ?></h2><a
            href="index.php?page=tien_do_san_xuat&amp;action=view">Quay lại danh sách</a>
    </div>
    <div class="info-grid production-plan-summary">
        <div><span>Đơn hàng</span><strong><?= e($duLieu['keHoach']['maDH']) ?></strong>
        </div>
        <div><span>Ngày bắt đầu</span><strong><?= e(dinhDangNgayGio($duLieu['keHoach']['ngayBD'])) ?></strong>
        </div>
        <div><span>Hoàn thành dự kiến</span><strong><?= e(dinhDangNgayGio($duLieu['keHoach']['ngayHT'])) ?></strong>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã nội dung</th>
                    <th>Thành phẩm</th>
                    <th>Xưởng thực hiện</th>
                    <th class="number-cell">Cần sản xuất</th>
                    <th class="number-cell">Đã ghi nhận</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($duLieu['dsNoiDung'] as $noiDung): ?>
                <tr>
                    <td><?= e($noiDung['maCTKHSX']) ?></td>
                    <td><span class="document-code"><?= e($noiDung['maMH']) ?></span><span class="table-subline"><?= e($noiDung['tenMH']) ?></span>
                    </td>
                    <td><?= e($noiDung['maX'].' – '.$noiDung['tenX']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($noiDung['slSX']).' '.$noiDung['dvt']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($noiDung['slDaHT']).' '.$noiDung['dvt']) ?></td>
                    <td><a
                        href="index.php?page=tien_do_san_xuat&amp;action=view&amp;maKHSX=<?= rawurlencode($noiDung['maKHSX']) ?>&amp;maCTKHSX=<?= rawurlencode($noiDung['maCTKHSX']) ?>">Xem tiến độ</a>
                    </td>
                </tr>
                <?php endforeach;
?>

            </tbody>
        </table>
    </div>
</section>
<?php endif;
?>

<?php if ($duLieu['noiDung']): $noiDung = $duLieu['noiDung'];
$phanTram = min(100, max(0, (float)$noiDung['tienDo']));
?>

<section class="panel production-progress">
    <div class="section-heading">
        <div>
            <h2>Tiến độ <?= e($noiDung['maMH'].' – '.$noiDung['tenMH']) ?></h2>
            <p class="muted"><?= e($noiDung['maX'].' – '.$noiDung['tenX']) ?></p>
        </div><?php hienThiTrangThai($duLieu['keHoach']['trangThai']); ?></div>
    <div class="progress-metrics">
        <div><span>Cần sản xuất</span><strong><?= e(dinhDangSoLuong($noiDung['slSX'])) ?></strong><small><?= e($noiDung['dvt']) ?></small>
        </div>
        <div><span>Đã hoàn thành ghi nhận</span><strong><?= e(dinhDangSoLuong($noiDung['slDaHT'])) ?></strong><small><?= e($noiDung['dvt']) ?></small>
        </div>
        <div><span>Còn lại</span><strong><?= e(dinhDangSoLuong($noiDung['slConLai'])) ?></strong><small><?= e($noiDung['dvt']) ?></small>
        </div>
        <div><span>Tỷ lệ hoàn thành</span><strong><?= e(dinhDangSoLuong((string)$noiDung['tienDo'])) ?>%</strong>
        </div>
    </div>
    <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e((string)$phanTram) ?>"><span style="width: <?= e(number_format($phanTram, 2, '.', '')) ?>%"></span>
    </div>
    <p class="muted help">Số đã hoàn thành được tính từ các phiếu yêu cầu nhập thành phẩm hợp lệ; không đồng nghĩa toàn bộ số lượng đã đạt QC hoặc đã nhập kho.</p>
</section>

<?php endif;
?>

