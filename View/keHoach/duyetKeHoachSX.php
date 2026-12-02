<?php
defined('ALPHAONE') || exit;
$nhanTrangThai = [
    'CHO_DUYET' => 'Chờ duyệt',
    'TU_CHOI' => 'Từ chối',
    'CHO_BO_SUNG_NL' => 'Chờ bổ sung nguyên liệu',
    'HOAN_THANH' => 'Hoàn thành',
    'SAN_SANG_SX' => 'Sẵn sàng sản xuất'
];
$lopTrangThai = [
    'SAN_SANG_SX' => 'success',
    'HOAN_THANH' => 'success',
    'TU_CHOI' => 'danger',
    'CHO_DUYET' => 'warning',
    'CHO_BO_SUNG_NL' => 'info'
];
?>

<div class="page-heading">
    <div><span class="eyebrow">KẾ HOẠCH SẢN XUẤT</span>
        <h1>Duyệt kế hoạch sản xuất</h1>
    </div>
    <a class="button secondary" href="index.php?page=duyet_ke_hoach&amp;action=template">Tải mẫu Excel</a>
</div>

<?php
if ($duLieu['thongBao']): ?>
<p class="notice success" role="status"><?= e($duLieu['thongBao']) ?></p>
<?php
endif;
?>

<?php
if (!$duLieu['coNguoiXuLy']): ?>
<p class="notice warning">Chức năng xử lý kế hoạch hiện chưa sẵn sàng. Vui lòng thử lại sau.</p>
<?php
endif;
?>

<?php
foreach ($duLieu['loi'] as $thongBao): ?>
<p class="notice error" role="alert"><?= e($thongBao) ?></p>
<?php
endforeach;
?>

<?php
if ($duLieu['chiTietLoi']): ?>
<div class="notice error">
    <ul class="compact-list">

        <?php
foreach ($duLieu['chiTietLoi'] as $dong): ?>
        <li><?= e($dong) ?></li>
        <?php
endforeach;
?>

    </ul>
</div>
<?php
endif;
?>

<?php
foreach ($duLieu['maTrung'] as $maTrung): ?>
<p><a href="index.php?page=duyet_ke_hoach&amp;maKHSX=<?= e(rawurlencode($maTrung)) ?>">Mở kế hoạch đã có: <?= e($maTrung) ?></a>
</p>
<?php
endforeach;
?>

<?php if (!$chiTietPhieu): ?>

<?php include __DIR__.'/frmNhapKHSXExcel.php'; ?>

<section class="panel">
    <div class="section-heading">
        <h2>Danh sách kế hoạch</h2>
        <span class="muted"><?= e(count($duLieu['dsKeHoach'])) ?> kế hoạch phù hợp</span>
    </div>
    <form method="get" action="index.php" class="filter-grid compact-filter">
        <input type="hidden" name="page" value="duyet_ke_hoach">
        <input type="hidden" name="action" value="view">
        <div>
            <label for="tu_khoa">Mã KHSX, đơn hàng hoặc khách hàng</label>
            <input id="tu_khoa" name="tu_khoa" maxlength="80" value="<?= e($duLieu['boLoc']['tuKhoa']) ?>">
        </div>
        <div>
            <label for="trang_thai">Trạng thái</label>
            <select id="trang_thai" name="trang_thai">
                <option value="">Tất cả trạng thái</option>

                <?php foreach ($nhanTrangThai as $maTrangThai => $tenTrangThai): ?>

                <option
                    value="<?= e($maTrangThai) ?>" <?= $duLieu['boLoc']['trangThai'] === $maTrangThai ? 'selected' : '' ?>><?= e($tenTrangThai) ?></option>

                <?php endforeach;
?>

            </select>
        </div>
        <div class="filter-actions">
            <a class="button secondary" href="index.php?page=duyet_ke_hoach">Bỏ lọc</a>
            <button class="button" type="submit">Tìm kiếm</button>
        </div>
    </form>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã KHSX</th>
                    <th>Đơn hàng</th>
                    <th>Khách hàng</th>
                    <th>Thời gian</th>
                    <th>Chi tiết</th>
                    <th>Trạng thái</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>

                <?php
if (!$duLieu['dsKeHoach']): ?>
                <tr>
                    <td colspan="7" class="empty">Chưa có kế hoạch sản xuất.</td>
                </tr>
                <?php
