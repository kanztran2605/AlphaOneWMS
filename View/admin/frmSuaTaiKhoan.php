<?php
defined('ALPHAONE') || exit;
?>

<h1>Sửa tài khoản</h1>

<?php
include __DIR__ . '/thongBaoM1.php';
?>

<section class="panel form-panel">

    <?php
include __DIR__ . '/formTaiKhoan.php';
?>

    <p class="muted help">Đổi vai trò không tự tạo phân công kho/xưởng. Trạng thái tài khoản được xử lý qua nút khóa/mở khóa.</p>
</section>
