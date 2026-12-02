<?php
defined('ALPHAONE') || exit;
?>

<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($tieuDe) ?> | Alpha One</title>
        <link rel="icon" href="<?= e($cauHinh['favicon']) ?>">
        <link rel="stylesheet" href="style/style.css?v=<?= e((string)filemtime(__DIR__ . '/../style/style.css')) ?>">
        <link rel="stylesheet" href="style/responsive.css?v=<?= e((string)filemtime(__DIR__.'/../style/responsive.css')) ?>">
    </head>
    <body class="<?= $taiKhoan ? 'da-dang-nhap' : 'chua-dang-nhap' ?>">
        <a class="skip-link" href="#noi-dung">Đến nội dung chính</a>
        <header class="header">
            <a class="brand" href="index.php">

                <?php
if (is_file(__DIR__ . '/../' . $cauHinh['logo'])): ?>

                <img src="<?= e($cauHinh['logo']) ?>" alt="Alpha One" width="180" height="60">

                <?php
else: ?>
                <strong>ALPHA ONE</strong>
                <?php
endif;
?>

                <span>Hệ Thống Quản Lý Kho Alpha One</span>
            </a>

            <?php
if ($taiKhoan):
// Mã tài khoản đã xác thực; chỉ nhận tên file an toàn, có avatar dự phòng.
$maAvatar = strtolower($taiKhoan['maTK']);
$avatar = 'image/avatar/nguoi-dung.svg';
if (preg_match('/^[a-z0-9_]{1,20}$/D', $maAvatar) && is_file(__DIR__ . '/../image/avatar/' . $maAvatar . '.svg')) {
    $avatar = 'image/avatar/' . $maAvatar . '.svg';
}
?>

            <div class="header-user">
                <img class="user-avatar" src="<?= e($avatar) ?>" alt="" width="48" height="48">
                <div class="user-identity"><strong><?= e($taiKhoan['tenHienThi']) ?></strong><small><?= e($taiKhoan['tenVT']) ?></small>
                </div>
                <form method="post" action="index.php?page=logout">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <button class="button secondary" type="submit">Đăng xuất</button>
                </form>
            </div>

            <?php
endif;
?>

        </header>
        <div class="app-layout">

            <?php
if (!$taiKhoan): ?>
            <main id="noi-dung" class="content login-content">
                <?php
endif;
?>

