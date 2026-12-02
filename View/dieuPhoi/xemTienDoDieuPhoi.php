<?php
defined('ALPHAONE') || exit;
$f = $duLieu['boLoc'];
$p = $duLieu['phieu'];
$base = 'index.php?page=tien_do_dieu_phoi';
$types = [
    'NHAP_NGUYEN_LIEU' => 'Nhập nguyên liệu',
    'NHAP_THANH_PHAM' => 'Nhập thành phẩm',
    'NHAP_HANG_LOI' => 'Nhập hàng lỗi',
    'XUAT_NGUYEN_LIEU' => 'Xuất nguyên liệu',
    'XUAT_THANH_PHAM' => 'Xuất thành phẩm'
];
?>

<div class="page-heading">
    <div><span class="eyebrow">ĐIỀU PHỐI KHO</span>
        <h1>Xem tiến độ điều phối</h1>
    </div>
</div>

<?php foreach($duLieu['loi'] as $error): ?>
<p class="notice error"><?= e($error) ?></p>
<?php endforeach;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Tiêu chí tìm kiếm</h2>
    <form method="get" action="index.php" class="form-grid">
        <input type="hidden" name="page" value="tien_do_dieu_phoi">
        <label>Chiều nghiệp vụ<select name="chieu">
                <?php foreach([''=>'Tất cả nhập / xuất','nhap'=>'Nhập kho','xuat'=>'Xuất kho'] as $k=>$v): ?>
                <option value="<?= e($k) ?>" <?= $f['chieu']===$k?'selected':'' ?>><?= e($v) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Loại phiếu<select name="loai">
                <option value="">Tất cả loại phiếu</option>
                <?php foreach($types as $k=>$v): ?>
                <option value="<?= e($k) ?>" <?= $f['loai']===$k?'selected':'' ?>><?= e($v) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Mã phiếu<input name="maPhieu" maxlength="20" value="<?= e($f['maPhieu']) ?>">
        </label>
        <label>Trạng thái<select name="trangThai">
                <option value="">Tất cả</option>
                <?php foreach(['CHO_KIEM_DINH','CHO_DIEU_PHOI','DA_DIEU_PHOI','KHONG_CO_HANG_DAT','DA_NHAP_KHO','DA_XUAT_KHO','HUY'] as $status): ?>
                <option value="<?= e($status) ?>" <?= $f['trangThai']===$status?'selected':'' ?>><?= e(nhanTrangThaiHienThi($status)) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Kho dự kiến<select name="maKho">
                <option value="">Tất cả kho</option>
                <?php foreach($duLieu['dsKho'] as $w): ?>
                <option
                    value="<?= e($w['maKho']) ?>" <?= $f['maKho']===$w['maKho']?'selected':'' ?>><?= e($w['maKho'].' - '.$w['tenKho']) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Từ ngày<input type="date" name="tuNgay" value="<?= e($f['tuNgay']) ?>">
        </label>
        <label>Đến ngày<input type="date" name="denNgay" value="<?= e($f['denNgay']) ?>">
        </label>
        <div class="form-actions"><a class="button secondary" href="<?= e($base) ?>">Đặt lại</a>
            <button class="button">Tìm kiếm</button>
        </div>
    </form>
</section>
<section class="panel">
    <h2>Tiến độ các phiếu yêu cầu nhập / xuất</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu / ngày</th>
                    <th>Loại / trạng thái</th>
                    <th>Người lập</th>
                    <th>Kho dự kiến</th>
                    <th>Phần hoàn tất</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>

                <?php foreach($duLieu['dsPhieu'] as $r): ?>
                <tr>
                    <td><?= e($r['maPhieu']) ?><span class="table-subline"><?= e(dinhDangNgayGio($r['ngayLap'])) ?></span>
                    </td>
                    <td><?php hienThiLoaiNghiepVuKho($r['loai']); ?><br><?php hienThiTrangThai($r['trangThaiHienThi']); ?></td>
                    <td><?= e(tenTaiKhoanHienThi($r['maTKLap'],$r['nguoiLap'])) ?></td>
                    <td><?= e(implode(', ',$r['dsKho'])?:'Chưa điều phối') ?></td>
                    <td><?= e($r['phanHoanThanh'].'/'.$r['tongPhan']) ?>
                        <?php if(!empty($r['phanHuy'])): ?>
                        <span class="table-subline"><?= e($r['phanHuy']) ?> phần đã hủy</span>
                        <?php endif;
?>
                    </td>
                    <td><a href="<?= e($base.'&chieu='.$r['chieu'].'&id='.rawurlencode($r['maPhieu'])) ?>">Xem chi tiết</a>
                    </td>
                </tr>
                <?php endforeach;
