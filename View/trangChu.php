<?php
defined('ALPHAONE') || exit;
?>

<section class="welcome panel" aria-labelledby="welcome-title">
    <div class="welcome-copy">
        <span class="eyebrow">WELCOME</span>
        <h1 id="welcome-title">Chào Mừng Đến Với <span class="welcome-brand"><span>Alpha</span> <span>One</span></span>
        </h1>
        <p class="welcome-greeting">Xin chào <strong><?= e($taiKhoan['tenHienThi']) ?></strong>.<span>Chọn chức năng trong thanh điều hướng để bắt đầu.</span>
        </p>
    </div>
    <div class="welcome-visual">

        <?php
if (is_file(__DIR__ . '/../' . $cauHinh['welcome'])): ?>

        <img class="welcome-image" src="<?= e($cauHinh['welcome']) ?>" alt="Minh họa kho Alpha One" width="1536" height="1024">

        <?php
else: ?>

        <p class="notice warning">Chưa tìm thấy ảnh minh họa Trang chủ.</p>

        <?php
endif;
?>

    </div>
</section>
