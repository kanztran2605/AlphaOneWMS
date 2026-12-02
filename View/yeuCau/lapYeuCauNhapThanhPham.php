<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
?>

<div class="page-heading">
    <div><span class="eyebrow">BÀN GIAO SẢN XUẤT</span>
        <h1>Lập yêu cầu nhập thành phẩm</h1>
    </div>
</div>

<?php
if(!empty($duLieu['phieu'])) {
    include __DIR__.'/chiTietYCNhapTP.php';
}
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Nội dung sản xuất thuộc phạm vi phụ trách</h2>

    <?php
if(empty($duLieu['dsNoiDungTatCa'])): ?>
    <p class="notice info">Chưa có kế hoạch sản xuất phù hợp.</p>
    <?php
else: ?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>KHSX / đơn hàng</th>
                    <th>Thời gian</th>
                    <th>Sản phẩm / xưởng</th>
                    <th>Kế hoạch</th>
                    <th>Đã yêu cầu</th>
                    <th>Còn lại</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach($duLieu['dsNoiDungTatCa'] as $r): ?>
                <tr>
                    <td><a
                        href="index.php?page=yeu_cau_nhap_thanh_pham&amp;khsx=<?= e($r['maKHSX']) ?>"><?= e($r['maKHSX'].' / '.$r['maDH']) ?></a><br><?php hienThiTrangThai('SAN_SANG_SX'); ?>
                    </td>
                    <td><?= e($r['ngayBD'].' → '.$r['ngayHT']) ?></td>
                    <td><?= e($r['maMH'].' — '.$r['tenMH'].' / '.$r['maX']) ?></td>
                    <td><?= e(dinhDangSoLuong($r['slSX'])) ?></td>
                    <td><?= e(dinhDangSoLuong($r['daYC'])) ?></td>
                    <td><?= e(dinhDangSoLuong(bcsub($r['slSX'], $r['daYC'], 3))) ?></td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>

    <?php endif;
?>

</section>

<?php endif;
?>

<?php if ($chiTietPhieu && empty($duLieu['phieu'])): ?>

<section class="panel">
    <h2>Lập phiếu bàn giao thành phẩm</h2>

    <?php
$chon = $duLieu['khsxChon'] ?? '';
?>

    <h3>Chọn nội dung và lô của <?= e($chon) ?></h3>

    <?php
if(!$duLieu['dsNoiDung']): ?>
    <p class="notice warning">Kế hoạch không thuộc danh sách được phép. Chọn Quay lại để chọn kế hoạch khác.</p>
    <?php
endif;
?>

    <form method="post" action="index.php?page=yeu_cau_nhap_thanh_pham&amp;action=save">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div class="form-grid">
            <div>
                <label>Nội dung sản xuất<select name="maCTKHSX" required>
                        <option value="">Chọn nội dung</option>
                        <?php
foreach($duLieu['dsNoiDung'] as $r): ?>
                        <option
                            value="<?= e($r['maCTKHSX']) ?>" <?= giaTriDaNhap('maCTKHSX') === $r['maCTKHSX']?'selected':'' ?>><?= e($r['maCTKHSX'].' / '.$r['maKHSX'].' / '.$r['maMH'].' / '.$r['maX']) ?></option>
                        <?php
endforeach;
?>
                    </select>
                </label>
            </div>
            <div>
                <label>Lô thành phẩm<select name="maLo" required>
                        <option value="">Chọn lô đúng KHSX/sản phẩm</option>
                        <?php
foreach($duLieu['dsLo'] ?? [] as $l): ?>
                        <option
                            value="<?= e($l['maLo']) ?>" <?= giaTriDaNhap('maLo') === $l['maLo']?'selected':'' ?>><?= e($l['maLo'].' / '.$l['maKHSX'].' / '.$l['maMH'].' / dự kiến '.dinhDangSoLuong($l['slDuKien'] ?? '?')) ?></option>
                        <?php
endforeach;
?>
                    </select>
                </label>
            </div>
            <div>
                <label>Số lượng thực tế đã hoàn thành cần bàn giao<input
                    type="number"
                    name="slYC" min="1" step="1"
                    value="<?= e(giaTriDaNhap('slYC')) ?>" required>
                </label>
            </div>
        </div>
        <label class="checkbox-label">
            <input
                type="checkbox"
                name="xacNhanHoanThanh"
                value="1" required> Tôi xác nhận lượng bàn giao đã thực tế hoàn thành; không mặc định toàn bộ KHSX đã sản xuất xong.</label>
        <div
            class="form-actions"><a
            class="button secondary"
            href="index.php?page=yeu_cau_nhap_thanh_pham" onclick="return confirm('Hủy lập phiếu chưa lưu?')">Hủy / Chọn lại</a>
            <button class="button">Lập phiếu gửi QC</button>
        </div>
    </form>
</section>

<?php endif;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Phiếu yêu cầu theo phạm vi</h2>
    <table>
        <thead>
            <tr>
                <th>Phiếu</th>
                <th>KHSX / xưởng</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>

            <?php
foreach($duLieu['dsPhieu'] ?? [] as $r): ?>
            <tr>
                <td><a href="index.php?page=yeu_cau_nhap_thanh_pham&amp;id=<?= e($r['maPYCN']) ?>"><?= e($r['maPYCN']) ?></a>
                </td>
                <td><?= e($r['maKHSX'].' / '.$r['maX']) ?></td>
                <td><?php hienThiTrangThai($r['trangThai']); ?></td>
            </tr>
            <?php
endforeach;
?>
        </tbody>
    </table>
</section>

<?php endif;
?>

