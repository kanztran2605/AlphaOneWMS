<?php
defined('ALPHAONE') || exit;
?>

<section class="login-panel panel">
    <span class="eyebrow">ALPHA ONE</span>
    <h1>Đăng nhập</h1>
    <p class="muted">Sử dụng tài khoản được quản trị viên cấp.</p>

    <?php
if ($loi !== ''): ?>
    <p class="notice error" role="alert"><?= e($loi) ?></p>
    <?php
endif;
?>

    <form action="index.php?page=login" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label for="tenDN">Tên đăng nhập</label>
        <input id="tenDN" name="tenDN" value="<?= e($tenDN) ?>" maxlength="80" autocomplete="username" required autofocus>
        <label for="matKhau">Mật khẩu</label>
        <input id="matKhau" name="matKhau" type="password" autocomplete="current-password" required>
        <button class="button full-width" type="submit">Đăng nhập</button>
    </form>
    <p class="muted help">Liên hệ Admin nếu tài khoản bị khóa hoặc chưa được cấp quyền.</p>
</section>
