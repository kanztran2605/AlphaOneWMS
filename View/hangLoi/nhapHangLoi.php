<?php
defined('ALPHAONE') || exit;
$nhap = $duLieu['nhapKho'];
$base = 'index.php?page=' . ($nhap ? 'lap_phieu_nhap' : 'dieu_phoi_nhap') . '&loai=hang_loi';
$p = $duLieu['phieu'];
?>

<?php
$trangNghiepVu = $nhap ? 'lap_phieu_nhap' : 'dieu_phoi_nhap';
$loaiNghiepVu = 'hang_loi';
$tieuDeNghiepVu = $nhap ? 'Lập phiếu nhập hàng lỗi' : 'Điều phối yêu cầu nhập hàng lỗi';
include __DIR__.'/../dungChung/tieuDeNghiepVu.php';
?>

<?php foreach($duLieu['loi'] as $loi): ?>
<p class="notice error"><?= e($loi) ?></p>
<?php endforeach;
?>

<?php if($duLieu['message']): ?>
<p class="notice success"><?= e($duLieu['message']) ?></p>
<?php endif;
?>

<?php
$phieuHangLoi = $nhap ? $duLieu['phanChoNhap'] : $duLieu['dsNguon'];
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2><?= $nhap ? 'Phiếu hàng lỗi chờ nhập thuộc kho phụ trách' : 'Phiếu nguồn có hàng lỗi chờ điều phối' ?></h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <?php if ($nhap): ?>
                    <th>Kho</th>
                    <th>Phiếu hàng lỗi / nguồn / KHSX / Đơn hàng</th>
                    <th>Hàng lỗi / lô</th>
                    <th class="number-cell">Được giao</th>
                    <th class="number-cell">Đã nhập</th>
                    <th class="number-cell">Còn nhập</th>
                    <?php else: ?>
                    <th>Phiếu</th>
                    <th>Người lập</th>
                    <th>KHSX / Đơn hàng</th>
                    <th>Ngày QC</th>
                    <?php endif; ?>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($phieuHangLoi as $d): ?>

                <tr>
                    <?php if ($nhap): ?>
                    <td><?= e($d['maKho']) ?></td>
                    <td>
                        <a href="<?= e($base.'&id='.rawurlencode($d['maPYCN'])) ?>"><?= e($d['maPYCN']) ?></a>
                        <?php if (!empty($d['maPYCNguon'])): ?><br><small>Nguồn: <?= e($d['maPYCNguon']) ?></small><?php endif; ?>
                        <?php hienThiKeHoachDonHang($d); ?>
                    </td>
                    <td><?= e($d['maMH'].' – '.$d['tenMH']) ?><br><small>Lô: <?= e($d['maLo']) ?></small></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($d['slDieuPhoi']).' '.$d['dvt']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($d['slDaNhap']).' '.$d['dvt']) ?></td>
                    <td class="number-cell"><strong><?= e(dinhDangSoLuong($d['conNhap']).' '.$d['dvt']) ?></strong></td>
                    <?php else: ?>
                    <td><a href="<?= e($base.'&id='.rawurlencode($d['maPYCN'])) ?>"><?= e($d['maPYCN']) ?></a>
                    </td>
                    <td><?= e(tenTaiKhoanHienThi($d['maTKLap'])) ?></td>
                    <td><?php hienThiKeHoachDonHang($d); ?></td>
                    <td><?= e(dinhDangNgayGio($d['ngayKD'])) ?></td>
                    <?php endif; ?>
                    <td><?php hienThiTrangThai($d['trangThai']); ?></td>
                </tr>

                <?php endforeach;
