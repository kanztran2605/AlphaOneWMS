<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/../thanhPham/thongBao.php';
?>
<div class="page-heading">
<div><span class="eyebrow">THÔNG TIN NHẬN DẠNG</span>
<h1>Quản lý lô hàng</h1>
</div>
</div>
<section class="panel">
<h2>Thêm lô</h2>
<p class="notice info">Ngày, lượng và kho dưới đây là thông tin khai báo/dự kiến. Tạo lô chưa phải xác nhận nhập kho và không tăng tồn.</p>
<form method="post" action="index.php?page=quan_ly_lo_hang&amp;action=save">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<div class="form-grid">
<div>
<label>Mã lô<input name="maLo" maxlength="20" value="<?= e(giaTriDaNhap('maLo')) ?>" required>
</label>
</div>
<div>
<label>Hàng hóa<select name="maMH" required>
<option value="">Chọn hàng hóa</option><?php
foreach($duLieu['dsHang'] ?? [] as $h): ?><option value="<?= e($h['maMH']) ?>" <?= giaTriDaNhap('maMH') === $h['maMH']?'selected':'' ?>><?= e($h['maMH'].' — '.$h['tenMH'].' ('.$h['dvt'].')') ?></option><?php
endforeach;
?></select>
</label>
</div>
<div>
<label>Ngày nhập khai báo<input type="date" name="ngayNhap" max="<?= e(date('Y-m-d')) ?>" value="<?= e(giaTriDaNhap('ngayNhap', date('Y-m-d'))) ?>" required>
</label>
</div>
<div>
<label>Lượng khai báo/dự kiến<input type="number" name="soLuong" min="0.001" step="0.001" value="<?= e(giaTriDaNhap('soLuong')) ?>" required>
</label>
</div>
<div>
<label>Kho dự kiến<select name="maKho" required>
<option value="">Chọn kho</option><?php
foreach($duLieu['dsKho'] ?? [] as $k): ?><option value="<?= e($k['maKho']) ?>" <?= giaTriDaNhap('maKho') === $k['maKho']?'selected':'' ?>><?= e($k['maKho'].' — '.$k['tenKho'].' / '.$k['loaiKho']) ?></option><?php
endforeach;
?></select>
</label>
</div>
<div>
<label>KHSX nguồn (bắt buộc với thành phẩm)<select name="maKHSX">
<option value="">Không áp dụng cho nguyên liệu</option><?php
foreach($duLieu['dsKH'] ?? [] as $k): ?><option value="<?= e($k['maKHSX']) ?>" <?= giaTriDaNhap('maKHSX') === $k['maKHSX']?'selected':'' ?>><?= e($k['maKHSX'].' / '.$k['maMH'].' / '.$k['slSX']) ?></option><?php
endforeach;
?></select>
</label>
</div>
</div>
<p class="help">Trạng thái mặc định: Đang lưu kho (nhận dạng lô, không đồng nghĩa có số dư tồn).</p>
<div class="form-actions"><a class="button secondary" href="index.php?page=quan_ly_lo_hang" onclick="return confirm('Hủy dữ liệu chưa lưu?')">Hủy</a>
<button class="button">Lưu khai báo lô</button>
</div>
</form>
</section>
<section class="panel">
<h2>Danh sách lô</h2>
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Mã lô</th>
<th>Hàng hóa</th>
<th>KHSX</th>
<th>Ngày khai báo</th>
<th>Lượng dự kiến</th>
<th>Kho dự kiến</th>
<th>Trạng thái</th>
</tr>
</thead>
<tbody>
<?php
foreach($duLieu['dsLo'] ?? [] as $l): ?><tr>
<td><?= e($l['maLo']) ?></td>
<td><?= e($l['maMH'].' — '.$l['tenMH']) ?></td>
<td><?= e($l['maKHSX'] ?? '—') ?></td>
<td><?= e($l['ngayKhaiBao'] ?? '—') ?></td>
<td><?= e($l['slDuKien'] ?? 'Chưa khai báo') ?></td>
<td><?= e($l['maKhoDuKien'] ?? '—') ?></td>
<td><?= e($l['trangThai']) ?></td>
</tr><?php
endforeach;
?>
</tbody>
</table>
</div>
</section>
