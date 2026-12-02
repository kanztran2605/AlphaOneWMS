<?php
defined('ALPHAONE') || exit;
?>

<h1>Phân công xưởng</h1>

<?php
include __DIR__ . '/thongBaoM1.php';
?>

<section class="panel form-panel">
    <p>Tài khoản: <strong><?= e($duLieu['form']['tenDN']) ?></strong> - Quản đốc</p>
    <form method="post" action="index.php?page=quan_ly_tai_khoan&amp;action=phan_cong_xuong&amp;id=<?= e(rawurlencode($duLieu['form']['maTK'])) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <fieldset><legend>Xưởng được giao phụ trách</legend>

            <?php
foreach ($duLieu['dsXuong'] as $xuong): ?>

            <label class="checkbox-label">
                <input type="checkbox" name="phan_cong[]" value="<?= e($xuong['maX']) ?>"
                <?= in_array($xuong['maX'], $duLieu['daChon'], true) ? 'checked' : '' ?>
                <?= $xuong['trangThai'] !== 'HOAT_DONG' ? 'disabled' : '' ?>>
                <?= e($xuong['maX'] . ' — ' . $xuong['tenX']) ?><?= $xuong['trangThai'] !== 'HOAT_DONG' ? ' (Ngừng sử dụng)' : '' ?></label>

            <?php
endforeach;
?>

            <?php
if (!$duLieu['dsXuong']): ?>
            <p class="muted">Chưa có xưởng để phân công.</p>
            <?php
endif;
?>

        </fieldset>
        <div class="form-actions"><a class="button secondary" href="index.php?page=quan_ly_tai_khoan">Về danh sách</a>
            <button class="button" type="submit">Lưu phân công</button>
        </div>
    </form>
</section>
