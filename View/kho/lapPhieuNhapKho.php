<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/../thanhPham/thongBao.php';
?>
<div class="page-heading">
<div><span class="eyebrow">NHẬP KHO VẬT LÝ</span>
<h1>Nhập thành phẩm theo phần được giao</h1>
</div>
</div>
<?php
if($duLieu['phieuNhap'] ?? null): $pn = $duLieu['phieuNhap'];
?><section class="panel">
<h2>Phiếu nhập <?= e($pn['maPN']) ?></h2>
<p><?= e($pn['trangThai'].' · '.$pn['maKho'].' · '.$pn['ngayNhap']) ?></p>
<table>
<thead>
<tr>
<th>Phân bổ</th>
<th>Lô</th>
<th>Vị trí</th>
<th>Số thực nhập</th>
</tr>
</thead>
<tbody><?php
foreach($duLieu['chiTietNhap'] ?? [] as $r): ?><tr>
<td><?= e($r['maPBN']) ?></td>
<td><?= e($r['maLo']) ?></td>
<td><?= e($r['maVTK']) ?></td>
<td><?= e($r['slNhap']) ?></td>
</tr><?php
endforeach;
?></tbody>
</table>
</section><?php
endif;
?>
<?php
if(!empty($duLieu['nhom'])): $n = $duLieu['nhom'];
$p = $duLieu['phieu'];
?>
<section class="panel">
<h2>Phần <?= e($n[0]['maNhomDP']) ?> — <?= e($n[0]['maKho']) ?></h2>
<p>Phiếu nguồn <?= e($p['maPYCN']) ?> · <?= e($p['maKHSX'].' / '.$p['maDH'].' / '.$p['maMH']) ?></p>
<form method="post" action="index.php?page=lap_phieu_nhap&amp;action=preview">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="id" value="<?= e($n[0]['maNhomDP']) ?>">
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Dòng / lô / còn nhập</th>
<th>Vị trí / còn sức chứa</th>
<th>Số thực nhập</th>
<th>
</th>
</tr>
</thead>
<tbody data-rows>
<?php
$rows = $duLieu['post']['nhap'] ?? $duLieu['dongMacDinh'];
if(!is_array($rows)) {
    $rows = [];
}
foreach(array_values($rows) as $i => $r): if(!is_array($r)) {
    continue;
}
?>
<tr>
<td>
<select name="nhap[<?= $i ?>][pb]"><?php
foreach($n as $pb): ?><option value="<?= e($pb['maPBN']) ?>" <?= ($r['pb'] ?? '') === $pb['maPBN']?'selected':'' ?>><?= e($pb['maPBN'].' / '.$pb['maLo'].' / còn '.bcsub($pb['slDieuPhoi'], $pb['slDaNhap'], 3)) ?></option><?php
endforeach;
?></select>
</td>
<td>
<select name="nhap[<?= $i ?>][vt]">
<option value="">Chọn vị trí</option><?php
foreach($duLieu['dsViTri'] ?? [] as $v): ?><option value="<?= e($v['maVTK']) ?>" <?= ($r['vt'] ?? '') === $v['maVTK']?'selected':'' ?>><?= e($v['maVTK'].' — '.$v['tenVTK'].' / còn '.$v['conLai']) ?></option><?php
endforeach;
?></select>
</td>
<td>
<input type="number" name="nhap[<?= $i ?>][sl]" min="0" step="1" value="<?= e(is_scalar($r['sl'] ?? '')?($r['sl'] ?? ''):'') ?>">
</td>
<td>
<button class="text-button" type="button" onclick="tpBoDong(this)">Bỏ</button>
</td>
</tr><?php
endforeach;
?></tbody>
</table>
</div>
<div class="form-tools">
<button type="button" class="button secondary" onclick="tpThemDong(this)">Thêm vị trí / dòng</button>
</div>
<label>Ghi chú<input name="ghiChu" maxlength="500" value="<?= e(giaTriDaNhap('ghiChu')) ?>">
</label>
<div class="form-actions"><a class="button secondary" href="index.php?page=lap_phieu_nhap" onclick="return confirm('Hủy bản nhập chưa xác nhận?')">Hủy</a>
<button class="button">Tiếp tục — xem trước</button>
</div>
</form>
<?php
if($duLieu['previewNhap'] ?? null): $v = $duLieu['previewNhap'];
?><section class="notice info">
<h3>Xem trước — chưa ghi chứng từ, chưa tăng tồn</h3>
<p><?= e($v['phieu']['maPYCN'].' / '.$v['kho'].' / '.$taiKhoan['tenDN']) ?></p>
<p><?= e('KHSX '.$v['phieu']['maKHSX'].' · '.$v['phieu']['maMH'].' — '.$v['phieu']['tenMH']) ?></p>
<p>Tổng thực nhập: <strong><?= e(array_sum(array_column($v['rows'], 'sl'))) ?> bút</strong> · Ghi chú: <?= e(giaTriDaNhap('ghiChu')) ?></p>
<table>
<thead>
<tr>
<th>Phân bổ</th>
<th>Lô</th>
<th>Vị trí</th>
<th>Thực nhập</th>
</tr>
</thead>
<tbody><?php
foreach($v['rows'] as $r): ?><tr>
<td><?= e($r['pb']) ?></td>
<td><?= e($r['lo']) ?></td>
<td><?= e($r['vt']) ?></td>
<td><?= e($r['sl']) ?></td>
</tr><?php
endforeach;
?></tbody>
</table>
<form method="post" action="index.php?page=lap_phieu_nhap&amp;action=confirm" class="form-actions">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="ticket" value="<?= e($v['ticket']) ?>">
<button class="button">Xác nhận nhập và cập nhật tồn</button>
</form>
</section><?php
endif;
?>
</section><?php
endif;
?>
<section class="panel">
<h2>Các phần chờ nhập thuộc kho phụ trách</h2><?php
if(empty($duLieu['dsPhan'])): ?><p>Không có phần chờ nhập phù hợp.</p><?php
endif;
?><div class="table-scroll">
<table>
<thead>
<tr>
<th>Phần / dòng</th>
<th>Kho / phiếu</th>
<th>KHSX / hàng / lô</th>
<th>Được giao</th>
<th>Đã nhập</th>
<th>Còn chờ</th>
</tr>
</thead>
<tbody><?php
foreach($duLieu['dsPhan'] ?? [] as $r): ?><tr>
<td><a href="index.php?page=lap_phieu_nhap&amp;id=<?= e($r['maNhomDP']) ?>"><?= e($r['maNhomDP']) ?></a><br><?= e($r['maPBN']) ?></td>
<td><?= e($r['maKho'].' / '.$r['maPYCN']) ?></td>
<td><?= e($r['maKHSX'].' / '.$r['maMH'].' / '.$r['maLo']) ?></td>
<td><?= e($r['slDieuPhoi']) ?></td>
<td><?= e($r['slDaNhap']) ?></td>
<td><?= e(bcsub($r['slDieuPhoi'], $r['slDaNhap'], 3)) ?></td>
</tr><?php
endforeach;
?></tbody>
</table>
</div>
</section>