?>

                <?php if(!$duLieu['dsPhieu']): ?>
                <tr>
                    <td colspan="6" class="empty">Không tìm thấy phiếu yêu cầu nhập / xuất phù hợp với tiêu chí tìm kiếm.</td>
                </tr>
                <?php endif;
?>

            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php if ($p):
// Chỉ định dạng số liệu đã được Model kiểm tra, không thay đổi tiến độ nghiệp vụ.
$laNhap = $p['chieu'] === 'nhap';
$tenThaoTac = $laNhap ? 'nhập' : 'xuất';
$coKiemDinh = $laNhap && $p['loai'] !== 'NHAP_HANG_LOI';
$tongPhan = (int)$p['tongPhan'];
$phanHoanTat = (int)$p['phanHoanThanh'];
$phanTram = $tongPhan > 0 ? round($phanHoanTat * 100 / $tongPhan, 1) : 0;
$maKeHoach = [];
if (!empty($p['maKHSX'])) $maKeHoach[$p['maKHSX']] = true;
$ngayKhoGanNhat = '';
foreach ($p['chiTiet'] as $dong) {
    if (!empty($dong['maKHSX'])) $maKeHoach[$dong['maKHSX']] = true;
}
foreach ($p['cacPhan'] as $phan) {
    foreach ($phan['dong'] as $dong) {
        if (!empty($dong['maKHSX'])) $maKeHoach[$dong['maKHSX']] = true;
        foreach ($dong['chungTu'] as $chungTu) {
            $ngayKho = $chungTu['ngayNhap'] ?? $chungTu['ngayXuat'] ?? '';
            if (($chungTu['trangThai'] ?? '') === 'DA_XAC_NHAN' && $ngayKho > $ngayKhoGanNhat) $ngayKhoGanNhat = $ngayKho;
        }
    }
}
?>

<div class="dispatch-detail">
    <section class="panel dispatch-overview">
        <div class="dispatch-overview-main">
            <div class="dispatch-document-heading">
                <div><span class="dispatch-caption">Chi tiết phiếu</span>
                    <h2><?= e($p['maPhieu']) ?></h2>
                </div>
                <div class="dispatch-labels"><?php hienThiLoaiNghiepVuKho($p['loai']); ?><?php hienThiTrangThai($p['trangThaiHienThi']); ?></div>
            </div>
            <dl class="dispatch-facts">
                <div><dt>Người lập phiếu</dt><dd><?= e(tenTaiKhoanHienThi($p['maTKLap'], $p['nguoiLap'])) ?></dd>
                </div>
                <div><dt>Ngày lập</dt><dd><?= e(dinhDangNgayGio($p['ngayLap'])) ?></dd>
                </div>

                <?php if ($maKeHoach): ?>
                <div><dt>Kế hoạch sản xuất</dt><dd><?= e(implode(' - ', array_keys($maKeHoach))) ?></dd>
                </div>
                <?php endif;
?>

                <?php if (!empty($p['maDHHienThi'] ?? $p['maDH'] ?? '')): ?>
                <div><dt>Đơn hàng</dt><dd><?= e($p['maDHHienThi'] ?? $p['maDH']) ?></dd>
                </div>
                <?php endif;
?>

                <?php if (!empty($p['maPYCNguon'])): ?>
                <div><dt>Phiếu nguồn</dt><dd><?= e($p['maPYCNguon']) ?></dd>
                </div>
                <?php endif;
?>

                <?php if (!empty($p['maTKQC']) && $laNhap && $p['loai'] === 'NHAP_THANH_PHAM'): ?>
                <div><dt>Người kiểm định</dt><dd><?= e(tenTaiKhoanHienThi($p['maTKQC'], $p['nguoiQC'] ?? '')) ?></dd>
                </div>
                <?php endif;
?>

            </dl>
        </div>
        <aside class="dispatch-completion" aria-label="Tiến độ theo phần điều phối">
            <span class="dispatch-caption">Tiến độ điều phối</span>
            <div class="dispatch-completion-value"><strong><?= e(dinhDangSoLuong((string)$phanTram)) ?><small>%</small></strong><span><?= e($phanHoanTat.'/'.$tongPhan) ?> phần hoàn tất</span>
            </div>
            <div class="dispatch-progress-track" role="progressbar" aria-label="Số phần điều phối hoàn tất" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e((string)$phanTram) ?>"><span style="width: <?= e((string)$phanTram) ?>%"></span>
            </div>
            <p><?= $tongPhan > 0 ? 'Tính theo số phần đã hoàn tất tại các kho.' : 'Chưa có phần điều phối có hiệu lực.' ?></p>

            <?php if (!empty($p['phanHuy'])): ?>
            <span class="dispatch-cancelled"><?= e($p['phanHuy']) ?> phần đã hủy</span>
            <?php endif;
