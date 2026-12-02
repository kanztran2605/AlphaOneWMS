<?php
defined('ALPHAONE') || exit;
$loc = $duLieu['loc'];
$tenLoai = $loc['loai'] === 'nhap' ? 'nhập' : 'xuất';
$trangThaiPhieu = [
    'DA_XAC_NHAN' => 'Đã xác nhận',
    'CHO_XAC_NHAN' => 'Chờ xác nhận',
    'HUY' => 'Đã hủy'
];
$query = [
    'page' => $duLieu['pageTraCuu'],
    'loai' => $loc['loai'],
    'che_do' => $loc['che_do']
];
?>

<div class="page-heading">
    <div><span class="eyebrow">CHỨNG TỪ KHO</span>
        <h1><?= $loc['che_do'] === 'lich_su'?'Lịch sử ':'Phiếu ' ?><?= e($tenLoai) ?> kho</h1>
    </div>
</div>

<?php
if ($duLieu['message'] !== ''): ?>
<p class="notice success" role="status"><?= e($duLieu['message']) ?></p>
<?php
endif;
?>

<?php
foreach ($duLieu['loi'] as $loi): ?>
<p class="notice error" role="alert"><?= e($loi) ?></p>
<?php
endforeach;
?>

<?php if (!$chiTietPhieu): ?>

<div class="form-tools">

    <?php
if ($duLieu['pageTraCuu'] === 'lich_su_nhap_xuat'): ?>

    <a class="button <?= $loc['loai'] === 'nhap'?'':'secondary' ?>" href="index.php?page=lich_su_nhap_xuat&amp;loai=nhap">Lịch sử nhập kho</a>
    <a class="button <?= $loc['loai'] === 'xuat'?'':'secondary' ?>" href="index.php?page=lich_su_nhap_xuat&amp;loai=xuat">Lịch sử xuất kho</a>

    <?php
endif;
?>

    <a
        class="button secondary"
        href="index.php?<?= e(http_build_query(['page' => $duLieu['pageTraCuu'], 'loai' => $loc['loai'], 'che_do' => $loc['che_do'] === 'lich_su'?'chung_tu':'lich_su'])) ?>"><?= $loc['che_do'] === 'lich_su'?'Xem tất cả chứng từ':'Chỉ xem phiếu đã xác nhận' ?></a>
</div>
<section class="panel">
    <form method="get" action="index.php" class="filter-grid">

        <?php
foreach ($query as $cot => $giaTri): ?>
        <input type="hidden" name="<?= e($cot) ?>" value="<?= e($giaTri) ?>">
        <?php
endforeach;
?>

        <div>
            <label for="maMH">Mã hàng</label>
            <input id="maMH" name="maMH" maxlength="20" value="<?= e($loc['maMH']) ?>">
        </div>
        <div>
            <label for="maLo">Mã lô</label>
            <input id="maLo" name="maLo" maxlength="20" value="<?= e($loc['maLo']) ?>">
        </div>
        <div>
            <label for="maKho">Kho <?= e($tenLoai) ?></label>
            <select id="maKho" name="maKho">
                <option value="">Tất cả kho được phép</option>

                <?php
foreach ($duLieu['dsKho'] as $kho): ?>
                <option
                    value="<?= e($kho['maKho']) ?>" <?= $loc['maKho'] === $kho['maKho']?'selected':'' ?>><?= e($kho['maKho'].' - '.$kho['tenKho']) ?></option>
                <?php
endforeach;
?>

            </select>
        </div>
        <div>
            <label for="tu_ngay">Từ ngày</label>
            <input id="tu_ngay" type="date" name="tu_ngay" value="<?= e($loc['tu_ngay']) ?>">
        </div>
        <div>
            <label for="den_ngay">Đến ngày</label>
            <input id="den_ngay" type="date" name="den_ngay" value="<?= e($loc['den_ngay']) ?>">
        </div>

        <?php
if ($loc['che_do'] === 'chung_tu'): ?>
        <div>
            <label for="trangThai">Trạng thái phiếu</label>
            <select id="trangThai" name="trangThai">
                <option value="">Tất cả trạng thái</option>

                <?php
foreach ($trangThaiPhieu as $ma => $ten): ?>
                <option value="<?= e($ma) ?>" <?= $loc['trangThai'] === $ma?'selected':'' ?>><?= e($ten) ?></option>
                <?php
endforeach;
?>
            </select>
        </div>
        <?php
endif;
?>

        <div class="filter-actions"><a class="button secondary" href="index.php?<?= e(http_build_query($query)) ?>">Bỏ lọc</a>
            <button class="button" type="submit">Tìm kiếm</button>
        </div>
    </form>
    <p class="help muted">Không chọn tiêu chí để xem tất cả trong phạm vi quyền. Lịch sử chỉ tính phiếu đã xác nhận; phiếu chờ/hủy có ở mục tất cả chứng từ.</p>
</section>

<?php endif;
?>

<?php
if ($duLieu['chiTiet']): $ct = $duLieu['chiTiet'];
?>

