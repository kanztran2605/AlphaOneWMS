<?php
defined('ALPHAONE') || exit;
$form = $duLieu['form'];
?>

<form
    method="post"
    action="index.php?page=quan_ly_tai_khoan&amp;action=<?= e($action) ?><?= $action === 'edit' ? '&amp;id=' . e(rawurlencode($form['maTK'])) : '' ?>">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <div class="form-grid">
        <div>
            <label for="maTK">Mã tài khoản</label>
            <input id="maTK" name="maTK" value="<?= e($form['maTK']) ?>" maxlength="20" required <?= $action === 'edit' ? 'readonly' : '' ?>>
        </div>
        <div>
            <label for="tenDN">Tên đăng nhập</label>
            <input id="tenDN" name="tenDN" value="<?= e($form['tenDN']) ?>" maxlength="80" autocomplete="off" required>
        </div>
        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($form['email']) ?>" maxlength="150">
        </div>
        <div>
            <label for="sdt">Số điện thoại</label>
            <input id="sdt" name="sdt" type="tel" value="<?= e($form['sdt']) ?>" maxlength="20">
        </div>
        <div>
            <label for="matKhau"><?= $action === 'edit' ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu' ?></label>
            <input id="matKhau"
                name="matKhau"
                type="password" autocomplete="new-password" minlength="8" maxlength="72" <?= $action === 'add' ? 'required' : '' ?>>
        </div>
        <div>
            <label for="maVT">Vai trò</label>
            <select id="maVT" name="maVT" required>
                <option value="">Chọn vai trò</option>

                <?php
foreach ($duLieu['dsVaiTro'] as $vt): ?>

                <option
                    value="<?= e($vt['maVT']) ?>" <?= $form['maVT'] === $vt['maVT'] ? 'selected' : '' ?> <?= $vt['trangThai'] !== 'HOAT_DONG' ? 'disabled' : '' ?>><?= e($vt['tenVT']) ?><?= $vt['trangThai'] !== 'HOAT_DONG' ? ' (Ngừng sử dụng)' : '' ?></option>

                <?php
endforeach;
?>

            </select>
        </div>
    </div>
    <div class="form-actions"><a class="button secondary" href="index.php?page=quan_ly_tai_khoan">Về danh sách</a>
        <button class="button" type="submit">Lưu tài khoản</button>
    </div>
</form>
