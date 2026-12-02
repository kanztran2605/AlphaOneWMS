<?php
defined('ALPHAONE') || exit;
?>

<div class="page-heading">
    <div><span class="eyebrow">QUẢN TRỊ HỆ THỐNG</span>
        <h1>Quản lý tài khoản</h1>
    </div>
    <a class="button" href="index.php?page=quan_ly_tai_khoan&amp;action=add">Thêm tài khoản</a>
</div>

<?php
include __DIR__ . '/thongBaoM1.php';
?>

<section class="panel">
    <form method="get" action="index.php" class="search-form">
        <input type="hidden" name="page" value="quan_ly_tai_khoan">
        <input type="hidden" name="action" value="view">
        <div>
            <label for="tu_khoa">Mã hoặc tên đăng nhập</label>
            <input id="tu_khoa" name="tu_khoa" value="<?= e($duLieu['tuKhoa']) ?>" maxlength="80">
        </div>
        <button class="button" type="submit">Tìm kiếm</button>
    </form>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã TK</th>
                    <th>Tên đăng nhập</th>
                    <th>Tên hiển thị</th>
                    <th>Email / SĐT</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($duLieu['dsTaiKhoan'] as $tk): $idUrl = rawurlencode($tk['maTK']);
?>

                <tr>
                    <td><?= e($tk['maTK']) ?></td>
                    <td><?= e($tk['tenDN']) ?></td>
                    <td><?= e($tk['tenHienThi']) ?></td>
                    <td><?= e($tk['email']) ?><br><span class="muted"><?= e($tk['sdt']) ?></span>
                    </td>
                    <td><?= e($tk['tenVT'] ?? $tk['maVT']) ?></td>
                    <td><?php hienThiTrangThai($tk['trangThai'], $tk['trangThai'] === 'HOAT_DONG' ? 'Hoạt động' : 'Khóa'); ?>
                    </td>
                    <td class="row-actions">
                        <a href="index.php?page=quan_ly_tai_khoan&amp;action=edit&amp;id=<?= e($idUrl) ?>">Sửa</a>

                        <?php
if ($tk['maVT'] === 'NVQLK'): ?>
                        <a href="index.php?page=quan_ly_tai_khoan&amp;action=phan_cong_kho&amp;id=<?= e($idUrl) ?>">Phân công kho</a>
                        <?php
endif;
?>

                        <?php
if ($tk['maVT'] === 'QUAN_DOC'): ?>
                        <a href="index.php?page=quan_ly_tai_khoan&amp;action=phan_cong_xuong&amp;id=<?= e($idUrl) ?>">Phân công xưởng</a>
                        <?php
endif;
?>

                        <form
                            method="post"
                            action="index.php?page=quan_ly_tai_khoan&amp;action=<?= $tk['trangThai'] === 'HOAT_DONG' ? 'khoa' : 'mo_khoa' ?>&amp;id=<?= e($idUrl) ?>">
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <button class="text-button" type="submit"><?= $tk['trangThai'] === 'HOAT_DONG' ? 'Khóa' : 'Mở khóa' ?></button>
                        </form>
                    </td>
                </tr>

                <?php
endforeach;
?>

                <?php
if (!$duLieu['dsTaiKhoan']): ?>
                <tr>
                    <td colspan="7" class="empty">Không tìm thấy tài khoản phù hợp.</td>
                </tr>
                <?php
endif;
?>

            </tbody>
        </table>
    </div>
</section>