endif;
?>

                <?php
foreach ($duLieu['dsKeHoach'] as $keHoach): ?>

                <tr>
                    <td><strong><?= e($keHoach['maKHSX']) ?></strong><br><small class="muted">Lập <?= e($keHoach['ngayLap']) ?></small>
                    </td>
                    <td><?= e($keHoach['maDH']) ?></td>
                    <td><?= e($keHoach['tenKH']) ?></td>
                    <td><?= e($keHoach['ngayBD'] ?: '—') ?> → <?= e($keHoach['ngayHT'] ?: '—') ?></td>
                    <td><?= e($keHoach['soDong']) ?> dòng - <?= e(dinhDangSoLuong($keHoach['tongSLSX'])) ?></td>
                    <td><?php hienThiTrangThai($keHoach['trangThai'], $nhanTrangThai[$keHoach['trangThai']] ?? $keHoach['trangThai']); ?>
                    </td>
                    <td><a
                        href="index.php?page=duyet_ke_hoach&amp;action=view&amp;maKHSX=<?= e(rawurlencode($keHoach['maKHSX'])) ?>">Xem chi tiết</a>
                    </td>
                </tr>

                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php
if ($duLieu['chiTiet']): $ct = $duLieu['chiTiet'];
?>

<section class="panel detail-panel">
    <div class="section-heading">
        <h2>Chi tiết <?= e($ct['maKHSX']) ?></h2>
        <?php hienThiTrangThai($ct['trangThai'], $nhanTrangThai[$ct['trangThai']] ?? $ct['trangThai']); ?>
    </div>
    <div class="info-grid">
        <div><small>Ngày lập</small><strong><?= e($ct['ngayLap']) ?></strong>
        </div>
        <div><small>Thời gian SX</small><strong><?= e($ct['ngayBD'] ?: '—') ?> → <?= e($ct['ngayHT'] ?: '—') ?></strong>
        </div>
        <div><small>Đơn hàng</small><strong><?= e($ct['maDH']) ?> - <?= e($ct['tenDonHang'] ?: 'Đơn hàng sản xuất') ?></strong>
        </div>
        <div><small>Khách hàng</small><strong><?= e($ct['tenKH']) ?> (<?= e($ct['maKH']) ?>)</strong>
        </div>
        <div><small>Liên hệ</small><strong><?= e($ct['sdt'] ?: '—') ?></strong>
        </div>
        <div><small>Người xử lý</small><strong><?= e($ct['nguoiXuLy'] ?: 'Chưa xử lý') ?></strong>
        </div>
        <div><small>Thời gian xử lý</small><strong><?= e($ct['tgXL'] ?: '—') ?></strong>
        </div>
        <div><small>Ngày đặt / hạn giao</small><strong><?= e($ct['ngayDat']) ?> / <?= e($ct['hanGiao'] ?: '—') ?></strong>
        </div>
        <div><small>Địa chỉ khách hàng</small><strong><?= e($ct['diaChi'] ?: '—') ?></strong>
        </div>
    </div>

    <?php
if ($ct['ghiChu']): ?>
    <p><strong>Ghi chú:</strong> <?= e($ct['ghiChu']) ?></p>
    <?php
endif;
?>

    <?php
if ($ct['lyDoTC']): ?>
    <p class="notice error"><strong>Lý do từ chối:</strong> <?= e($ct['lyDoTC']) ?></p>
    <?php
endif;
?>

    <h3>Sản phẩm và xưởng</h3>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>ĐVT</th>
                    <th>SL đặt</th>
                    <th>SL sản xuất</th>
                    <th>Xưởng</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($ct['chiTiet'] as $dong): ?>
                <tr>
                    <td><?= e($dong['maMH']) ?> - <?= e($dong['tenMH']) ?></td>
                    <td><?= e($dong['dvt']) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slDat'])) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slSX'])) ?></td>
                    <td><?= e($dong['maX']) ?> - <?= e($dong['tenX']) ?></td>
                    <td><?= e($dong['ghiChu'] ?: '—') ?></td>
                </tr>
                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>

    <h3>Định mức theo sản phẩm</h3>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Dòng KHSX</th>
                    <th>Sản phẩm</th>
                    <th>Nguyên liệu</th>
                    <th>Định mức / 1 sản phẩm</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($ct['dinhMuc'] as $dong): ?>
                <tr>
                    <td><?= e($dong['maCTKHSX']) ?></td>
                    <td><?= e($dong['maMHSP']) ?></td>
                    <td><?= e($dong['maMHNL']) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slCan'])) ?></td>
                </tr>
                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>
    <h3>Nhu cầu nguyên liệu tại thời điểm xem</h3>

    <?php
