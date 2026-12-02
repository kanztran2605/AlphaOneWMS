<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
$boLoc = $duLieu['boLoc'] ?? [];
// Danh sách tham số cố định, không nhận URL quay lại tùy ý từ request.
$thamSoTimKiem = [];
foreach (['tu_khoa' => 'tuKhoa', 'trang_thai' => 'trangThai', 'ma_lo' => 'maLo', 'ma_hang' => 'maMH',
    'ma_kho' => 'maKho', 'tu_ngay' => 'tuNgay', 'den_ngay' => 'denNgay'] as $ten => $cot) {
    $thamSoTimKiem[$ten] = $boLoc[$cot] ?? '';
}
$urlDanhSach = 'index.php?' . http_build_query(['page' => 'quan_ly_lo_hang'] + $thamSoTimKiem);
?>

<div class="page-heading">
    <div><span class="eyebrow">THÔNG TIN NHẬN DẠNG</span>
        <h1>Quản lý lô hàng</h1>
    </div><a class="button" href="index.php?page=quan_ly_lo_hang&amp;action=add">Thêm lô hàng</a>
</div>

<section class="panel">
    <h2>Tìm lô hàng</h2>
    <form method="get" action="index.php" class="form-grid">
        <input type="hidden" name="page" value="quan_ly_lo_hang">
        <label>Từ khóa<input name="tu_khoa" value="<?= e($boLoc['tuKhoa'] ?? '') ?>" maxlength="150"></label>
        <label>Mã lô<input name="ma_lo" value="<?= e($boLoc['maLo'] ?? '') ?>" maxlength="20"></label>
        <label>Mã hàng<input name="ma_hang" value="<?= e($boLoc['maMH'] ?? '') ?>" maxlength="20"></label>
        <label>Mã kho (dự kiến/đã nhập)<input name="ma_kho" value="<?= e($boLoc['maKho'] ?? '') ?>" maxlength="20"></label>
        <label>Ngày nhập từ<input type="date" name="tu_ngay" value="<?= e($boLoc['tuNgay'] ?? '') ?>"></label>
        <label>Ngày nhập đến<input type="date" name="den_ngay" value="<?= e($boLoc['denNgay'] ?? '') ?>"></label>
        <label>Trạng thái<select name="trang_thai">
            <option value="">Tất cả</option>
            <option value="DANG_LUU_KHO" <?= ($boLoc['trangThai'] ?? '') === 'DANG_LUU_KHO' ? 'selected' : '' ?>>Đang lưu kho</option>
            <option value="DA_XUAT_HET" <?= ($boLoc['trangThai'] ?? '') === 'DA_XUAT_HET' ? 'selected' : '' ?>>Đã xuất hết</option>
        </select></label>
        <div class="form-actions form-span-2">
            <a class="button secondary" href="index.php?page=quan_ly_lo_hang">Bỏ lọc</a>
            <button class="button" type="submit">Tìm kiếm</button>
        </div>
    </form>
    <p class="muted">Khoảng ngày lọc theo phiếu nhập đã xác nhận. Bỏ trống khoảng ngày để xem cả lô chưa nhập kho.</p>
</section>

<?php if (!empty($duLieu['loXoa'])):
    $loXoa = $duLieu['loXoa'];
    $lyDoChanXoa = $loXoa['lyDoChanXoa'] ?? 'Chưa xác minh điều kiện xóa lô hàng.';
