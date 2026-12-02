<?php
defined('ALPHAONE') || exit;
$nhomMenu = [];
foreach ($navigation as $maPage => $muc) {
    if ($phanQuyen->duocTruyCap($maPage, $taiKhoan['maVT'], $navigation)) {
        $nhomMenu[$muc['nhom']][$maPage] = $muc;
    }
}
// Mã riêng cho tùy chọn hiển thị, không dùng để xác thực.
$_SESSION['phamViMenu'] ??= bin2hex(random_bytes(8));
?>

<aside class="sidebar">
    <button class="mobile-menu-toggle" type="button" aria-expanded="false" aria-controls="menu-chuc-nang">Chức năng</button>
    <nav id="menu-chuc-nang" aria-label="Chức năng Alpha One">
        <a class="home-link <?= $page === 'trang_chu' ? 'active' : '' ?>" href="index.php?page=trang_chu">Trang chủ</a>

        <?php
foreach ($nhomMenu as $tenNhom => $cacMuc): ?>

        <details class="menu-group" data-nhom="<?= e($tenNhom) ?>" open>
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
<script>
(() => {
    const menu = document.currentScript.previousElementSibling;
    const nutMobile = menu.querySelector('.mobile-menu-toggle');
    const danhSach = menu.querySelector('nav');
    const nhom = Array.from(menu.querySelectorAll('.menu-group'));
    const khoa = 'alphaone.menu';
    const phamVi = <?= json_encode($_SESSION['phamViMenu']) ?>;
    let viTri = 0;
    let viTriMobile = 0;
    let dangKhoiPhuc = false;

    function doc() {
        try {
            return JSON.parse(sessionStorage.getItem(khoa));
        } catch {
            return null;
        }
    }

    function luu() {
        if (dangKhoiPhuc || doc()?.phamVi !== phamVi) return;
        if (menu.scrollHeight > menu.clientHeight) viTri = menu.scrollTop;
        if (danhSach.scrollHeight > danhSach.clientHeight) viTriMobile = danhSach.scrollTop;
        const dangMo = nhom.filter(muc => muc.open).map(muc => muc.dataset.nhom);
        try {
            sessionStorage.setItem(khoa, JSON.stringify({phamVi, viTri, viTriMobile, dangMo}));
        } catch {
            // Trình duyệt có thể không cho lưu sessionStorage.
        }
    }

    function khoiPhuc() {
        const trangThai = doc();
        if (trangThai?.phamVi !== phamVi || !Array.isArray(trangThai.dangMo)) return;
        dangKhoiPhuc = true;
        nhom.forEach(muc => { muc.open = trangThai.dangMo.includes(muc.dataset.nhom); });
        viTri = Math.max(0, Number(trangThai.viTri) || 0);
        viTriMobile = Math.max(0, Number(trangThai.viTriMobile) || 0);
        menu.scrollTop = viTri;
        dangKhoiPhuc = false;
    }

    if (doc()?.phamVi !== phamVi) {
        try {
            sessionStorage.setItem(khoa, JSON.stringify({phamVi, viTri, viTriMobile, dangMo: nhom.map(muc => muc.dataset.nhom)}));
        } catch {
            // Menu vẫn hoạt động bình thường khi không có bộ nhớ.
        }
    }
    khoiPhuc();
    nutMobile.addEventListener('click', () => {
        const dangMo = menu.classList.toggle('mobile-menu-open');
        nutMobile.setAttribute('aria-expanded', String(dangMo));
        if (dangMo) danhSach.scrollTop = viTriMobile;
    });
    menu.classList.add('mobile-menu-ready');
    menu.addEventListener('scroll', luu, {passive: true});
    danhSach.addEventListener('scroll', luu, {passive: true});
    menu.addEventListener('click', event => { if (event.target.closest('a')) luu(); });
    nhom.forEach(muc => muc.addEventListener('toggle', luu));
    window.addEventListener('pagehide', luu);
    window.addEventListener('pageshow', event => { if (event.persisted) khoiPhuc(); });
})();
</script>
<main id="noi-dung" class="content">
