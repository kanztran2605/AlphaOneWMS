<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
?>

<?php
$trangNghiepVu = 'lap_phieu_nhap';
$loaiNghiepVu = 'thanh_pham';
$tieuDeNghiepVu = 'Lập phiếu nhập thành phẩm';
include __DIR__.'/../dungChung/tieuDeNghiepVu.php';
?>

<?php
if($duLieu['phieuNhap'] ?? null): $pn = $duLieu['phieuNhap'];
?>
<section class="panel">
    <h2>Phiếu nhập <?= e($pn['maPN']) ?></h2>
    <p><?php hienThiTrangThai($pn['trangThai']); ?> - <?= e($pn['maKho'].' - '.dinhDangNgayGio($pn['ngayNhap'])) ?></p>
    <?php if (!empty($pn['maPYCN'])): ?>
    <p>Phiếu nguồn: <?= e($pn['maPYCN']) ?></p>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Lô</th>
                <th>Vị trí</th>
                <th>Số thực nhập</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($duLieu['chiTietNhap'] ?? [] as $r): ?>
            <tr>
                <td><?= e($r['maMH']) ?></td>
                <td><?= e($r['maLo']) ?></td>
                <td><?php hienThiViTriKho($pn['maKho'], $r['maVTK'], $r['khuVuc'], null, '', $pn['tenKho'] ?? ''); ?></td>
                <td><?= e(dinhDangSoLuong($r['slNhap']).' '.$r['dvt']) ?></td>
            </tr>
            <?php
endforeach;
?>
        </tbody>
    </table>
</section>
<?php
endif;
?>

<?php
if(!empty($duLieu['nhom'])): $n = $duLieu['nhom'];
$p = $duLieu['phieu'];
?>

<section class="panel">
    <h2>Nhập thành phẩm tại kho <?= e($n[0]['maKho']) ?></h2>
    <p>Phiếu nguồn: <?= e($p['maPYCN']) ?> - Sản phẩm: <?= e($p['maMH'].' – '.$p['tenMH']) ?></p>
    <?php hienThiKeHoachDonHang($p); ?>
    <form method="post" action="index.php?page=lap_phieu_nhap&amp;action=preview">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($n[0]['maNhomDP']) ?>">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Lô và số lượng</th>
                        <th>Vị trí / còn sức chứa</th>
                        <th>Số thực nhập</th>
                        <th>
                        </th>
                    </tr>
                </thead>
                <tbody data-rows>

                    <?php
$rows = $duLieu['post']['nhap'] ?? $duLieu['dongMacDinh'];
if(!is_array($rows)) {
    $rows = [];
}
foreach(array_values($rows) as $i => $r): if(!is_array($r)) {
    continue;
}
?>

                    <tr>
                        <td>
                            <select name="nhap[<?= $i ?>][pb]">
                                <?php
foreach($n as $pb): ?>
                                <option
                                    value="<?= e($pb['maPBN']) ?>" <?= ($r['pb'] ?? '') === $pb['maPBN']?'selected':'' ?>>
                                    <?= e($pb['maLo'].' - Còn nhập '.dinhDangSoLuong(bcsub($pb['slDieuPhoi'], $pb['slDaNhap'], 3)).' '.$p['dvt']
                                        .' - Được giao '.dinhDangSoLuong($pb['slDieuPhoi']).' - Đã nhập '.dinhDangSoLuong($pb['slDaNhap'])) ?>
                                </option>
                                <?php
endforeach;
?>
                            </select>
                        </td>
                        <td>
                            <select name="nhap[<?= $i ?>][vt]">
                                <option value="">Chọn vị trí</option>
                                <?php
foreach($duLieu['dsViTri'] ?? [] as $v): ?>
                                <option
                                    value="<?= e($v['maVTK']) ?>" <?= ($r['vt'] ?? '') === $v['maVTK']?'selected':'' ?>><?= e(nhanViTriKho($v['maKho'], $v['maVTK'], $v['khuVuc'], $v['conLai'], 'bút', $v['tenKho'] ?? '')) ?></option>
                                <?php
endforeach;
?>
                            </select>
                        </td>
                        <td>
                            <input
                                type="number"
                                name="nhap[<?= $i ?>][sl]" min="0" step="1"
                                value="<?= e(is_scalar($r['sl'] ?? '')?($r['sl'] ?? ''):'') ?>">
                        </td>
                        <td>
                            <button class="text-button" type="button" onclick="tpBoDong(this)">Bỏ</button>
                        </td>
                    </tr>
                    <?php
