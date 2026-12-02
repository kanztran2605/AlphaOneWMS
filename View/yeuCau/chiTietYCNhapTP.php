<?php
defined('ALPHAONE') || exit;
$p = $duLieu['phieu'];
$q = json_decode($p['qcDuLieu'] ?? '', true) ?? [];
$criteria = $duLieu['tieuChi'] ?? null;
?>

<section class="panel">
    <div class="section-heading">
        <h2>Phiếu nguồn <?= e($p['maPYCN']) ?></h2><?php hienThiTrangThai($p['trangThai']); ?>
    </div>
    <div class="info-grid">
        <div>Người lập / ngày<strong><?= e(tenTaiKhoanHienThi($p['maTKLap'], $p['nguoiLap']).' / '.$p['ngayLap']) ?></strong>
        </div>
        <div>KHSX / đơn hàng<strong><?= e($p['maKHSX'].' / '.$p['maDH']) ?></strong>
        </div>
        <div>Xưởng / thành phẩm<strong><?= e($p['maX'].' / '.$p['maMH'].' — '.$p['tenMH']) ?></strong>
        </div>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Chi tiết</th>
                    <th>Lô</th>
                    <th>Yêu cầu</th>
                    <th>QC đạt</th>
                    <th>QC lỗi</th>
                    <th>Kết quả</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach($p['chiTiet'] as $r): ?>
                <tr>
                    <td><?= e($r['maCTYN']) ?></td>
                    <td><?= e($r['maLo']) ?></td>
                    <td><?= e(dinhDangSoLuong($r['slYC'])) ?></td>
                    <td><?= e(dinhDangSoLuong($r['slDat'] ?? 'Chưa QC')) ?></td>
                    <td><?= e(dinhDangSoLuong($r['slLoi'] ?? 'Chưa QC')) ?></td>
                    <td><?= e($r['ketQuaKD']) ?></td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>
    <h3>Kết quả / bản nháp QC</h3>
    <p>QC: <?= e(!empty($p['maTKQC']) ? tenTaiKhoanHienThi($p['maTKQC'], $p['nguoiQC'] ?? '') : 'Chưa hoàn tất') ?> - <?= e($q['thoiGian'] ?? '') ?> - Phiên bản <?= e($p['qcPhienBan'] ?? 0) ?></p>

    <?php
if(($q['tieuChi']['scope'] ?? '') === 'DEMO_ONLY'): ?>
    <p class="notice warning">Bộ tiêu chí minh họa, chưa áp dụng cho kiểm định thực tế.</p>
    <?php
endif;
?>

    <table>
        <thead>
            <tr>
                <th>Chi tiết</th>
                <th>Phân loại</th>
                <th>Số lượng</th>
                <th>Mã/loại lỗi</th>
                <th>Mô tả</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($q['nhom'] ?? [] as $g): ?>
            <tr>
                <td><?= e($g['ct']) ?></td>
                <td><?= e($g['loai']) ?></td>
                <td><?= e(dinhDangSoLuong($g['sl'])) ?></td>
                <td><?= e($g['maLoi']) ?></td>
                <td><?= e($g['moTa']) ?></td>
            </tr>
            <?php
endforeach;
?>
        </tbody>
    </table>

    <?php
if(in_array($taiKhoan['maVT'], ['QC', 'ADMIN'], true) && $page === 'kiem_dinh_thanh_pham' && $p['trangThai'] === 'CHO_KIEM_DINH'): ?>

    <?php
if(!$criteria): ?>
    <p class="notice warning">Chưa có bộ tiêu chí kiểm định được phê duyệt. Vui lòng liên hệ quản trị viên.</p>
    <?php
else: ?>

    <p class="notice info">Đánh giá theo <?= e($criteria['version']) ?>. <?= e($criteria['note'] ?? '') ?></p>
    <details class="panel"><summary>Hướng dẫn kiểm tra từng tiêu chí</summary>

        <?php foreach ($criteria['criteria'] as $criterion): ?>
        <p><strong><?= e($criterion['ten']) ?></strong>: <?= e($criterion['cachKiem'] ?? 'Đối chiếu mẫu kiểm tra được giao.') ?></p>
        <?php endforeach;
