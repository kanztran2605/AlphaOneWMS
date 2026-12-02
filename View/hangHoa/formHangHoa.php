<?php
defined('ALPHAONE') || exit;
$sua = ($duLieu['cheDo'] ?? 'add') === 'edit';
$form = $duLieu['post'] ? : ($duLieu['chiTiet'] ?? []);
?>

<div class="page-heading">
    <div><span class="eyebrow">DANH MỤC KHO</span>
        <h1><?= $sua ? 'Sửa hàng hóa' : 'Thêm hàng hóa' ?></h1>
    </div><a class="button secondary" href="index.php?page=quan_ly_hang_hoa">Quay lại danh sách</a>
</div>

<?php foreach ($duLieu['loi'] as $loi): ?>
<p class="notice error" role="alert"><?= e($loi) ?></p>
<?php endforeach;
?>

<section class="panel">
    <form method="post" action="index.php?page=quan_ly_hang_hoa&amp;action=<?= $sua ? 'update' : 'save' ?>" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div>
            <label>Mã hàng hóa<input name="maMH" maxlength="20" value="<?= e($form['maMH'] ?? '') ?>" <?= $sua?'readonly':'' ?> required>
            </label>
        </div>
        <div>
            <label>Tên hàng hóa<input name="tenMH" maxlength="150" value="<?= e($form['tenMH'] ?? '') ?>" required>
            </label>
        </div>
        <div>
            <label>Loại hàng hóa<select id="loai-hang-form" name="loaiHang" <?= $sua?'disabled':'' ?> required>
                    <option value="SAN_PHAM" <?= ($form['loaiHang'] ?? '')==='SAN_PHAM'?'selected':'' ?>>Sản phẩm</option>
                    <option value="NGUYEN_LIEU" <?= ($form['loaiHang'] ?? '')==='NGUYEN_LIEU'?'selected':'' ?>>Nguyên liệu</option>
                </select>
            </label>
            <?php if ($sua): ?>
            <input type="hidden" name="loaiHang" value="<?= e($form['loaiHang']) ?>">
            <?php endif;
?>
        </div>
        <div>
            <label>Đơn vị tính<input name="dvt" maxlength="30" value="<?= e($form['dvt'] ?? '') ?>" required>
            </label>
        </div>
        <div>
            <label>Tồn tối thiểu<input name="slTonToiThieu" inputmode="decimal" value="<?= e($form['slTonToiThieu'] ?? '0') ?>" required>
            </label>
        </div>
        <div>
            <label>Trạng thái<select name="trangThai">
                    <option
                        value="DANG_KINH_DOANH" <?= ($form['trangThai'] ?? 'DANG_KINH_DOANH')==='DANG_KINH_DOANH'?'selected':'' ?>>Đang kinh doanh</option>
                    <option value="NGUNG_KINH_DOANH" <?= ($form['trangThai'] ?? '')==='NGUNG_KINH_DOANH'?'selected':'' ?>>Ngừng kinh doanh</option>
                </select>
            </label>
        </div>
        <div class="form-span-2">
            <label>Mô tả<textarea name="moTa" maxlength="500"><?= e($form['moTa'] ?? '') ?></textarea>
            </label>
        </div>

        <?php foreach (['kieuVo'=>'Kiểu vỏ','loaiDau'=>'Loại đầu','loaiMuc'=>'Loại mực','coChe'=>'Cơ chế','loaiRuot'=>'Loại ruột','mau'=>'Màu'] as $ten=>$nhan): ?>
        <div class="product-field">
            <label><?= e($nhan) ?><input name="<?= e($ten) ?>" maxlength="80" value="<?= e($form[$ten] ?? '') ?>">
            </label>
        </div>
        <?php endforeach;
?>

        <div class="form-actions form-span-2"><a class="button secondary" href="index.php?page=quan_ly_hang_hoa">Hủy</a>
            <button class="button"><?= $sua ? 'Lưu thay đổi' : 'Thêm hàng hóa' ?></button>
        </div>
    </form>
</section>
<script>
function hienThiTruongSanPham() {
    var loaiHang = document.getElementById('loai-hang-form');
    var cacTruong = document.querySelectorAll('.product-field');
    for (var i = 0; i < cacTruong.length; i++) {
        cacTruong[i].hidden = loaiHang.value !== 'SAN_PHAM';
    }
}
document.getElementById('loai-hang-form').addEventListener('change', hienThiTruongSanPham);
hienThiTruongSanPham();
</script>
