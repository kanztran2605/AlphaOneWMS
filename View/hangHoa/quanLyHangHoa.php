<?php
defined('ALPHAONE') || exit;
?>

<div class="page-heading">
    <div><span class="eyebrow">DANH MỤC KHO</span>
        <h1>Quản lý hàng hóa</h1>
    </div>
    <a class="button" href="index.php?page=quan_ly_hang_hoa&amp;action=add">Thêm hàng hóa</a>
</div>

<?php if ($duLieu['thongBao'] !== ''): ?>
<p class="notice success"><?= e($duLieu['thongBao']) ?></p>
<?php endif;
?>

<?php foreach ($duLieu['loi'] as $loi): ?>
<p class="notice error" role="alert"><?= e($loi) ?></p>
<?php endforeach;
?>

<section class="panel">
    <h2>Danh sách hàng hóa</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã hàng</th>
                    <th>Tên hàng</th>
                    <th>Loại</th>
                    <th>ĐVT</th>
                    <th class="number-cell">Tồn tối thiểu</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>

                <?php if (!$duLieu['dsHangHoa']): ?>
                <tr>
                    <td colspan="7" class="empty">Chưa có hàng hóa.</td>
                </tr>

                <?php else: foreach ($duLieu['dsHangHoa'] as $hang): ?>
                <tr>
                    <td><span class="document-code"><?= e($hang['maMH']) ?></span>
                    </td>
                    <td><?= e($hang['tenMH']) ?></td>
                    <td><?= $hang['loaiHang']==='SAN_PHAM'?'Sản phẩm':'Nguyên liệu' ?></td>
                    <td><?= e($hang['dvt']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($hang['slTonToiThieu'])) ?></td>
                    <td><?php hienThiTrangThai($hang['trangThai'], $hang['trangThai']==='DANG_KINH_DOANH'?'Đang kinh doanh':'Ngừng kinh doanh'); ?></td>
                    <td><a
                        class="button secondary button-small"
                        href="index.php?page=quan_ly_hang_hoa&amp;action=edit&amp;id=<?= rawurlencode($hang['maMH']) ?>">Sửa</a>
                        <button type="button" class="button secondary button-small xoa-hang-hoa"
                            data-ma="<?= e($hang['maMH']) ?>" data-ten="<?= e($hang['tenMH']) ?>"
                            data-loai="<?= $hang['loaiHang'] === 'SAN_PHAM' ? 'Sản phẩm' : 'Nguyên liệu' ?>"
                            data-dvt="<?= e($hang['dvt']) ?>">Xóa</button>
                    </td>
                </tr>
                <?php endforeach;
endif;
?>
            </tbody>
        </table>
    </div>
</section>

<dialog id="xac-nhan-xoa-hang-hoa" class="panel">
    <h2>Xác nhận xóa hàng hóa</h2>
    <p>Mã hàng: <strong id="xoa-ma-hang"></strong></p>
    <p>Tên hàng: <strong id="xoa-ten-hang"></strong></p>
    <p>Loại: <span id="xoa-loai-hang"></span> - Đơn vị tính: <span id="xoa-dvt"></span></p>
    <p>Chỉ có thể xóa khi không còn tồn kho, giao dịch, lô hàng hoặc liên kết khác.</p>
    <form method="post" action="index.php?page=quan_ly_hang_hoa&amp;action=delete">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="maMH" id="xoa-maMH">
        <div class="form-actions">
            <button type="button" class="button secondary" id="huy-xoa-hang-hoa">Hủy</button>
            <button type="submit" class="button">Xóa</button>
        </div>
    </form>
</dialog>
<script>
var hopThoaiXoa = document.getElementById('xac-nhan-xoa-hang-hoa');
document.querySelectorAll('.xoa-hang-hoa').forEach(function (nut) {
    nut.addEventListener('click', function () {
        document.getElementById('xoa-ma-hang').textContent = nut.dataset.ma;
        document.getElementById('xoa-ten-hang').textContent = nut.dataset.ten;
        document.getElementById('xoa-loai-hang').textContent = nut.dataset.loai;
        document.getElementById('xoa-dvt').textContent = nut.dataset.dvt;
        document.getElementById('xoa-maMH').value = nut.dataset.ma;
        hopThoaiXoa.showModal();
    });
});
document.getElementById('huy-xoa-hang-hoa').addEventListener('click', function () {
    hopThoaiXoa.close();
});
</script>
