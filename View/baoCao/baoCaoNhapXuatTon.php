<?php
defined('ALPHAONE') || exit;
$cotBieuDo = $duLieu['cotBieuDo'];
$dvt = $duLieu['dvtBieuDo'];
$max = 0;
foreach ($cotBieuDo as $cot) {
    $max = max($max, (float)$cot['slNhap'], (float)$cot['slXuat']);
}
// Thang trục Y theo bước 1/2/5/10, chiều cao chỉ phục vụ vẽ cột.
$buoc = $max > 0 ? $max / 4 : 1;
$bac = pow(10, floor(log10($buoc)));
foreach ([1, 2, 5, 10] as $muc) {
    if ($muc * $bac >= $buoc) { $buoc = $muc * $bac; break; }
}
$tran = $buoc * 4;
$mauTon = ['#2563EB', '#F97316', '#15803D', '#7C3AED', '#0891B2', '#DC2626', '#B45309', '#4F46E5', '#0F766E', '#9333EA', '#64748B', '#E11D48'];
$tongTon = '0';
foreach ($duLieu['tonCuoiBieuDo'] as $hang) $tongTon = bcadd($tongTon, $hang['soLuong'], 3);
$cacMien = [];
$phanTon = [];
$batDau = 0;
foreach ($duLieu['tonCuoiBieuDo'] as $hang) {
    if (bccomp($hang['soLuong'], '0', 3) <= 0 || bccomp($tongTon, '0', 3) <= 0) continue;
    $hang['tyLe'] = (float)$hang['soLuong'] / (float)$tongTon * 100;
    $hang['mau'] = $mauTon[count($phanTon) % count($mauTon)];
    $ketThuc = $batDau + $hang['tyLe'];
    $cacMien[] = $hang['mau'] . ' ' . number_format($batDau, 5, '.', '') . '% ' . number_format($ketThuc, 5, '.', '') . '%';
    $phanTon[] = $hang;
    $batDau = $ketThuc;
}
?>

<div class="page-heading">
    <div><span class="eyebrow">BÁO CÁO KHO</span>
        <h1>Báo cáo nhập – xuất – tồn kho</h1>
    </div>
</div>

<section class="panel">
    <h2>Tiêu chí thống kê</h2>

    <?php foreach ($duLieu['loi'] as $loi): ?>
    <p class="notice error" role="alert"><?= e($loi) ?></p>
    <?php endforeach;
?>

    <?php if ($duLieu['thongBao'] !== ''): ?>
    <p class="notice info"><?= e($duLieu['thongBao']) ?></p>
    <?php endif;
?>

    <form method="get" action="index.php" class="filter-grid">
        <input type="hidden" name="page" value="bao_cao_nxt">
        <input type="hidden" name="action" value="view">
        <input type="hidden" name="nhom" value="<?= e($duLieu['nhomChon']) ?>">
        <input type="hidden" name="kieu_bieu_do" value="<?= e($duLieu['cheDoBieuDo']) ?>">
        <input type="hidden" name="don_vi" value="<?= e($dvt) ?>">
        <div>
            <label for="maKho">Kho</label>
            <select id="maKho" name="maKho">
                <option value="">Tất cả kho</option>

                <?php foreach ($duLieu['dsKho'] as $kho): ?>
                <option
                    value="<?= e($kho['maKho']) ?>" <?= $duLieu['maKho'] === $kho['maKho'] ? 'selected' : '' ?>><?= e($kho['maKho'].' – '.$kho['tenKho']) ?></option>
                <?php endforeach;
?>

            </select>
        </div>
        <div>
            <label for="maMH">Mặt hàng</label>
            <select id="maMH" name="maMH">
                <option value="">Tất cả mặt hàng</option>

                <?php foreach ($duLieu['dsMatHang'] as $hang): ?>
                <option
                    value="<?= e($hang['maMH']) ?>" <?= $duLieu['maMH'] === $hang['maMH'] ? 'selected' : '' ?>><?= e($hang['maMH'].' – '.$hang['tenMH'].' ('.$hang['dvt'].')') ?></option>
                <?php endforeach;