<section class="panel detail-panel">
    <h2>Phiếu <?= e($ct['maPhieu']) ?></h2>
    <div class="info-grid">
        <div><small>Ngày <?= e($tenLoai) ?></small><strong><?= e(dinhDangNgayGio($ct['ngay'])) ?></strong>
        </div>
        <div><small>Kho</small><strong><?= e($ct['maKho'].' - '.$ct['tenKho']) ?></strong>
        </div>
        <div><small>Loại / trạng thái</small><strong class="type-status-group"><?php hienThiLoaiNghiepVuKho($ct['loai']); ?> <?php hienThiTrangThai($ct['trangThai']); ?></strong>
        </div>
        <div><small>Người lập</small><strong><?= e(tenTaiKhoanHienThi($ct['maTKLap'], $ct['nguoiLap'])) ?></strong>
        </div>
        <div><small>Phiếu nguồn</small><strong><?= e($ct['maNguon']) ?></strong>
        </div>

        <?php
if ($ct['maNCC']): ?>
        <div><small>Nhà cung cấp</small><strong><?= e($ct['maNCC'].' - '.$ct['tenNCC']) ?></strong>
        </div>
        <?php
endif;
?>

        <?php
if ($ct['maKHSX']): ?>
        <div><small>Kế hoạch sản xuất</small><strong><?= e($ct['maKHSX']) ?></strong>
        </div>
        <?php
endif;
?>

        <?php
if ($ct['maDH']): ?>
        <div><small>Đơn hàng</small><strong><?= e($ct['maDH']) ?></strong>
        </div>
        <?php
endif;
?>

    </div>
    <p>Ghi chú: <?= e($ct['ghiChu'] ?: 'Không có') ?></p>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã hàng / tên hàng</th>
                    <th>Lô</th>
                    <th>Vị trí</th>
                    <th>ĐVT</th>
                    <th>Số lượng <?= e($tenLoai) ?></th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($ct['chiTiet'] as $dong): ?>
                <tr>
                    <td><?= e($dong['maMH'].' - '.$dong['tenMH']) ?></td>
                    <td><?= e($dong['maLo']) ?></td>
                    <td><?php hienThiViTriKho($dong['maKho'], $dong['maVTK'], $dong['khuVuc'], null, '', $ct['tenKho']); ?></td>
                    <td><?= e($dong['dvt']) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($dong['soLuong'])) ?></td>
                </tr>
                <?php
endforeach;
?>

                <?php
if (!$ct['chiTiet']): ?>
                <tr>
                    <td colspan="5">Phiếu chưa có chi tiết thuộc kho này.</td>
                </tr>
                <?php
endif;
?>
            </tbody>
        </table>
    </div>
</section>

<?php
endif;
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Kết quả tra cứu</h2>

    <?php
if (!$duLieu['dsPhieu'] && !$duLieu['loi']): ?>
    <p class="notice info">Không tìm thấy lịch sử <?= e($tenLoai) ?> kho phù hợp với tiêu chí tìm kiếm.</p>
    <?php
endif;
?>

    <p class="muted"><?= e(dinhDangSoLuong($duLieu['tong'])) ?> dòng kết quả; trang <?= e($duLieu['trang']) ?>/<?= e($duLieu['soTrang']) ?>.</p>
    <div class="table-scroll">
        <table class="warehouse-history-table">
            <thead>
                <tr>
                    <th>Phiếu / ngày</th>
                    <th>Kho</th>
                    <th>Hàng hóa / lô</th>
                    <th>Vị trí</th>
                    <th>Số lượng</th>
                    <th>Loại / trạng thái</th>
                    <th>Người lập</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($duLieu['dsPhieu'] as $dong): $url = $query+['id' => $dong['maPhieu'], 'nguon' => $dong['maNguon']];
?>

                <tr>
                    <td><a
                        class="document-code"
                        href="index.php?<?= e(http_build_query($url)) ?>"><?= e($dong['maPhieu']) ?></a><small
                        class="table-subline"><?= e(dinhDangNgayGio($dong['ngay'])) ?></small>
                    </td>
                    <td><?= e($dong['maKho'].' - '.$dong['tenKho']) ?></td>
                    <td><span class="item-summary"><?= e(($dong['maMH'] ?? '').' - '.($dong['tenMH'] ?? 'Chưa có chi tiết')) ?></span><small class="table-subline">Lô <?= e($dong['maLo']) ?></small>
                    </td>
                    <td><?php hienThiViTriKho($dong['maKho'], $dong['maVTK'], $dong['khuVuc'], null, '', $dong['tenKho']); ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($dong['soLuong'])) ?> <small><?= e($dong['dvt']) ?></small>
                    </td>
                    <td><span class="type-status-group"><?php hienThiLoaiNghiepVuKho($dong['loai']); ?> <?php hienThiTrangThai($dong['trangThai']); ?></span>
                    </td>
                    <td><?= e(tenTaiKhoanHienThi($dong['maTKLap'], $dong['nguoiLap'])) ?></td>
                </tr>

                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>
    <div class="form-actions">

        <?php
foreach ([-1 => 'Trang trước', 1 => 'Trang sau'] as $buoc => $ten): $trang = $duLieu['trang']+$buoc;
if ($trang >= 1 && $trang <= $duLieu['soTrang']): $url = $query;
foreach (['maMH', 'maLo', 'maKho', 'tu_ngay', 'den_ngay', 'trangThai'] as $cot) {
    $url[$cot] = $loc[$cot];
}
$url['trang'] = $trang;
?>

        <a class="button secondary" href="index.php?<?= e(http_build_query($url)) ?>"><?= e($ten) ?></a>
        <?php
endif;
endforeach;
?>
    </div>
</section>

<?php endif;
?>

