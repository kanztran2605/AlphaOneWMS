<?php
defined('ALPHAONE') || exit;
?>

<h1>Phân công kho</h1>

<?php
include __DIR__ . '/thongBaoM1.php';
?>

<section class="panel form-panel">
    <p>Tài khoản: <strong><?= e($duLieu['form']['tenDN']) ?></strong> - Nhân viên quản lý kho</p>
    <form method="post" action="index.php?page=quan_ly_tai_khoan&amp;action=phan_cong_kho&amp;id=<?= e(rawurlencode($duLieu['form']['maTK'])) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <fieldset><legend>Kho được giao phụ trách</legend>

            <?php
foreach ($duLieu['dsKho'] as $kho): ?>

            <label class="checkbox-label">
                <input type="checkbox" name="phan_cong[]" value="<?= e($kho['maKho']) ?>"
                <?= in_array($kho['maKho'], $duLieu['daChon'], true) ? 'checked' : '' ?>
                <?= $kho['trangThai'] !== 'HOAT_DONG' ? 'disabled' : '' ?>>
                <?= e($kho['maKho'] . ' — ' . $kho['tenKho']) ?><?= $kho['trangThai'] !== 'HOAT_DONG' ? ' (Ngừng sử dụng)' : '' ?></label>

            <?php
endforeach;
?>

            <?php
if (!$duLieu['dsKho']): ?>
            <p class="muted">Chưa có kho để phân công.</p>
            <?php
endif;
?>

        </fieldset>
        <div class="form-actions"><a class="button secondary" href="index.php?page=quan_ly_tai_khoan">Về danh sách</a>
            <button class="button" type="submit">Lưu phân công</button>
        </div>
    </form>
</section>