endforeach;
?>
                </tbody>
            </table>
        </div>
        <div class="form-tools">
            <button type="button" class="button secondary" onclick="tpThemDong(this)">Thêm vị trí / dòng</button>
        </div>
        <label>Ghi chú<input name="ghiChu" maxlength="500" value="<?= e(giaTriDaNhap('ghiChu')) ?>">
        </label>
        <div
            class="form-actions"><a
            class="button secondary"
            href="index.php?page=lap_phieu_nhap" onclick="return confirm('Hủy bản nhập chưa xác nhận?')">Hủy</a>
            <button class="button">Tiếp tục — xem trước</button>
        </div>
    </form>

    <?php
if($duLieu['previewNhap'] ?? null): $v = $duLieu['previewNhap'];
?>
    <section class="notice info">
        <h3>Xem trước — chưa ghi chứng từ, chưa tăng tồn</h3>
        <p>Phiếu nguồn: <?= e($v['phieu']['maPYCN']) ?> - Kho: <?= e($v['kho']) ?> - <?= e($taiKhoan['tenHienThi']) ?></p>
        <p><?= e($v['phieu']['maMH'].' — '.$v['phieu']['tenMH']) ?></p>
        <?php hienThiKeHoachDonHang($v['phieu']); ?>
        <p>Tổng thực nhập: <strong><?= e(dinhDangSoLuong(array_sum(array_column($v['rows'], 'sl')))) ?> bút</strong> - Ghi chú: <?= e(giaTriDaNhap('ghiChu')) ?></p>
        <table>
            <thead>
                <tr>
                    <th>Lô</th>
                    <th>Vị trí</th>
                    <th>Thực nhập</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach($v['rows'] as $r): ?>
                <tr>
                    <td><?= e($r['lo']) ?></td>
                    <td><?= e($r['vt']) ?></td>
                    <td><?= e(dinhDangSoLuong($r['sl'])) ?></td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
        <form method="post" action="index.php?page=lap_phieu_nhap&amp;action=confirm" class="form-actions">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="ticket" value="<?= e($v['ticket']) ?>">
            <button class="button">Xác nhận nhập và cập nhật tồn</button>
        </form>
    </section>
    <?php
endif;
?>

</section>
<?php
endif;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Các phần chờ nhập thuộc kho phụ trách</h2>
    <?php
if(empty($duLieu['dsPhan'])): ?>
    <p>Không có phần chờ nhập phù hợp.</p>
    <?php
endif;
?>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Kho</th>
                    <th>Phiếu nguồn / KHSX / Đơn hàng</th>
                    <th>Sản phẩm / lô</th>
                    <th class="number-cell">Được giao</th>
                    <th class="number-cell">Đã nhập</th>
                    <th class="number-cell">Còn nhập</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach($duLieu['dsPhan'] ?? [] as $r): ?>
                <tr>
                    <td><?= e($r['maKho']) ?></td>
                    <td>
                        <a href="index.php?page=lap_phieu_nhap&amp;id=<?= e(rawurlencode($r['maNhomDP'])) ?>"><?= e('Nhập kho '.$r['maKho'].' – '.$r['maPYCN']) ?></a>
                        <br><small><?= e(dinhDangNgayGio($r['ngayDP'])) ?></small>
                        <?php hienThiKeHoachDonHang($r); ?>
                    </td>
                    <td><?= e($r['maMH'].' – '.$r['tenMH']) ?><br><small>Lô: <?= e($r['maLo']) ?></small></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($r['slDieuPhoi']).' '.$r['dvt']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($r['slDaNhap']).' '.$r['dvt']) ?></td>
                    <td class="number-cell"><strong><?= e(dinhDangSoLuong(bcsub($r['slDieuPhoi'], $r['slDaNhap'], 3)).' '.$r['dvt']) ?></strong></td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel">
    <h2>Các phiếu nhập đã lập trong phạm vi kho</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu</th>
                    <th>Ngày nhập</th>
                    <th>Kho</th>
                    <th>Hàng / lô</th>
                    <th class="number-cell">Số lượng</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($duLieu['chungTuDaLap'] ?? [] as $r): ?>

                <tr>
                    <td><a
                        href="index.php?page=lich_su_nhap_xuat&amp;loai=nhap&amp;che_do=chung_tu&amp;id=<?= e(rawurlencode($r['maPhieu'])) ?>&amp;nguon=<?= e(rawurlencode($r['maNguon'])) ?>"><?= e($r['maPhieu']) ?></a>
                    </td>
                    <td><?= e(dinhDangNgayGio($r['ngay'])) ?></td>
                    <td><?= e($r['maKho']) ?></td>
                    <td><?= e(($r['maMH']??'').' / '.($r['maLo']??'')) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($r['soLuong'])) ?></td>
                    <td><?php hienThiTrangThai($r['trangThai']); ?></td>
                </tr>

                <?php endforeach;
?>

                <?php if (empty($duLieu['chungTuDaLap'])): ?>
                <tr>
                    <td colspan="6">Chưa có phiếu nhập thuộc phạm vi kho.</td>
                </tr>
                <?php endif;
?>

            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