?>

        </aside>
    </section>

    <section class="panel dispatch-milestones" aria-label="Các mốc xử lý">
        <div class="dispatch-milestone <?= !empty($p['ngayLap']) ? 'is-recorded' : '' ?>"><span class="dispatch-milestone-mark"></span>
            <div><span>Lập phiếu</span><strong><?= e(dinhDangNgayGio($p['ngayLap'])) ?></strong>
            </div>
        </div>

        <?php if ($laNhap && $p['loai'] !== 'NHAP_HANG_LOI'): ?>

        <div class="dispatch-milestone <?= !empty($p['ngayKD']) ? 'is-recorded' : '' ?>"><span class="dispatch-milestone-mark"></span>
            <div><span><?= $p['loai'] === 'NHAP_NGUYEN_LIEU' ? 'Kiểm định bên ngoài' : 'Kiểm định thành phẩm' ?></span><strong><?= !empty($p['ngayKD']) ? e(dinhDangNgayGio($p['ngayKD'])) : 'Chưa ghi nhận' ?></strong>
            </div>
        </div>

        <?php endif;
?>

        <div class="dispatch-milestone <?= !empty($p['tgDP']) ? 'is-recorded' : '' ?>"><span class="dispatch-milestone-mark"></span>
            <div><span>Điều phối đến kho</span><strong><?= !empty($p['tgDP']) ? e(dinhDangNgayGio($p['tgDP'])) : 'Chưa điều phối' ?></strong>
            </div>
        </div>
        <div class="dispatch-milestone <?= $ngayKhoGanNhat !== '' ? 'is-recorded' : '' ?>"><span class="dispatch-milestone-mark"></span>
            <div><span>Xác nhận <?= e($tenThaoTac) ?> gần nhất</span><strong><?= $ngayKhoGanNhat !== '' ? e(dinhDangNgayGio($ngayKhoGanNhat)) : 'Chưa có xác nhận' ?></strong>
            </div>
        </div>
    </section>

    <section class="panel dispatch-goods">
        <div class="dispatch-section-heading">
            <div>
                <h2>Hàng hóa trên phiếu</h2>
                <p>Chi tiết yêu cầu <?= e($tenThaoTac) ?> kho</p>
            </div><span class="dispatch-count"><?= e(count($p['chiTiet'])) ?> dòng hàng</span>
        </div>
        <div class="table-scroll">
            <table class="dispatch-table">
                <thead>
                    <tr>
                        <th>Hàng hóa</th>
                        <th>Lô hàng / KHSX</th>
                        <th class="number-cell">Số lượng yêu cầu</th>
                        <?php if ($coKiemDinh): ?>
                        <th class="number-cell">QC đạt</th>
                        <th class="number-cell">QC lỗi</th>
                        <?php endif;
?>
                    </tr>
                </thead>
                <tbody>

                    <?php foreach ($p['chiTiet'] as $r): ?>

                    <tr>
                        <td><span class="dispatch-item-code"><?= e($r['maMH']) ?></span><span class="dispatch-item-name"><?= e($r['tenMH']) ?></span>
                        </td>
                        <td>
                            <?php if (!empty($r['maLo'])): ?>
                            <span class="dispatch-reference"><?= e($r['maLo']) ?></span>
                            <?php else: ?>
                            <span class="dispatch-table-note">Lô được ghi nhận khi thực xuất</span>
                            <?php endif;
?>

                            <?php if (!empty($r['maKHSX'])): ?>
                            <span class="table-subline"><?= e($r['maKHSX']) ?></span>
                            <?php endif;
?>
                        </td>
                        <td class="number-cell"><span class="dispatch-quantity"><?= e(dinhDangSoLuong($r['slYC'])) ?></span> <span class="dispatch-unit"><?= e($r['dvt']) ?></span>
                        </td>

                        <?php if ($coKiemDinh): ?>
                        <td class="number-cell"><?= e(dinhDangSoLuong($r['slDat'])) ?></td>
                        <td class="number-cell"><?= e(dinhDangSoLuong($r['slLoi'])) ?></td>
                        <?php endif;
?>

                    </tr>

                    <?php endforeach;
?>

                </tbody>
            </table>
        </div>

        <?php if (trim($p['ghiChu'] ?? '') !== ''): ?>
        <div class="dispatch-note"><span>Ghi chú</span>
            <p><?= e($p['ghiChu']) ?></p>
        </div>
        <?php endif;