?>

                <?php if (!$phieuHangLoi): ?>
                <tr>
                    <td colspan="<?= $nhap ? 7 : 5 ?>" class="empty-state">Không có phiếu hàng lỗi phù hợp.</td>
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
    <?php if ($nhap): ?>
    <h2>Nhập hàng lỗi tại kho KXL01</h2>
    <?php $phieuTheoMa = array_column($duLieu['dsPhieu'], null, 'maPYCN'); ?>
    <p>Phiếu hàng lỗi: <?= e($p['maPYCN']) ?>
        <?php if (!empty($p['maPYCNguon'])): ?> - Phiếu nguồn: <?= e($p['maPYCNguon']) ?><?php endif; ?>
    </p>
    <?php hienThiKeHoachDonHang($phieuTheoMa[$p['maPYCN']] ?? []); ?>
    <?php else: ?>
    <h2>Phiếu <?= e($p['maPYCN']) ?></h2>
    <?php endif; ?>
    <form method="post" action="<?= e($base) ?>&amp;action=<?= $nhap?'preview':'allocate' ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($p['maPYCN']) ?>">

        <?php if(!$nhap): foreach($p['loi'] as $h): ?>
        <p><?= e($h['maMH'].' - '.$h['tenMH'].' - Lô '.$h['maLo'].' - '.dinhDangSoLuong($h['slLoi']).' '.$h['dvt'].' - '.$h['loaiLoi'].' - '.$h['moTaLoi']) ?></p>
        <?php endforeach;
?>
        <label>Ghi chú<textarea name="ghiChu" maxlength="500"></textarea></label>
        <div class="form-actions">
            <button class="button">Tiến hành điều phối vào KXL01</button>
        </div>

        <?php else: $i=0;
foreach($p['phan'] as $b): ?>
        <h3><?= e($b['maMH'].' – '.$b['tenMH'].' - Lô '.$b['maLo']) ?></h3>
        <p>Được giao: <?= e(dinhDangSoLuong($b['slDieuPhoi']).' '.$b['dvt']) ?>
            - Đã nhập: <?= e(dinhDangSoLuong($b['slDaNhap']).' '.$b['dvt']) ?>
            - <strong>Còn nhập: <?= e(dinhDangSoLuong($b['conNhap']).' '.$b['dvt']) ?></strong>
        </p>
        <?php foreach($duLieu['viTri'] as $v): if($v['dvt']!==$b['dvt'])continue;
?>
        <div class="form-grid">
            <div><?php hienThiViTriKho('KXL01',$v['maVTK'],$v['khuVuc'],$v['conLai'],$b['dvt']); ?></div>
            <label>Số thực nhập<input name="nhap[<?= $i ?>][sl]" inputmode="decimal">
                <input type="hidden" name="nhap[<?= $i ?>][pb]" value="<?= e($b['maPBN']) ?>">
                <input type="hidden" name="nhap[<?= $i ?>][vt]" value="<?= e($v['maVTK']) ?>">
            </label>
        </div>
        <?php $i++;
endforeach;
endforeach;
?>
        <div class="form-actions">
            <button class="button">Tiếp tục</button>
        </div>
        <?php endif;
?>
    </form>
</section>
<?php endif;
?>

<?php if($duLieu['preview']): ?>
<section class="panel">
    <h2>Xem trước nhập hàng lỗi</h2>
    <?php $phanTheoMa = array_column($p['phan'] ?? [], null, 'maPBN'); ?>
    <?php foreach($duLieu['preview']['rows'] as $r):
        $phan = $phanTheoMa[$r['pb']] ?? null;
    ?>
    <p><?php if ($phan): ?><?= e($phan['maMH'].' - Lô '.$phan['maLo']) ?> - <?php endif; ?>
        Vị trí: <?= e($r['vt']) ?> - Thực nhập: <?= e(dinhDangSoLuong($r['sl']).' '.($phan['dvt'] ?? '')) ?>
    </p>
    <?php endforeach;
?>
    <form method="post" action="<?= e($base) ?>&amp;action=confirm">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="ticket" value="<?= e($duLieu['preview']['ticket']) ?>">
        <button class="button">Xác nhận nhập kho</button>
    </form>
</section>
<?php endif;
?>

