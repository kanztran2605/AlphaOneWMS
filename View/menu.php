<?php
defined('ALPHAONE') || exit;
$nhomMenu = [];
foreach ($navigation as $maPage => $muc) {
    if ($phanQuyen->duocTruyCap($maPage, $taiKhoan['maVT'], $navigation)) {
        $nhomMenu[$muc['nhom']][$maPage] = $muc;
    }
}
?>
<aside class="sidebar">
    <nav aria-label="Chức năng Alpha One">
        <a class="home-link <?= $page === 'trang_chu' ? 'active' : '' ?>" href="index.php?page=trang_chu">Trang chủ</a>
        <?php
foreach ($nhomMenu as $tenNhom => $cacMuc): ?>
        <details class="menu-group" open>
            <summary><?= e($tenNhom) ?></summary>
            <?php
foreach ($cacMuc as $maPage => $muc): ?>
            <a class="menu-link <?= $page === $maPage ? 'active' : '' ?>"
               <?= $page === $maPage ? 'aria-current="page"' : '' ?>
               href="index.php?page=<?= e($maPage) ?>&amp;action=view"><?= e($muc['ten']) ?></a>
            <?php
endforeach;
?>
        </details>
        <?php
endforeach;
?>
    </nav>
</aside>
<main id="noi-dung" class="content">