?>

    </section>

    <div class="dispatch-parts-heading">
        <div>
            <h2>Tiến độ tại từng kho</h2>
            <p>Theo dõi lượng được giao, đã <?= e($tenThaoTac) ?> và chứng từ xác nhận.</p>
        </div><span><?= e(count($p['cacPhan'])) ?> phần điều phối</span>
    </div>

    <?php foreach ($p['cacPhan'] as $g): ?>

    <section class="panel dispatch-warehouse">
        <div class="dispatch-warehouse-heading">
            <div class="dispatch-warehouse-title"><span class="dispatch-warehouse-code"><?= e($g['maKho']) ?></span>
                <div>
                    <h3><?= e($g['tenKho']) ?></h3>
                    <span class="dispatch-part-reference"><?= e(($p['chieu'] === 'nhap' ? 'Nhập kho ' : 'Xuất kho ').$g['maKho'].' – '.$p['maPhieu']) ?></span>
                </div>
            </div>
            <?php hienThiTrangThai($g['trangThai']); ?>
        </div>
        <div class="dispatch-warehouse-meta">
            <div><span>Nhân viên phụ trách</span><strong>
                    <?php if ($g['nhanVien']): $tenPhuTrach = [];
foreach ($g['nhanVien'] as $person) $tenPhuTrach[] = tenTaiKhoanHienThi($person['maTK'], $person['tenDN']);
?>
                    <?= e(implode(' - ', $tenPhuTrach)) ?>
                    <?php else: ?>
                    Chưa có người phụ trách hiện tại
                    <?php endif;
?>
                </strong>
            </div>
            <div><span>Thời gian điều phối</span><strong><?= e(dinhDangNgayGio($g['ngayDP'])) ?></strong>
            </div>
        </div>
        <div class="table-scroll">
            <table class="dispatch-table dispatch-parts-table">
                <thead>
                    <tr>
                        <th>Hàng hóa / nguồn</th>
                        <th class="number-cell">Phân bổ có hiệu lực</th>
                        <th class="number-cell">Đã <?= e($tenThaoTac) ?></th>
                        <th class="number-cell">Còn chờ</th>
                        <th>Chứng từ xác nhận</th>
                    </tr>
                </thead>
                <tbody>

                    <?php foreach ($g['dong'] as $r): ?>

                    <tr>
                        <td><span class="dispatch-item-code"><?= e($r['maMH']) ?></span><span class="dispatch-item-name"><?= e($r['tenMH']) ?></span>
                            <?php if (!empty($r['maLo']) || !empty($r['maKHSX'])): ?>
                            <span class="table-subline"><?= e(implode(' - ', array_filter([$r['maLo'] ?? '', $r['maKHSX'] ?? '']))) ?></span>
                            <?php endif;
?>
                        </td>
                        <td class="number-cell"><?= e(dinhDangSoLuong($r['slPB'])) ?> <span class="dispatch-unit"><?= e($r['dvt']) ?></span>
                            <?php if (bccomp($r['slHuy'] ?? '0', '0', 3) > 0): ?>
                            <span class="table-subline">Đã hủy <?= e(dinhDangSoLuong($r['slHuy'])) ?></span>
                            <?php endif;
?>
                        </td>
                        <td class="number-cell"><?= e(dinhDangSoLuong($r['slDa'])) ?></td>
                        <td class="number-cell"><span class="dispatch-remaining"><?= e(dinhDangSoLuong($r['slCon'])) ?></span>
                        </td>
                        <td>
                            <?php if ($r['chungTu']): foreach ($r['chungTu'] as $doc): $maDoc = $doc['maPN'] ?? $doc['maPX'];
?>

                            <a
                                class="dispatch-receipt"
                                href="index.php?page=lich_su_nhap_xuat&amp;loai=<?= e($p['chieu']) ?>&amp;che_do=chung_tu&amp;id=<?= e($maDoc) ?>&amp;nguon=<?= e($p['maPhieu']) ?>"><span><?= e($maDoc) ?></span><small><?= e(dinhDangNgayGio($doc['ngayNhap'] ?? $doc['ngayXuat'])) ?></small></a>

                            <?php endforeach;
else: ?>
                            <span class="dispatch-table-note">Chưa có phiếu xác nhận</span>
                            <?php endif;
?>
                        </td>
                    </tr>

                    <?php endforeach;
?>

                </tbody>
            </table>
        </div>
    </section>

    <?php endforeach;
?>

    <?php if (!$p['cacPhan']): ?>
    <section class="panel dispatch-no-parts">
        <h3>Chưa có phần điều phối</h3>
        <p>Phiếu chưa được phân bổ đến kho hoặc chưa có phần điều phối để theo dõi.</p>
    </section>
    <?php endif;
?>

</div>

<?php endif;
?>