?>
<section class="panel">
    <h2>Thông tin lô cần xóa: <?= e($loXoa['maLo']) ?></h2>
    <p>Hàng hóa: <?= e($loXoa['maMH'] . ' — ' . $loXoa['tenMH']) ?></p>
    <p>Đơn vị tính: <?= e($loXoa['dvt']) ?> - Trạng thái: <?php hienThiTrangThai($loXoa['trangThai']); ?></p>
    <p>Ngày khai báo: <?= e($loXoa['ngayKhaiBao'] ?? '—') ?> - Ngày nhập đầu tiên: <?= e($loXoa['ngayNhapDauTien'] ?? 'Chưa ghi nhận nhập kho') ?></p>
    <p>Lượng dự kiến: <?= $loXoa['slDuKien'] !== null ? e(dinhDangSoLuong($loXoa['slDuKien'])) : '—' ?></p>
    <p>Kho dự kiến: <?= e($loXoa['maKhoDuKien'] ?? 'Chưa phân kho') ?> — <?= e($loXoa['tenKhoDuKien'] ?? '—') ?></p>
    <p>Kho đã nhập: <?= e($loXoa['khoDaNhap'] ?? 'Chưa nhập kho') ?></p>
    <?php if ($lyDoChanXoa !== ''): ?>
    <p class="notice error" role="alert"><?= e($lyDoChanXoa) ?></p>
    <?php endif; ?>
    <div class="form-actions">
        <a class="button secondary" href="<?= e($urlDanhSach) ?>">Quay lại danh sách</a>
        <?php if ($lyDoChanXoa === ''): ?>
        <button class="button" type="button" id="mo-xac-nhan-xoa-lo">Xóa lô hàng</button>
        <?php else: ?>
        <button class="button secondary" type="button" disabled>Không thể xóa</button>
        <?php endif; ?>
    </div>
</section>
<?php if ($lyDoChanXoa === ''): ?>
<dialog id="xac-nhan-xoa-lo" class="panel">
    <h2>Xác nhận xóa lô hàng</h2>
    <p>Lô: <strong><?= e($loXoa['maLo']) ?></strong></p>
    <p>Hàng hóa: <?= e($loXoa['maMH'] . ' — ' . $loXoa['tenMH']) ?></p>
    <p>Hệ thống sẽ kiểm tra lại điều kiện trước khi xóa. Chỉ thông tin lô được xóa.</p>
    <form method="post" action="<?= e('index.php?' . http_build_query(['page' => 'quan_ly_lo_hang', 'action' => 'delete'] + $thamSoTimKiem)) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="maLo" value="<?= e($loXoa['maLo']) ?>">
        <div class="form-actions">
            <button type="button" class="button secondary" id="huy-xoa-lo">Hủy</button>
            <button type="submit" class="button">Xóa</button>
        </div>
    </form>
</dialog>
<script>
var xacNhanXoaLo = document.getElementById('xac-nhan-xoa-lo');
document.getElementById('mo-xac-nhan-xoa-lo').addEventListener('click', function () {
    xacNhanXoaLo.showModal();
});
document.getElementById('huy-xoa-lo').addEventListener('click', function () {
    xacNhanXoaLo.close();
});
</script>
<?php endif; ?>
<?php endif; ?>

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
                    <th>Kho đã nhập</th>
                    <th>Ngày nhập đầu tiên</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>

                <?php if (empty($duLieu['dsLo'])): ?>
                <tr>
                    <td colspan="10" class="empty">Không tìm thấy lô hàng phù hợp với tiêu chí tìm kiếm.</td>
                </tr>
                <?php else: foreach($duLieu['dsLo'] as $l): ?>
                <tr>
                    <td><?= e($l['maLo']) ?></td>
                    <td><?= e($l['maMH'].' — '.$l['tenMH']) ?></td>
                    <td><?= e($l['maKHSX'] ?? '—') ?></td>
                    <td><?= e($l['ngayKhaiBao'] ?? '—') ?></td>
                    <td><?= $l['slDuKien'] !== null ? e(dinhDangSoLuong($l['slDuKien'])) : '—' ?></td>
                    <td><?= e($l['maKhoDuKien'] ?? '—') ?> — <?= e($l['tenKhoDuKien'] ?? '—') ?></td>
                    <td><?= e($l['khoDaNhap'] ?? 'Chưa nhập kho') ?></td>
                    <td><?= e($l['ngayNhapDauTien'] ?? 'Chưa nhập kho') ?></td>
                    <td><?php hienThiTrangThai($l['trangThai']); ?></td>
                    <td><a
                        class="button secondary button-small"
                        href="index.php?page=quan_ly_lo_hang&amp;action=edit&amp;id=<?= rawurlencode($l['maLo']) ?>">Sửa</a>
                        <a class="button secondary button-small"
                            href="<?= e('index.php?' . http_build_query(['page' => 'quan_ly_lo_hang', 'action' => 'confirm_delete', 'id' => $l['maLo']] + $thamSoTimKiem)) ?>">Xem để xóa</a>
                    </td>
                </tr>
                <?php endforeach;
endif;
?>

            </tbody>
        </table>
    </div>
</section>