if ($ct['thieuDinhMuc']): ?>
    <p class="notice error">Có sản phẩm chưa có định mức; không thể duyệt kế hoạch.</p>
    <?php
endif;
?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>ĐVT</th>
                    <th>Tổng cần</th>
                    <th>Tồn khả dụng</th>
                    <th>Thiếu</th>
                </tr>
            </thead>
            <tbody>

                <?php
if (!$ct['nguyenLieu']): ?>
                <tr>
                    <td colspan="5" class="empty">Chưa xác định được nhu cầu nguyên liệu.</td>
                </tr>
                <?php
endif;
?>

                <?php
foreach ($ct['nguyenLieu'] as $dong): ?>
                <tr>
                    <td><?= e($dong['maMHNL']) ?> - <?= e($dong['tenMH']) ?></td>
                    <td><?= e($dong['dvt']) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slCan'])) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slTon'])) ?></td>
                    <td class="<?= bccomp((string)$dong['slThieu'], '0', 3) > 0 ? 'number-danger' : '' ?>"><?= e(dinhDangSoLuong($dong['slThieu'])) ?></td>
                </tr>
                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>
    <p class="help muted">Tồn khả dụng = tồn ở kho nguyên liệu hoạt động − lượng đã điều phối chờ xuất. Hệ thống kiểm tra lại tồn nguyên liệu khi bạn duyệt kế hoạch.</p>

    <?php
if ($ct['boSung']): ?>
    <h3>Đơn bổ sung đã tạo khi duyệt</h3>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Đơn</th>
                    <th>Nguyên liệu</th>
                    <th>Cần</th>
                    <th>Tồn lúc duyệt</th>
                    <th>Thiếu</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($ct['boSung'] as $dong): ?>
                <tr>
                    <td><?= e(maDonBoSungHienThi($dong['maDBS'])) ?></td>
                    <td><?= e($dong['maMHNL']) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slCan'])) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slTon'])) ?></td>
                    <td><?= e(dinhDangSoLuong($dong['slThieu'])) ?></td>
                    <td><?php hienThiTrangThai($dong['trangThai']); ?></td>
                </tr>
                <?php
endforeach;
?>

            </tbody>
        </table>
    </div>
    <?php
endif;
?>

    <?php
if ($ct['trangThai'] === 'CHO_DUYET' && $duLieu['coNguoiXuLy']): ?>

    <div class="decision-grid">
        <form
            method="post"
            action="index.php?page=duyet_ke_hoach&amp;action=approve"
            class="approval-form" onsubmit="return confirm('Xác nhận duyệt kế hoạch này?')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="maKHSX" value="<?= e($ct['maKHSX']) ?>">
            <div class="decision-copy"><strong>Phê duyệt kế hoạch</strong>
                <p class="muted">Kiểm tra thông tin và nhu cầu nguyên liệu trước khi xác nhận.</p>
            </div>
            <button class="button" type="submit" <?= $ct['thieuDinhMuc'] ? 'disabled' : '' ?>>Duyệt kế hoạch</button>
        </form>
        <form
            method="post"
            action="index.php?page=duyet_ke_hoach&amp;action=reject"
            class="reject-form" onsubmit="return confirm('Xác nhận từ chối kế hoạch này?')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="maKHSX" value="<?= e($ct['maKHSX']) ?>">
            <div>
                <label for="lyDoTC">Lý do từ chối</label><textarea id="lyDoTC" name="lyDoTC" rows="3" maxlength="500" placeholder="Nhập lý do nếu từ chối kế hoạch…" required></textarea>
            </div>
            <div class="reject-actions">
                <button class="button danger" type="submit">Từ chối</button>
            </div>
        </form>
    </div>

    <?php
else: ?>
    <p class="notice info"><?= $ct['trangThai'] === 'CHO_DUYET' ? 'Chức năng xử lý kế hoạch hiện chưa sẵn sàng.' : 'Kế hoạch đã được xử lý; màn hình chỉ cho xem.' ?></p>
    <?php
endif;
?>

</section>

<?php
endif;
?>

