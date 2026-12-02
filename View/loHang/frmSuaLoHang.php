<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
$sua = ($duLieu['cheDo'] ?? 'add') === 'edit';
$loSua = $duLieu['chiTietLo'] ?? null;
?>

<div class="page-heading">
    <div><span class="eyebrow">THÔNG TIN NHẬN DẠNG</span>
        <h1><?= $sua?'Sửa lô hàng':'Thêm lô thành phẩm' ?></h1>
    </div><a class="button secondary" href="index.php?page=quan_ly_lo_hang">Quay lại danh sách</a>
</div>

<section class="panel">
    <p class="notice info">Mã lô, hàng hóa, KHSX và lượng dự kiến là dữ liệu nguồn nên không thay đổi tại đây.</p>
    <form method="post" action="index.php?page=quan_ly_lo_hang&amp;action=update" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="maLo" value="<?= e($loSua['maLo']) ?>">
        <div>
            <label>Ngày sản xuất<input type="date" name="ngaySX" value="<?= e($loSua['ngaySX']??'') ?>">
            </label>
        </div>
        <div>
            <label>Hạn sử dụng<input type="date" name="hsd" value="<?= e($loSua['hsd']??'') ?>">
            </label>
        </div>
        <div>
            <label>Trạng thái<select name="trangThai">
                    <option value="DANG_LUU_KHO" <?= $loSua['trangThai']==='DANG_LUU_KHO'?'selected':'' ?>>Đang lưu kho</option>
                    <option value="DA_XUAT_HET" <?= $loSua['trangThai']==='DA_XUAT_HET'?'selected':'' ?>>Đã xuất hết</option>
                </select>
            </label>
        </div>
        <div class="form-span-2">
            <label>Ghi chú<textarea name="ghiChu" maxlength="500"><?= e($loSua['ghiChu']??'') ?></textarea>
            </label>
        </div>
        <div class="form-actions form-span-2"><a class="button secondary" href="index.php?page=quan_ly_lo_hang">Hủy</a>
            <button class="button">Lưu thay đổi</button>
        </div>
    </form>
</section>
