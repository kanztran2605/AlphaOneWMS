<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
?>

<?php
$trangNghiepVu = 'dieu_phoi_nhap';
$loaiNghiepVu = 'thanh_pham';
$tieuDeNghiepVu = 'Điều phối yêu cầu nhập thành phẩm';
include __DIR__.'/../dungChung/tieuDeNghiepVu.php';
?>

<?php
if(!empty($duLieu['phieu'])): $p = $duLieu['phieu'];
include __DIR__.'/../yeuCau/chiTietYCNhapTP.php';
?>

<section class="panel">
    <h2>Kho nhận và sức chứa (đơn vị bút)</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Kho</th>
                    <th>Còn chỗ vật lý</th>
                    <th>Đã giữ chỗ</th>
                    <th>Còn nhận mới</th>
                    <th>Vị trí phù hợp / giới hạn</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach($duLieu['dsKho'] ?? [] as $k): ?>
                <tr>
                    <td><?= e($k['maKho'].' — '.$k['tenKho']) ?></td>
                    <?php
if(isset($k['loi'])): ?>
                    <td colspan="4"><?= e($k['loi']) ?></td>
                    <?php
else: ?>
                    <td><?= e($k['trong']) ?></td>
                    <td><?= e($k['giuCho']) ?></td>
                    <td><?= e($k['khaDung']) ?></td>
                    <td>
                        <?php
foreach($k['viTri'] as $v): ?>
                        <?php hienThiViTriKho($v['maKho'], $v['maVTK'], $v['khuVuc'], $v['conLai'], 'bút', $k['tenKho']); ?>
                        <?php
endforeach;
?>
                    </td>
                    <?php
endif;
?>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>

    <?php
if($p['trangThai'] === 'CHO_DIEU_PHOI'): ?>

    <form method="post" action="index.php?page=dieu_phoi_nhap&amp;action=preview">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($p['maPYCN']) ?>">
        <h3>Phân bổ đúng lượng QC đạt của từng dòng</h3>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Chi tiết / lô / QC đạt</th>
                        <th>Kho</th>
                        <th>Số phân bổ</th>
                        <th>
                        </th>
                    </tr>
                </thead>
                <tbody data-rows>

                    <?php
$rows = $duLieu['post']['phanBo'] ?? $duLieu['dongMacDinh'];
if(!is_array($rows)) {
    $rows = [];
}
foreach(array_values($rows) as $i => $r): if(!is_array($r)) {
    continue;
}
?>

                    <tr>
                        <td>
                            <select name="phanBo[<?= $i ?>][ct]">
                                <?php
foreach($p['chiTiet'] as $ct): ?>
                                <option
                                    value="<?= e($ct['maCTYN']) ?>" <?= ($r['ct'] ?? '') === $ct['maCTYN']?'selected':'' ?>><?= e($ct['maCTYN'].' / '.$ct['maLo'].' / đạt '.dinhDangSoLuong($ct['slDat'] ?? '?')) ?></option>
                                <?php
endforeach;
?>
                            </select>
                        </td>
                        <td>
                            <select name="phanBo[<?= $i ?>][kho]">
                                <option value="">Chọn kho (để trống khi lượng 0)</option>
                                <?php
foreach($duLieu['dsKho'] ?? [] as $k): if(isset($k['loi'])) {
    continue;
}
?>
                                <option
                                    value="<?= e($k['maKho']) ?>" <?= ($r['kho'] ?? '') === $k['maKho']?'selected':'' ?>><?= e($k['maKho'].' — '.$k['tenKho']) ?></option>
                                <?php
endforeach;
?>
                            </select>
                        </td>
                        <td>
                            <input
                                type="number" min="0" step="1"
                                name="phanBo[<?= $i ?>][sl]"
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
            <button class="button secondary" type="button" onclick="tpThemDong(this)">Thêm dòng / kho</button>
        </div>
        <div class="form-actions"><a class="button secondary" href="index.php?page=dieu_phoi_nhap">Hủy</a>
            <button class="button">Kiểm tra bảng phân bổ</button>
        </div>
    </form>

    <?php
if($duLieu['preview'] ?? null): $v = $duLieu['preview'];
?>
    <div class="notice info"><strong>Xác nhận điều phối</strong>
        <p>
            <?php
if(!$v['phanBo']): ?>
            Không có hàng QC đạt; phiếu sẽ chuyển sang trạng thái <?php hienThiTrangThai('KHONG_CO_HANG_DAT'); ?>.
            <?php
endif;
?>

            <?php
foreach($v['phanBo'] as $r): ?>
            <?= e($r['ct'].' → '.$r['kho'].': '.dinhDangSoLuong($r['sl']).' bút; ') ?>
            <?php
endforeach;
?>
        </p>
        <form method="post" action="index.php?page=dieu_phoi_nhap&amp;action=allocate" class="form-actions">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= e($v['id']) ?>">
            <?php
foreach($v['phanBo'] as $i => $r): foreach($r as $key => $val): ?>
            <input type="hidden" name="phanBo[<?= $i ?>][<?= e($key) ?>]" value="<?= e($val) ?>">
            <?php
endforeach;
endforeach;
?>
            <button class="button">Tiến hành điều phối</button>
        </form>
    </div>
    <?php
endif;
?>

    <?php
endif;
?>

    <h3>Các phần đã lưu</h3>
    <table>
        <thead>
            <tr>
                <th>Phần nhập / phiếu nguồn</th>
                <th>Kho</th>
                <th>Giao</th>
                <th>Đã nhập</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($duLieu['dsPhanBo'] ?? [] as $r): ?>
            <tr>
                <td><?= e('Nhập kho '.$r['maKho'].' – '.$r['maPYCN']) ?><br><small><?= e(dinhDangNgayGio($r['ngayDP'])) ?></small></td>
                <td><?= e($r['maKho']) ?></td>
                <td><?= e(dinhDangSoLuong($r['slDieuPhoi'])) ?></td>
                <td><?= e(dinhDangSoLuong($r['slDaNhap'])) ?></td>
                <td><?php hienThiTrangThai($r['trangThai']); ?></td>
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

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Yêu cầu nhập thành phẩm</h2>
    <?php
if(empty($duLieu['dsPhieu'])): ?>
    <p>Không có phiếu chờ điều phối.</p>
    <?php
endif;
?>
    <table>
        <thead>
            <tr>
                <th>Phiếu</th>
                <th>Người lập</th>
                <th>KHSX / Đơn hàng</th>
                <th>Ngày QC</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($duLieu['dsPhieu'] ?? [] as $r): ?>
            <tr>
                <td><a href="index.php?page=dieu_phoi_nhap&amp;id=<?= e($r['maPYCN']) ?>"><?= e($r['maPYCN']) ?></a>
                </td>
                <td><?= e(tenTaiKhoanHienThi($r['maTKLap'], $r['nguoiLap'])) ?></td>
                <td><?php hienThiKeHoachDonHang($r); ?></td>
                <td><?= e($r['ngayKD'] ?? '—') ?></td>
                <td><?php hienThiTrangThai($r['trangThai']); ?></td>
            </tr>
            <?php
endforeach;
?>
        </tbody>
    </table>
</section>

<?php endif;
?>

