<?php
defined('ALPHAONE') || exit;
$p = $duLieu['phieu'];
$phuongAn = [
    'SUA_CHUA_TAI_XU_LY' => 'Sửa chữa / tái xử lý',
    'TRA_NCC' => 'Trả nhà cung cấp',
    'LOAI_BO' => 'Loại bỏ',
    'KHAC' => 'Khác'
];
?>

<div class="page-heading">
    <h1>Xử lý yêu cầu xử lý hàng lỗi</h1>
</div>

<?php foreach($duLieu['loi'] as $e): ?>
<p class="notice error"><?= e($e) ?></p>
<?php endforeach;
?>

<?php if($duLieu['message']): ?>
<p class="notice success"><?= e($duLieu['message']) ?></p>
<?php endif;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Phiếu xử lý hàng lỗi</h2>
    <?php
    $trangDanhSach = 'xu_ly_hang_loi';
    $dsPhieuHienThi = $duLieu['dsPhieu'];
    $cacTrangThai = ['CHO_DUYET', 'DA_DUYET', 'TU_CHOI'];
    if ($taiKhoan['maVT'] === 'ADMIN') array_unshift($cacTrangThai, 'BAN_NHAP');
    $dangCho = ['CHO_DUYET'];
    $daXuLy = ['DA_DUYET', 'TU_CHOI'];
    include __DIR__.'/../dungChung/locTrangThaiPhieu.php';
    ?>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu / ngày</th>
                    <th>Hàng hóa / lô</th>
                    <th>Số lỗi</th>
                    <th>Người lập</th>
                    <th>Trạng thái phiếu</th>
                    <th>Trạng thái hàng lỗi</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach($dsPhieuHienThi as $d): ?>
                <tr>
                    <td><a
                        href="index.php?page=xu_ly_hang_loi&amp;id=<?= e($d['maPXL']) ?>"><?= e($d['maPXL']) ?></a><br><?= e(dinhDangNgayGio($d['ngayLap'])) ?></td>
                    <td><?= e($d['tenMH'].' / '.$d['maLo']) ?></td>
                    <td><?= e(dinhDangSoLuong($d['slLoi']).' '.$d['dvt']) ?></td>
                    <td><?= e(tenTaiKhoanHienThi($d['maTKLap'],$d['nguoiLap'])) ?></td>
                    <td><?php hienThiTrangThai($d['trangThai']); ?></td>
                    <td><?php hienThiTrangThai($d['trangThaiHL']); ?></td>
                </tr>
                <?php endforeach;
?>

                <?php if(!$dsPhieuHienThi): ?>
                <tr>
                    <td colspan="6" class="empty">Không có phiếu phù hợp.</td>
                </tr>
                <?php endif;
?>
            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php if($p): ?>
<section class="panel">
    <h2><?= e($p['maPXL'].' - '.$p['maKho']) ?></h2>
    <p><?= e($p['loaiLoi'].' - '.$p['moTaLoi']) ?></p>
    <p>Lý do: <?= e($p['lyDo']) ?></p>
    <p>Đề xuất: <?= e($phuongAn[$p['phuongAnDX']]??$p['phuongAnDX']) ?></p>
    <p>Phương án duyệt: <?= e($phuongAn[$p['phuongAnDuyet']??'']??($p['phuongAnDuyet']??'Chưa xử lý')) ?></p>
    <p>Phiếu xử lý: <?php hienThiTrangThai($p['trangThai']); ?>
        - Hàng lỗi: <?php hienThiTrangThai($p['trangThaiHL']); ?></p>

    <?php if($p['trangThai']==='CHO_DUYET'): ?>
    <div class="decision-grid">
        <form
            method="post"
            action="index.php?page=xu_ly_hang_loi&amp;action=approve" onsubmit="return confirm('Phê duyệt phương án xử lý hàng lỗi?')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= e($p['maPXL']) ?>">
            <label>Phương án phê duyệt<select name="phuongAn">
                    <option value="SUA_CHUA_TAI_XU_LY">Sửa chữa / tái xử lý</option>
                    <option value="TRA_NCC">Trả nhà cung cấp (nguyên liệu)</option>
                    <option value="LOAI_BO">Loại bỏ</option>
                    <option value="KHAC">Khác</option>
                </select>
            </label>
            <label>Nội dung nếu chọn Khác<input name="phuongAnKhac" maxlength="80">
            </label>
            <button class="button">Phê duyệt</button>
        </form>
        <form method="post" action="index.php?page=xu_ly_hang_loi&amp;action=reject">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= e($p['maPXL']) ?>">
            <label>Lý do từ chối<textarea name="lyDoTC" required maxlength="500"></textarea></label>
            <button class="button danger">Từ chối</button>
        </form>
    </div>
    <?php else: ?>
    <p>Người xử lý: <?= e(tenTaiKhoanHienThi($p['maTKDuyet'])) ?> - <?= e(dinhDangNgayGio($p['tgXL'])) ?></p>
    <p><?= e($p['lyDoTC']??'') ?></p>
    <?php endif;
?>
</section>
<?php endif;
?>

