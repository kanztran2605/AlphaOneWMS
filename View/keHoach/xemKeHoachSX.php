<?php
defined('ALPHAONE') || exit;
$nhan = [
    'SAN_SANG_SX' => 'Sẵn sàng sản xuất',
    'CHO_BO_SUNG_NL' => 'Chờ bổ sung nguyên liệu',
    'HOAN_THANH' => 'Hoàn thành',
    'TU_CHOI' => 'Từ chối'
];
?>

<div class="page-heading">
    <div><span class="eyebrow">KẾ HOẠCH SẢN XUẤT</span>
        <h1>Kết quả xử lý kế hoạch</h1>
    </div>
</div>

<?php if (!$chiTietPhieu): ?>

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
if (!$duLieu['dsThongBao']): ?>
                <tr>
                    <td colspan="5" class="empty">Chưa có kết quả xử lý kế hoạch thuộc phạm vi của bạn.</td>
                </tr>
                <?php
endif;
?>

                <?php
foreach ($duLieu['dsThongBao'] as $dong): ?>
                <tr>
                    <td><a
                        href="index.php?page=xem_ke_hoach&amp;maKHSX=<?= e($dong['maKHSX']) ?>"><?= e($dong['maKHSX']) ?></a> / <?= e($dong['maDH']) ?></td>
                    <td><?= e($dong['ngayBD']) ?> → <?= e($dong['ngayHT']) ?></td>
                    <td><?php hienThiTrangThai($dong['trangThai']); ?>
                    </td>
                    <td><?= e($dong['tgXL']) ?></td>
                    <td><?= e($dong['trangThai'] === 'CHO_BO_SUNG_NL' ? 'Đã duyệt nhưng chưa đủ điều kiện xuất nguyên liệu; đơn bổ sung đã được tạo.'
: ($dong['trangThai'] === 'SAN_SANG_SX' ? 'Đã duyệt và đủ nguyên liệu tại thời điểm xử lý.'
: ($dong['trangThai'] === 'HOAN_THANH' ? 'Đã hoàn thành toàn bộ số lượng và các phiếu thành phẩm đã nhập kho.' : $dong['lyDoTC']))) ?></td>
                </tr>
                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php if($duLieu['keHoach']): ?>

<section class="panel">
    <h2>Nội dung <?= e($duLieu['keHoach']['maKHSX']) ?></h2>
    <table>
        <thead>
            <tr>
                <th>Nội dung</th>
                <th>Thành phẩm</th>
                <th>Số sản xuất</th>
                <th>Xưởng</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($duLieu['noiDung'] as $d): ?>
            <tr>
                <td><?= e($d['maCTKHSX']) ?></td>
                <td><?= e($d['maMH'].' - '.$d['tenMH']) ?></td>
                <td><?= e(dinhDangSoLuong($d['slSX']).' '.$d['dvt']) ?></td>
                <td><?= e($d['maX'].' - '.$d['tenX']) ?></td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>
    <h3>Nguyên liệu theo định mức của nội dung được phép xem</h3>
    <table>
        <thead>
            <tr>
                <th>Nội dung</th>
                <th>Nguyên liệu</th>
                <th>Định mức / sản phẩm</th>
                <th>Tổng cần</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($duLieu['dinhMuc'] as $d): ?>
            <tr>
                <td><?= e($d['maCTKHSX']) ?></td>
                <td><?= e($d['maMHNL'].' - '.$d['tenMH']) ?></td>
                <td><?= e(dinhDangSoLuong($d['slCan'])) ?></td>
                <td><?= e(dinhDangSoLuong($d['slCanSX']).' '.$d['dvt']) ?></td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>
</section>

<?php endif;
?>