?>

            </select>
        </div>
        <div>
            <label for="tu_ngay">Từ ngày</label>
            <input id="tu_ngay" name="tu_ngay" type="date" value="<?= e($duLieu['tu_ngay']) ?>" required>
        </div>
        <div>
            <label for="den_ngay">Đến ngày</label>
            <input id="den_ngay" name="den_ngay" type="date" value="<?= e($duLieu['den_ngay']) ?>" required>
        </div>
        <div class="filter-actions">
            <button class="button" type="submit">Xem báo cáo</button>
        </div>
    </form>
</section>


<section class="panel nxt-dashboard">
    <div class="section-heading">
        <div>
            <h2>Nhập – xuất theo thời gian</h2>
            <p class="muted help">Chọn nhóm để so sánh lượng giao dịch trong phạm vi kho, mặt hàng và ngày đang lọc.</p>
        </div>
        <div class="chart-legend"><span><i class="legend-in"></i>Nhập</span><span><i class="legend-out"></i>Xuất</span></div>
    </div>

    <form method="get" action="index.php" class="nxt-chart-controls">
        <input type="hidden" name="page" value="bao_cao_nxt">
        <input type="hidden" name="action" value="view">
        <?php foreach (['maKho', 'maMH', 'tu_ngay', 'den_ngay'] as $cot): ?>
        <input type="hidden" name="<?= e($cot) ?>" value="<?= e($duLieu[$cot]) ?>">
        <?php endforeach; ?>
        <div class="nxt-group-picker" role="group" aria-label="Nhóm mặt hàng">
            <?php foreach ($duLieu['nhomHang'] as $maNhom => $nhom): ?>
            <button type="submit" name="nhom" value="<?= e($maNhom) ?>"
                class="nxt-group-button <?= $maNhom === $duLieu['nhomChon'] ? 'is-active' : '' ?>"
                aria-pressed="<?= $maNhom === $duLieu['nhomChon'] ? 'true' : 'false' ?>"
                <?= $duLieu['maMH'] !== '' && $maNhom !== $duLieu['nhomChon'] ? 'disabled' : '' ?>>
                <?= e($nhom['ten']) ?> <span>(<?= count($nhom['hang']) ?>)</span>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="nxt-chart-options">
            <label>Chế độ biểu đồ
                <select name="kieu_bieu_do">
                    <option value="ma_hang" <?= $duLieu['cheDoBieuDo'] === 'ma_hang' ? 'selected' : '' ?>>Theo mã hàng</option>
                    <option value="thoi_gian" <?= $duLieu['cheDoBieuDo'] === 'thoi_gian' ? 'selected' : '' ?>>Theo thời gian</option>
                </select>
            </label>
            <label>Đơn vị tính
                <select name="don_vi">
                    <?php foreach ($duLieu['donViBieuDo'] as $donVi): ?>
                    <option value="<?= e($donVi) ?>" <?= $donVi === $dvt ? 'selected' : '' ?>><?= e($donVi) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="button secondary" type="submit" name="nhom" value="<?= e($duLieu['nhomChon']) ?>">Áp dụng</button>
        </div>
    </form>
    <?php if (count($duLieu['donViBieuDo']) > 1): ?>
    <p class="notice info">Nhóm có nhiều đơn vị tính. Biểu đồ chỉ cộng các mặt hàng thuộc đơn vị đang chọn.</p>
    <?php endif; ?>
    <?php if ($duLieu['maMH'] !== ''): ?>
    <p class="muted help">Đang lọc riêng mã <?= e($duLieu['maMH']) ?>. Đổi mặt hàng ở phần Tiêu chí thống kê để xem toàn nhóm.</p>
    <?php endif; ?>
    <h3><?= e($duLieu['nhomHang'][$duLieu['nhomChon']]['ten']) ?> - <?= e($dvt) ?></h3>
    <?php if (!$cotBieuDo): ?>
    <p class="empty">Không phát sinh nhập hoặc xuất trong phạm vi đang chọn.</p>
    <?php else: ?>
    <p class="muted help">Trục Y: số lượng (<?= e($dvt) ?>).
        <?php if ($duLieu['cheDoBieuDo'] === 'thoi_gian'): ?>
        Gộp theo <?= e(['ngay' => 'ngày', 'tuan' => 'tuần bắt đầu thứ Hai', 'thang' => 'tháng'][$duLieu['mocThoiGian']]) ?>; chỉ tính giao dịch nằm trong khoảng ngày lọc.
        <?php else: ?>
        Mỗi mã là tổng nhập/xuất trong khoảng ngày lọc.
        <?php endif; ?>
    </p>
    <div class="nxt-chart">
        <div class="nxt-chart-axis" aria-hidden="true">
            <?php for ($i = 4; $i >= 0; $i--): ?>
            <span><?= e(dinhDangSoLuong(number_format($buoc * $i, 3, '.', ''))) ?></span>
            <?php endfor; ?>
        </div>
        <div class="nxt-chart-scroll" tabindex="0" aria-label="Biểu đồ cột, có thể cuộn ngang">
            <div class="nxt-chart-plot">
                <?php foreach ($cotBieuDo as $cot): ?>
                <div class="nxt-chart-column" tabindex="0" title="<?= e($cot['nhan'] . ' - ' . $cot['ten'] . ' — Nhập: ' . dinhDangSoLuong($cot['slNhap']) . ' ' . $dvt . '; Xuất: ' . dinhDangSoLuong($cot['slXuat']) . ' ' . $dvt) ?>">
                    <div class="nxt-chart-bars">
                        <?php foreach (['slNhap' => 'in', 'slXuat' => 'out'] as $cotSL => $mau): ?>
                        <?php if (bccomp($cot[$cotSL], '0', 3) > 0): ?>
                        <span class="nxt-chart-bar nxt-chart-bar--<?= $mau ?>"
                            style="height:<?= e(number_format((float)$cot[$cotSL] / $tran * 100, 5, '.', '')) ?>%"></span>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <span class="nxt-chart-tick"><?= e($cot['nhan']) ?></span>
                    <span class="sr-only">Nhập: <?= e(dinhDangSoLuong($cot['slNhap']) . ' ' . $dvt) ?>; Xuất: <?= e(dinhDangSoLuong($cot['slXuat']) . ' ' . $dvt) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <p class="muted help">Di chuột hoặc chọn cột để xem tên và số lượng. Tổng nhóm là tổng giao dịch, không có nghĩa các mã hàng thay thế cho nhau.</p>
    <details class="nxt-chart-detail">
        <summary>Số liệu theo mã hàng (<?= count($duLieu['tongTheoMa']) ?>)</summary>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th class="number-cell">Nhập</th><th class="number-cell">Xuất</th></tr></thead>
                <tbody>
                    <?php foreach ($duLieu['tongTheoMa'] as $ma => $dong): ?>
                    <tr><td><?= e($ma) ?></td><td><?= e($dong['ten']) ?></td><td><?= e($dvt) ?></td>
                        <td class="number-cell report-number-in"><?= e(dinhDangSoLuong($dong['slNhap'])) ?></td>
                        <td class="number-cell report-number-out"><?= e(dinhDangSoLuong($dong['slXuat'])) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
    <details class="nxt-chart-detail">
        <summary>Đối chiếu phát sinh theo ngày và mã hàng</summary>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Ngày</th><th>Mã hàng</th><th>Tên hàng</th><th>ĐVT</th><th class="number-cell">Nhập</th><th class="number-cell">Xuất</th></tr></thead>
                <tbody>
                    <?php foreach ($duLieu['chiTietNgay'] as $dong): ?>
                    <tr><td><?= e(date('d/m/Y', strtotime($dong['ngay']))) ?></td><td><?= e($dong['maMH']) ?></td><td><?= e($dong['tenMH']) ?></td><td><?= e($dvt) ?></td>
                        <td class="number-cell report-number-in"><?= e(dinhDangSoLuong($dong['slNhap'])) ?></td>
                        <td class="number-cell report-number-out"><?= e(dinhDangSoLuong($dong['slXuat'])) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Cơ cấu tồn cuối kỳ - <?= e($duLieu['nhomHang'][$duLieu['nhomChon']]['ten']) ?></h2>
    <p class="muted help">Cùng nhóm và đơn vị đang chọn: <?= e($dvt) ?>. Tỷ lệ tính từ tồn cuối kỳ, cộng cùng mã ở các kho trong bộ lọc.</p>
    <?php if (!$phanTon): ?>
    <p class="empty">Không có tồn cuối kỳ dương trong nhóm đang chọn.</p>
    <?php else: ?>
    <div class="inventory-pie-card__body nxt-pie-body">
        <div class="inventory-pie-wrap">
            <div class="inventory-pie" role="img" aria-label="Cơ cấu tồn theo mặt hàng, chi tiết ở chú giải"
                style="background:conic-gradient(<?= e(implode(',', $cacMien)) ?>)"></div>
            <span class="inventory-pie-center">100%</span>
        </div>
        <ul class="inventory-pie-legend">
            <?php foreach ($phanTon as $hang): ?>
            <li>
                <i style="background:<?= e($hang['mau']) ?>"></i>
                <span><strong><?= e($hang['maMH']) ?></strong><small><?= e($hang['tenMH']) ?></small></span>
                <span class="inventory-pie-percent"><?= e(number_format($hang['tyLe'], 2, ',', '.')) ?>%</span>
                <small><?= e(dinhDangSoLuong($hang['soLuong']) . ' ' . $dvt) ?></small>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="section-heading">
        <h2>Bảng nhập – xuất – tồn</h2><span class="muted"><?= e(dinhDangNgayGio($duLieu['tu_ngay'])) ?> – <?= e(dinhDangNgayGio($duLieu['den_ngay'])) ?></span>
    </div>
    <div class="table-scroll">
        <table class="inventory-report-table">
            <thead>
                <tr>
                    <th>Mã hàng</th>
                    <th>Tên hàng</th>
                    <th>ĐVT</th>
                    <th>Kho</th>
                    <th class="number-cell">Tồn đầu kỳ</th>
                    <th class="number-cell">Nhập</th>
                    <th class="number-cell">Xuất</th>
                    <th class="number-cell">Điều chỉnh</th>
                    <th class="number-cell">Tồn cuối kỳ</th>
                </tr>
            </thead>
            <tbody>

                <?php if (!$duLieu['bang']): ?>
                <tr>
                    <td colspan="9" class="empty">Không có dữ liệu phù hợp.</td>
                </tr>

                <?php else: foreach ($duLieu['bang'] as $dong): ?>

                <tr>
                    <td><span class="document-code"><?= e($dong['maMH']) ?></span>
                    </td>
                    <td><?= e($dong['tenMH']) ?></td>
                    <td><?= e($dong['dvt']) ?></td>
                    <td><?= e($dong['maKho'].' – '.$dong['tenKho']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($dong['tonDau'])) ?></td>
                    <td class="number-cell report-number-in"><?= e(dinhDangSoLuong($dong['slNhap'])) ?></td>
                    <td class="number-cell report-number-out"><?= e(dinhDangSoLuong($dong['slXuat'])) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($dong['slDieuChinh'])) ?></td>
                    <td class="number-cell"><strong><?= e(dinhDangSoLuong($dong['tonCuoi'])) ?></strong>
                    </td>
                </tr>

                <?php endforeach;
endif;
?>

            </tbody>
        </table>
    </div>
    <p class="muted help">Mỗi dòng được tính riêng theo kho, mặt hàng và đơn vị tính.</p>
</section>
