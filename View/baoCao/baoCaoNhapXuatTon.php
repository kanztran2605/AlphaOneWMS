<?php
defined('ALPHAONE') || exit;
?>
<div class="page-heading">
<div><span class="eyebrow">BÁO CÁO KHO</span>
<h1>Báo cáo nhập – xuất – tồn kho</h1>
</div>
</div>
<section class="panel">
    <h2>Tiêu chí thống kê</h2>
    <?php
foreach ($duLieu['loi'] as $thongBao): ?><p class="notice error" role="alert"><?= e($thongBao) ?></p><?php
endforeach;
?>
    <form method="get" action="index.php" class="filter-grid">
        <input type="hidden" name="page" value="bao_cao_nxt">
        <input type="hidden" name="action" value="view">
        <div>
<label for="maKho">Kho</label>
<select id="maKho" name="maKho">
            <option value="">Tất cả kho</option>
            <?php
foreach ($duLieu['dsKho'] as $kho): ?>
            <option value="<?= e($kho['maKho']) ?>" <?= $duLieu['maKho'] === $kho['maKho'] ? 'selected' : '' ?>><?= e($kho['tenKho']) ?></option>
            <?php
endforeach;
?>
        </select>
</div>
        <div>
<label for="maMH">Mặt hàng</label>
<select id="maMH" name="maMH">
            <option value="">Tất cả mặt hàng</option>
            <?php
foreach ($duLieu['dsMatHang'] as $hang): ?>
            <option value="<?= e($hang['maMH']) ?>" <?= $duLieu['maMH'] === $hang['maMH'] ? 'selected' : '' ?>><?= e($hang['tenMH']) ?> (<?= e($hang['dvt']) ?>)</option>
            <?php
endforeach;
?>
        </select>
</div>
        <div>
<label for="tu_ngay">Từ ngày</label>
<input id="tu_ngay" name="tu_ngay" type="date" value="<?= e($duLieu['tu_ngay']) ?>" required>
</div>
        <div>
<label for="den_ngay">Đến ngày</label>
<input id="den_ngay" name="den_ngay" type="date" value="<?= e($duLieu['den_ngay']) ?>" required>
</div>
        <div class="filter-actions">
<button class="button" type="submit">Xem báo cáo</button>
</div>
    </form>
    <p class="notice info">Chức năng tổng hợp báo cáo hiện đang được phát triển, chưa đưa vào hoạt động.</p>
</section>
<section class="panel">
    <h2>Bảng nhập – xuất – tồn</h2>
    <div class="table-scroll">
<table>
        <thead>
<tr>
<th>Mã hàng</th>
<th>Tên hàng</th>
<th>ĐVT</th>
<th>Kho</th>
<th>Tồn đầu kỳ</th>
<th>Nhập</th>
<th>Xuất</th>
<th>Điều chỉnh</th>
<th>Tồn cuối kỳ</th>
</tr>
</thead>
        <tbody>
<tr>
<td colspan="9" class="empty">Chờ dữ liệu báo cáo.</td>
</tr>
</tbody>
    </table>
</div>
</section>
<section class="panel">
    <h2>Nhập – xuất theo thời gian <small class="muted">(Bar Chart)</small>
</h2>
    <div class="chart-legend"><span><i class="legend-in"></i>Nhập</span><span><i class="legend-out"></i>Xuất</span>
</div>
    <div class="chart-empty" role="img" aria-label="Khung biểu đồ cột nhập xuất theo thời gian, chưa có dữ liệu">
        <span class="chart-y">Số lượng theo ĐVT</span>
<p>Chờ dữ liệu nhập – xuất</p><span class="chart-x">Thời gian</span>
    </div>
    <p class="muted help">Số liệu sẽ được trình bày riêng theo mặt hàng/đơn vị tính.</p>
</section>
