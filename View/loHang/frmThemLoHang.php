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
    <p class="notice info">Chọn KHSX trước. Hệ thống tự xác định mã lô, sản phẩm, lượng còn lại và kho thành phẩm dự kiến. Tạo lô không làm tăng tồn kho.</p>
    <form method="post" action="index.php?page=quan_ly_lo_hang&amp;action=save">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div class="form-grid">
            <div>
                <label>KHSX nguồn<select id="nguon-khsx" name="nguonKHSX" required>
                        <option value="">Chọn kế hoạch sản xuất</option>
                        <?php foreach($duLieu['dsKH']??[] as $k): ?>
                        <option
                            value="<?= e($k['nguon']) ?>"
                            data-ma-lo="<?= e($k['maLoDeXuat']) ?>"
                            data-hang="<?= e($k['maMH'].' — '.$k['tenMH'].' ('.$k['dvt'].')') ?>"
                            data-so-luong="<?= e(dinhDangSoLuong($k['slConLai'])) ?>"
                            data-kho="<?= e($k['maKho'].' — '.$k['tenKho']) ?>"><?= e($k['maKHSX'].' — '.$k['maMH'].' — còn '.dinhDangSoLuong($k['slConLai'])) ?></option>
                        <?php endforeach;
?>
                    </select>
                </label>
            </div>
            <div>
                <label>Mã lô<input id="ma-lo-tu-dong" placeholder="Vui lòng chọn KHSX" readonly>
                </label>
            </div>
            <div>
                <label>Hàng hóa<input id="hang-tu-khsx" placeholder="Vui lòng chọn KHSX" readonly>
                </label>
            </div>
            <div>
                <label>Lượng khai báo dự kiến<input id="so-luong-tu-khsx" placeholder="Vui lòng chọn KHSX" readonly>
                </label>
            </div>
            <div>
                <label>Kho thành phẩm dự kiến<input id="kho-tu-khsx" placeholder="Vui lòng chọn KHSX" readonly>
                </label>
            </div>
            <div>
                <label>Ngày khai báo<input value="<?= e(date('d/m/Y')) ?>" readonly>
                </label>
            </div>
        </div>
        <p class="help">Trạng thái khi tạo: <strong>Đang lưu kho</strong>. Tồn kho chỉ tăng sau khi NVQLK xác nhận phiếu nhập.</p>
        <div class="form-actions"><a class="button secondary" href="index.php?page=quan_ly_lo_hang">Hủy</a>
            <button class="button">Lưu khai báo lô</button>
        </div>
    </form>
</section>
<script>
function hienThiLoTheoKeHoach() {
    var nguon = document.getElementById('nguon-khsx');
    var keHoach = nguon.options[nguon.selectedIndex];
    document.getElementById('ma-lo-tu-dong').value = keHoach.dataset.maLo || '';
    document.getElementById('hang-tu-khsx').value = keHoach.dataset.hang || '';
    document.getElementById('so-luong-tu-khsx').value = keHoach.dataset.soLuong || '';
    document.getElementById('kho-tu-khsx').value = keHoach.dataset.kho || '';
}
document.getElementById('nguon-khsx').addEventListener('change', hienThiLoTheoKeHoach);
hienThiLoTheoKeHoach();
</script>

<section class="panel">
    <h2>Khai báo lô nguyên liệu từ nhà cung cấp</h2>
    <form method="post" action="index.php?page=quan_ly_lo_hang&amp;action=save_raw">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Nguyên liệu<select name="maMH" required>
                <?php foreach($duLieu['dsNguyenLieu'] as $n): ?>
                <option value="<?= e($n['maMH']) ?>"><?= e($n['maMH'].' - '.$n['tenMH'].' ('.$n['dvt'].')') ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Lượng khai báo<input name="soLuong" inputmode="decimal" required>
        </label>
        <label>Ghi chú<textarea name="ghiChu" maxlength="500"></textarea></label>
        <div class="form-actions">
            <button class="button">Lưu khai báo lô nguyên liệu</button>
        </div>
    </form>
</section>

