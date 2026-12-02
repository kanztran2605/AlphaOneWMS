<?php
defined('ALPHAONE') || exit;
$p = $duLieu['phieu'];
$form = $duLieu['preview'] ?? ($duLieu['post'] ?? $_POST);
if (!$form && $p) $form = $p;
$phuongAn = [
    'SUA_CHUA_TAI_XU_LY' => 'Sửa chữa / tái xử lý',
    'TRA_NCC' => 'Trả nhà cung cấp (nguyên liệu)',
    'LOAI_BO' => 'Loại bỏ'
];
$duocNhap = !$p || ($p['trangThai'] === 'BAN_NHAP' && $p['maTKLap'] === $taiKhoan['maTK']);
?>

<div class="page-heading">
    <div><span class="eyebrow">KHO XỬ LÝ HÀNG LỖI</span>
        <h1>Lập phiếu xử lý hàng lỗi</h1>
    </div>
</div>

<?php foreach ($duLieu['loi'] as $error): ?>
<p class="notice error"><?= e($error) ?></p>
<?php endforeach;
?>

<?php if ($duLieu['message']): ?>
<p class="notice success"><?= e($duLieu['message']) ?></p>
<?php endif;
?>

<?php if (!$chiTietPhieu): ?>

<div class="form-tools"><a class="button" href="index.php?page=lap_yc_xu_ly_hang_loi&amp;form=1">Lập phiếu xử lý hàng lỗi</a>
</div>
<section class="panel">
    <h2>Các phiếu xử lý</h2>
    <?php
    $trangDanhSach = 'lap_yc_xu_ly_hang_loi';
    $dsPhieuHienThi = $duLieu['dsDeXuat'];
    $cacTrangThai = ['BAN_NHAP', 'CHO_DUYET', 'DA_DUYET', 'TU_CHOI'];
    $dangCho = ['CHO_DUYET'];
    $daXuLy = ['DA_DUYET', 'TU_CHOI'];
    include __DIR__.'/../dungChung/locTrangThaiPhieu.php';
    ?>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu</th>
                    <th>Hàng lỗi</th>
                    <th>Lý do</th>
                    <th>Phương án</th>
                    <th>Trạng thái phiếu</th>
                    <th>Trạng thái hàng lỗi</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($dsPhieuHienThi as $row): ?>

                <tr>
                    <td><a href="index.php?page=lap_yc_xu_ly_hang_loi&amp;id=<?= e($row['maPXL']) ?>"><?= e($row['maPXL']) ?></a>
                    </td>
                    <td><?= e($row['maMH'].' – '.$row['tenMH']) ?><br><small>Lô: <?= e($row['maLo']) ?></small></td>
                    <td><?= e($row['lyDo']) ?></td>
                    <td><?= e($phuongAn[$row['phuongAnDX']] ?? $row['phuongAnDX']) ?></td>
                    <td><?php hienThiTrangThai($row['trangThai']); ?></td>
                    <td><?php hienThiTrangThai($row['trangThaiHL']); ?></td>
                </tr>

                <?php endforeach;
?>

                <?php if (!$dsPhieuHienThi): ?>
                <tr>
                    <td colspan="6" class="empty">Không có phiếu phù hợp.</td>
                </tr>
                <?php endif;
?>

            </tbody>
        </table>
    </div>
</section>

<?php else: ?>

<?php if ($p): ?>

<section class="panel">
    <div class="section-heading">
        <h2>Phiếu <?= e($p['maPXL']) ?></h2><?php hienThiTrangThai($p['trangThai']); ?></div>
    <div class="info-grid">
        <div>Người lập<strong><?= e(tenTaiKhoanHienThi($p['maTKLap'])) ?></strong>
        </div>
        <div>Ngày lập<strong><?= e(dinhDangNgayGio($p['ngayLap'])) ?></strong>
        </div>
        <div>Hàng lỗi<strong><?= e($p['maMH'].' – '.$p['tenMH'].' - Lô '.$p['maLo']) ?></strong>
        </div>
        <div>Trạng thái hàng lỗi<strong><?php hienThiTrangThai($p['trangThaiHL']); ?></strong></div>
    </div>

    <?php if (!$duocNhap): ?>
    <p>Lý do: <?= e($p['lyDo']) ?></p>
    <p>Phương án đề xuất: <?= e($phuongAn[$p['phuongAnDX']] ?? $p['phuongAnDX']) ?></p>
    <?php endif;
?>

</section>

<?php endif;
?>

<?php if ($duocNhap): ?>

<section class="panel">
    <h2>Đề xuất xử lý tại KXL01</h2>
    <form method="post" action="index.php?page=lap_yc_xu_ly_hang_loi">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Bản ghi hàng lỗi<select name="maHL" required>
                <option value="">Chọn hàng lỗi đã nhập kho</option>

                <?php foreach ($duLieu['hangLoi'] as $h): ?>
                <option
                    value="<?= e($h['maHL']) ?>" <?= ($form['maHL'] ?? '') === $h['maHL'] ? 'selected' : '' ?>><?= e($h['maLo'].' - '.$h['tenMH'].' - '.dinhDangSoLuong($h['slLoi']).' '.$h['dvt'].' - '.$h['loaiLoi']) ?></option>
                <?php endforeach;
?>

            </select>
        </label>
        <label>Lý do<textarea name="lyDo" required maxlength="500"><?= e($form['lyDo'] ?? '') ?></textarea>
        </label>
        <label>Phương án<select name="phuongAnDX">
                <?php foreach ($phuongAn as $key=>$label): ?>
                <option value="<?= e($key) ?>" <?= ($form['phuongAnDX'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <div class="form-actions">
            <button
                class="button secondary"
                name="action"
                value="draft" formaction="index.php?page=lap_yc_xu_ly_hang_loi&amp;action=draft">Lưu nháp</button>
            <button class="button" formaction="index.php?page=lap_yc_xu_ly_hang_loi&amp;action=preview">Xem trước</button>
        </div>
    </form>
</section>

<?php endif;
?>

<?php if ($duLieu['preview']): ?>

<section class="panel">
    <h2>Xác nhận gửi duyệt</h2>
    <p><?= e($duLieu['preview']['maHL'].' - '.($phuongAn[$duLieu['preview']['phuongAnDX']] ?? '')) ?></p>
    <p><?= e($duLieu['preview']['lyDo']) ?></p>
    <form method="post" action="index.php?page=lap_yc_xu_ly_hang_loi&amp;action=submit">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

        <?php foreach ($duLieu['preview'] as $key=>$value): ?>
        <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
        <?php endforeach;
?>

        <div class="form-actions">
            <button class="button">Xác nhận gửi duyệt</button>
        </div>
    </form>
</section>

<?php endif;
endif;
?>