?>

    </details>
    <form method="post" action="index.php?page=kiem_dinh_thanh_pham&amp;action=draft">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($p['maPYCN']) ?>">
        <input type="hidden" name="version" value="<?= e($p['qcPhienBan'] ?? 0) ?>">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Chi tiết</th>
                        <th>Loại</th>
                        <th>SL</th>
                        <th>Đánh giá tiêu chí</th>
                        <th>Mã/loại lỗi</th>
                        <th>Mô tả lỗi</th>
                        <th>
                        </th>
                    </tr>
                </thead>
                <tbody data-rows>

                    <?php
$groups = $duLieu['post']['nhom'] ?? ($q['nhom'] ?? []);
if(!is_array($groups) || !$groups) {
    $groups = [['ct' => $p['chiTiet'][0]['maCTYN'], 'loai' => 'DAT', 'sl' => '', 'checks' => [], 'maLoi' => '', 'moTa' => '']];
}
foreach(array_values($groups) as $i => $g): if(!is_array($g)) {
    continue;
}
?>

                    <tr>
                        <td>
                            <select name="nhom[<?= $i ?>][ct]">
                                <?php
foreach($p['chiTiet'] as $ct): ?>
                                <option
                                    value="<?= e($ct['maCTYN']) ?>" <?= ($g['ct'] ?? '') === $ct['maCTYN']?'selected':'' ?>><?= e($ct['maLo'].' / '.$ct['maCTYN']) ?></option>
                                <?php
endforeach;
?>
                            </select>
                        </td>
                        <td>
                            <select name="nhom[<?= $i ?>][loai]">
                                <option value="DAT">Đạt</option>
                                <option value="LOI" <?= ($g['loai'] ?? '') === 'LOI'?'selected':'' ?>>Lỗi</option>
                            </select>
                        </td>
                        <td>
                            <input
                                type="number" min="0" step="1"
                                name="nhom[<?= $i ?>][sl]"
                                value="<?= e(is_scalar($g['sl'] ?? '')?($g['sl'] ?? ''):'') ?>">
                        </td>
                        <td>
                            <?php
foreach($criteria['criteria'] as $criterion): ?>
                            <label><?= e($criterion['ten']) ?><select name="nhom[<?= $i ?>][checks][<?= e($criterion['ma']) ?>]">
                                    <option value="">Chọn</option>
                                    <option value="DAT" <?= ($g['checks'][$criterion['ma']] ?? '') === 'DAT'?'selected':'' ?>>Đạt</option>
                                    <option value="LOI" <?= ($g['checks'][$criterion['ma']] ?? '') === 'LOI'?'selected':'' ?>>Không đạt</option>
                                </select>
                            </label>
                            <?php
endforeach;
?>
                        </td>
                        <td>
                            <input
                                name="nhom[<?= $i ?>][maLoi]" maxlength="100"
                                value="<?= e(is_string($g['maLoi'] ?? '')?($g['maLoi'] ?? ''):'') ?>">
                        </td>
                        <td>
                            <input name="nhom[<?= $i ?>][moTa]" maxlength="500" value="<?= e(is_string($g['moTa'] ?? '')?($g['moTa'] ?? ''):'') ?>">
                        </td>
                        <td>
                            <button type="button" class="text-button" onclick="tpBoDong(this)">Bỏ nhóm</button>
                        </td>
                    </tr>

                    <?php
endforeach;
?>
                </tbody>
            </table>
        </div>
        <div class="form-tools">
            <button type="button" class="button secondary" onclick="tpThemDong(this)">Thêm nhóm</button>
        </div>
        <label>Ghi chú kiểm định<textarea name="ghiChuKD" maxlength="500"><?= e(giaTriDaNhap('ghiChuKD', $q['ghiChu'] ?? ($p['ghiChuKD'] ?? ''))) ?></textarea>
        </label>
        <div
            class="form-actions"><a
            class="button secondary"
            href="index.php?page=kiem_dinh_thanh_pham" onclick="return confirm('Bỏ thay đổi chưa lưu? Bản nháp đã lưu được giữ lại.')">Hủy thay đổi chưa lưu</a>
            <button class="button secondary">Lưu nháp</button>
            <button
                class="button"
                name="confirmQC"
                value="1" formaction="index.php?page=kiem_dinh_thanh_pham&amp;action=complete" onclick="return confirm('Xác nhận hoàn tất toàn bộ kiểm định? Kết quả sẽ khóa và chuyển điều phối.')">Hoàn tất và xác nhận QC</button>
        </div>
    </form>

    <?php
endif;
endif;
?>

</section>
