<?php
defined('ALPHAONE') || exit;
// M2 chỉ gửi kết quả duyệt trong ứng dụng; các thao tác sản xuất thuộc lượt sau.
$nhan = ['SAN_SANG_SX' => 'Sẵn sàng sản xuất', 'CHO_BO_SUNG_NL' => 'Chờ bổ sung nguyên liệu', 'TU_CHOI' => 'Từ chối'];
?>
<div class="page-heading">
<div><span class="eyebrow">KẾ HOẠCH SẢN XUẤT</span>
<h1>Kết quả xử lý kế hoạch</h1>
</div>
</div>
<section class="panel">
    <h2>Thông báo quyết định từ Giám đốc/Admin</h2>
    <p class="muted">Quản đốc chỉ nhận kết quả kế hoạch có xưởng thuộc phân công của mình. Tải lại trang để cập nhật.</p>
    <div class="table-scroll">
<table>
<thead>
<tr>
<th>Kế hoạch / đơn hàng</th>
<th>Thời gian SX</th>
<th>Kết quả</th>
<th>Thời gian xử lý</th>
<th>Nội dung</th>
</tr>
</thead>
<tbody>
    <?php
if (!$duLieu['dsThongBao']): ?><tr>
<td colspan="5" class="empty">Chưa có kết quả xử lý kế hoạch thuộc phạm vi của bạn.</td>
</tr><?php
endif;
?>
    <?php
foreach ($duLieu['dsThongBao'] as $dong): ?><tr>
        <td><?= e($dong['maKHSX']) ?> / <?= e($dong['maDH']) ?></td>
<td><?= e($dong['ngayBD']) ?> → <?= e($dong['ngayHT']) ?></td>
        <td><span class="badge"><?= e($nhan[$dong['trangThai']] ?? $dong['trangThai']) ?></span>
</td>
<td><?= e($dong['tgXL']) ?></td>
        <td><?= e($dong['trangThai'] === 'CHO_BO_SUNG_NL' ? 'Đã duyệt nhưng chưa đủ điều kiện xuất nguyên liệu; đơn bổ sung đã được tạo.'
: ($dong['trangThai'] === 'SAN_SANG_SX' ? 'Đã duyệt và đủ nguyên liệu tại thời điểm xử lý.' : $dong['lyDoTC'])) ?></td>
    </tr><?php
endforeach;
?>
    </tbody>
</table>
</div>
</section>
