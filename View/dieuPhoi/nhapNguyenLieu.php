<?php
defined('ALPHAONE') || exit;
include __DIR__ . '/../dungChung/thongBao.php';
$rawNhap = $duLieu['nhapKho'];
$base = 'index.php?page=' . ($rawNhap ? 'lap_phieu_nhap' : 'dieu_phoi_nhap') . '&loai=nguyen_lieu';
$tenKetQua = [
    'DAT_TOAN_BO' => 'Đạt toàn bộ',
    'DAT_MOT_PHAN' => 'Đạt một phần',
    'KHONG_DAT' => 'Không đạt'
];
?>

<?php
$trangNghiepVu = $rawNhap ? 'lap_phieu_nhap' : 'dieu_phoi_nhap';
$loaiNghiepVu = 'nguyen_lieu';
$tieuDeNghiepVu = $rawNhap ? 'Lập phiếu nhập nguyên liệu' : 'Điều phối yêu cầu nhập nguyên liệu';
include __DIR__.'/../dungChung/tieuDeNghiepVu.php';
?>

<?php
if (!$rawNhap): ?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Đơn bổ sung nguyên liệu</h2>

    <?php
if (empty($duLieu['dsDon'])): ?>
    <p class="notice info">Không có đơn bổ sung nguyên liệu đang chờ nhập.</p>
    <?php
endif;
?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Đơn bổ sung</th>
                    <th>KHSX / Đơn hàng</th>
                    <th>Ngày tạo</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($duLieu['dsDon'] ?? [] as $d): ?>
                <tr>
                    <td><a href="<?= e($base.'&dbs='.rawurlencode($d['maDBS'])) ?>"><?= e(maDonBoSungHienThi($d['maDBS'])) ?></a>
                    </td>
                    <td><?php hienThiKeHoachDonHang($d); ?></td>
                    <td><?= e($d['ngayTao']) ?></td>
                    <td><?php hienThiTrangThai($d['trangThai']); ?></td>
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
if ($duLieu['don'] ?? null): $d = $duLieu['don'];
?>

<section class="panel">
    <h2><?= e(maDonBoSungHienThi($d['maDBS'])) ?></h2>
    <?php hienThiKeHoachDonHang($d); ?>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>ĐVT</th>
                    <th>Cần / tồn lúc duyệt</th>
                    <th>Thiếu lúc duyệt</th>
                    <th>Đạt đã điều phối</th>
                    <th>Còn thiếu</th>
                </tr>
            </thead>
            <tbody>

                <?php
foreach ($d['chiTiet'] as $ct): ?>
                <tr>
                    <td><?= e($ct['maMHNL'].' - '.$ct['tenMH']) ?></td>
                    <td><?= e($ct['dvt']) ?></td>
                    <td><?= e(dinhDangSoLuong($ct['slCan']).' / '.dinhDangSoLuong($ct['slTon'])) ?></td>
                    <td><?= e(dinhDangSoLuong($ct['slThieu'])) ?></td>
                    <td><?= e(dinhDangSoLuong($ct['daDieuPhoi'])) ?></td>
                    <td><?= e(dinhDangSoLuong($ct['conThieu'])) ?></td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
    </div>

    <?php
if ($d['trangThai'] === 'CHO_NHAP_NL' && $d['trangThaiKHSX'] === 'CHO_BO_SUNG_NL'): ?>

    <h3>Lập phiếu cho đợt giao hàng hiện tại</h3>
    <p class="help muted">Chỉ chọn nguyên liệu thực tế được giao. QC nguyên liệu được thực hiện ngoài hệ thống; nhập lại đúng kết quả. Lô mới cần được khai báo bằng chức năng Thêm lô hàng trước.</p>
    <form method="post" action="<?= e($base.'&action=preview&dbs='.rawurlencode($d['maDBS'])) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="maDBS" value="<?= e($d['maDBS']) ?>">
        <input type="hidden" name="nonce" value="<?= e($duLieu['nonce']) ?>">
        <div class="form-grid">
            <div>
                <label>Nhà cung cấp đợt hàng</label>
                <select name="maNCC" required>
                    <option value="">Chọn nhà cung cấp</option>

                    <?php
foreach ($duLieu['dsNCC'] as $n): ?>
                    <option
                        value="<?= e($n['maNCC']) ?>" <?= ($duLieu['post']['maNCC'] ?? '') === $n['maNCC']?'selected':'' ?>><?= e($n['maNCC'].' - '.$n['tenNCC'].' / '.($n['sdt']?:'Chưa có SĐT')) ?></option>
                    <?php
endforeach;
?>
                </select>
            </div>
            <div>
                <label>Ngày kiểm định</label>
                <input type="date" name="ngayKD" max="<?= e(date('Y-m-d')) ?>" value="<?= e(giaTriDaNhap('ngayKD', date('Y-m-d'))) ?>" required>
            </div>
        </div>
        <h3 class="document-section-title">Nguyên liệu thực tế được giao</h3>
        <div class="material-delivery-list">

            <?php foreach ($d['chiTiet'] as $ct):
$mh = $ct['maMHNL'];
$r = $duLieu['post']['nguyenLieu'][$mh] ?? [];
?>

            <fieldset class="material-delivery-card">
                <legend><?= e($mh.' - '.$ct['tenMH']) ?></legend>
                <div class="material-delivery-heading">
                    <label class="checkbox-label">
                        <input
                            type="checkbox"
                            name="nguyenLieu[<?= e($mh) ?>][chon]"
                            value="1" <?= ($r['chon'] ?? '') === '1' ? 'checked' : '' ?>> Nhận nguyên liệu này trong đợt</label>
                    <span class="muted">ĐVT: <?= e($ct['dvt']) ?> - Còn thiếu <?= e(dinhDangSoLuong($ct['conThieu'])) ?></span>
                </div>
                <div class="form-grid">
                    <label class="field-full">Lô nguyên liệu
                        <select name="nguyenLieu[<?= e($mh) ?>][maLo]">
                            <option value="">Chọn lô đúng nguyên liệu</option>

                            <?php foreach ($duLieu['dsLo'] as $lo): if ($lo['maMH'] !== $mh) continue;
?>

                            <option
                                value="<?= e($lo['maLo']) ?>" <?= ($r['maLo'] ?? '') === $lo['maLo'] ? 'selected' : '' ?>><?= e($lo['maLo'].' - Lượng khai báo '.dinhDangSoLuong($lo['slDuKien']).' '.$ct['dvt']) ?></option>

                            <?php endforeach;
?>

                        </select>
                    </label>
                </div>
                <div class="quantity-fields">

                    <?php foreach (['slNhan'=>'Số lượng thực nhận', 'slDat'=>'Số lượng đạt', 'slLoi'=>'Số lượng lỗi'] as $field=>$label): ?>

                    <label><?= e($label.' ('.$ct['dvt'].')') ?>
                        <input
                            type="number" min="0" step="0.001"
                            name="nguyenLieu[<?= e($mh) ?>][<?= e($field) ?>]"
                            value="<?= e(is_scalar($r[$field] ?? '') ? ($r[$field] ?? ($field === 'slLoi' ? '0' : '')) : '') ?>">
                    </label>

                    <?php endforeach;
?>

                </div>
                <div class="form-grid">
                    <label>Kết quả kiểm định
                        <select name="nguyenLieu[<?= e($mh) ?>][ketQua]">

                            <?php foreach (['DAT_TOAN_BO'=>'Đạt toàn bộ','DAT_MOT_PHAN'=>'Đạt một phần','KHONG_DAT'=>'Không đạt'] as $key=>$label): ?>

                            <option value="<?= e($key) ?>" <?= ($r['ketQua'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>

                            <?php endforeach;
?>

                        </select>
                    </label>
                    <label>Nguyên nhân lỗi (nếu có)
                        <input
                            name="nguyenLieu[<?= e($mh) ?>][nguyenNhan]" maxlength="500"
                            value="<?= e(is_string($r['nguyenNhan'] ?? '') ? ($r['nguyenNhan'] ?? '') : '') ?>">
                    </label>
                </div>
            </fieldset>

            <?php endforeach;
?>

        </div>
        <label>Ghi chú kiểm định<textarea name="ghiChuKD" maxlength="500"><?= e(giaTriDaNhap('ghiChuKD')) ?></textarea>
        </label>
        <h3>Sức chứa phù hợp hiện tại</h3>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nguyên liệu</th>
                        <th>Kho</th>
                        <th>Còn khả dụng</th>
                        <th>Vị trí còn chỗ / NVQLK</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
foreach ($duLieu['sucChua'] ?? [] as $mh => $khos): foreach ($khos as $kho => $cap): if(!isset($cap['loi'])): ?>
                    <tr>
                        <td><?= e($mh) ?></td>
                        <td><?= e($kho) ?></td>
                        <td><?= e(dinhDangSoLuong($cap['khaDung'])) ?></td>
                        <td>
                            <?php
$donViViTri = '';
foreach ($d['chiTiet'] as $chiTietDon) {
    if ($chiTietDon['maMHNL'] === $mh) {
        $donViViTri = $chiTietDon['dvt'];
        break;
    }
}
foreach ($cap['viTri'] as $vt): ?>
                            <?php hienThiViTriKho($vt['maKho'], $vt['maVTK'], $vt['khuVuc'], $vt['conLai'], $donViViTri, $vt['tenKho'] ?? ''); ?>
                            <?php
endforeach;
$tenNhanVien = [];
foreach ($cap['nhanVien'] as $nv) {
    $tenNhanVien[] = tenTaiKhoanHienThi($nv['maTK'], $nv['tenDN']);
}
?>
                            NVQLK: <?= e(implode(', ', $tenNhanVien)) ?></td>
                    </tr>
                    <?php
endif;
endforeach;
endforeach;
?>
                </tbody>
            </table>
        </div>
        <h3>Phân bổ chỉ lượng đạt</h3>
        <p class="help muted">Không nhập dấu phân cách hàng nghìn. Có thể thêm dòng để phân bổ một nguyên liệu vào nhiều kho phù hợp. Toàn bộ hàng lỗi: không nhập dòng phân bổ.</p>
        <table>
            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>Kho</th>
                    <th>Số lượng đạt phân bổ</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody data-rows>

                <?php
$pbs = $duLieu['post']['phanBo'] ?? [['nl' => '', 'kho' => '', 'sl' => '']];
if(!is_array($pbs))$pbs = [];
foreach(array_values($pbs) as $i => $r): if(!is_array($r))continue;
?>

                <tr>
                    <td>
                        <select name="phanBo[<?= $i ?>][nl]">
                            <option value="">Chọn nguyên liệu</option>
                            <?php
foreach($d['chiTiet'] as $ct): ?>
                            <option
                                value="<?= e($ct['maMHNL']) ?>" <?= ($r['nl'] ?? '') === $ct['maMHNL']?'selected':'' ?>><?= e($ct['maMHNL']) ?></option>
                            <?php
endforeach;
?>
                        </select>
                    </td>
                    <td>
                        <select name="phanBo[<?= $i ?>][kho]">
                            <option value="">Chọn kho</option>
                            <?php
foreach($duLieu['dsKho'] as $k): ?>
                            <option
                                value="<?= e($k['maKho']) ?>" <?= ($r['kho'] ?? '') === $k['maKho']?'selected':'' ?>><?= e($k['maKho'].' - '.$k['tenKho']) ?></option>
                            <?php
endforeach;
?>
                        </select>
                    </td>
                    <td>
                        <input
                            type="number"
                            name="phanBo[<?= $i ?>][sl]" min="0" step="0.001"
                            value="<?= e(is_scalar($r['sl'] ?? '')?($r['sl'] ?? ''):'') ?>">
                    </td>
                    <td>
                        <button type="button" class="text-button" onclick="tpBoDong(this)">Bỏ</button>
                    </td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
        <div class="form-tools">
            <button type="button" class="button secondary" onclick="tpThemDong(this)">Thêm kho / dòng</button>
        </div>
        <label>Ghi chú<textarea name="ghiChu" maxlength="500"><?= e(giaTriDaNhap('ghiChu')) ?></textarea>
        </label>

        <?php
if($duLieu['preview']): ?>
        <div class="notice info"><strong>Xem trước - chưa lưu phiếu, chưa thay đổi tồn.</strong>
            <?php
foreach($duLieu['preview']['phanBo'] as $r):
$tenNhanVien = [];
foreach ($r['nhanVien'] as $nv) {
    $tenNhanVien[] = tenTaiKhoanHienThi($nv['maTK'], $nv['tenDN']);
}
?>
            <p><?= e($r['nl'].' -> '.$r['kho'].' / '.dinhDangSoLuong($r['sl']).' / '.implode(', ', $tenNhanVien)) ?></p>
            <?php
endforeach;
?>

            <?php
if(!$duLieu['preview']['phanBo']): ?>
            <p>Toàn bộ nguyên liệu không đạt: lưu nguồn hàng lỗi, không phân bổ kho nguyên liệu.</p>
            <?php
endif;
?>
        </div>
        <?php
endif;
?>

        <div class="form-actions"><a class="button secondary" href="<?= e($base.'&dbs='.rawurlencode($d['maDBS'])) ?>">Hủy</a>
            <button class="button secondary">Kiểm tra và xem trước</button>
            <?php
if($duLieu['preview']): ?>
            <button class="button" formaction="<?= e($base.'&action=allocate&dbs='.rawurlencode($d['maDBS'])) ?>">Tiến hành điều phối</button>
            <?php
endif;
?>
        </div>
    </form>
    <?php
else: ?>
    <p class="notice info">Đơn không còn chờ điều phối thêm. Chọn Quay lại để xem các phiếu đã lập.</p>
    <?php
endif;
?>
</section>

<?php
endif;
?>

<?php
endif;
?>

<?php
if ($duLieu['phieu'] ?? null): $p = $duLieu['phieu'];
?>

<section class="panel">
    <h2>Phiếu nguyên liệu <?= e($p['maPYCN']) ?></h2>
    <p><?= e(maDonBoSungHienThi($p['maDBS']).' - '.$p['tenNCC']) ?> - <?php hienThiTrangThai($p['trangThai']); ?></p>
    <?php hienThiKeHoachDonHang($p); ?>
    <p>QC ngoài hệ thống ngày <?= e($p['ngayKD']) ?>; <?= e($p['ghiChuKD']) ?></p>
    <table>
        <thead>
            <tr>
                <th>Nguyên liệu / lô</th>
                <th>Thực nhận</th>
                <th>Đạt</th>
                <th>Lỗi</th>
                <th>Kết quả</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($p['chiTiet'] as $ct): ?>
            <tr>
                <td><?= e($ct['maMH'].' / '.$ct['maLo']) ?></td>
                <td><?= e(dinhDangSoLuong($ct['slYC'])) ?></td>
                <td><?= e(dinhDangSoLuong($ct['slDat'])) ?></td>
                <td><?= e(dinhDangSoLuong($ct['slLoi'])) ?></td>
                <td><?= e($tenKetQua[$ct['ketQuaKD']] ?? $ct['ketQuaKD']) ?></td>
            </tr>
            <?php
endforeach;
?>
        </tbody>
    </table>

    <?php
if($p['trangThai'] === 'KHONG_CO_HANG_DAT'): ?>
    <p class="notice warning">Toàn bộ nguyên liệu không đạt kiểm định. Vui lòng điều phối bằng chức năng Nhập hàng lỗi.</p>
    <?php
endif;
?>

    <h3>Các phần điều phối</h3>
    <table>
        <thead>
            <tr>
                <th>Phần / kho</th>
                <th>Nguyên liệu</th>
                <th>Giao ban đầu</th>
                <th>Đã hủy</th>
                <th>Đã nhập</th>
                <th>Còn nhập</th>
            </tr>
        </thead>
        <tbody>

            <?php
foreach($p['phanBo'] as $r): ?>
            <tr>
                <td><?= e('Nhập kho '.$r['maKho'].' – '.$r['maPYCN']) ?><br><small><?= e(dinhDangNgayGio($r['ngayDP'])) ?></small></td>
                <td><?= e($r['maMH'].' / '.$r['maLo']) ?></td>
                <td><?= e(dinhDangSoLuong($r['slDieuPhoi'])) ?></td>
                <td><?= e(dinhDangSoLuong($r['slHuy'])) ?></td>
                <td><?= e(dinhDangSoLuong($r['slDaNhap'])) ?></td>
                <td><?= e(dinhDangSoLuong($r['conNhap'])) ?></td>
            </tr>

            <?php
if(!$rawNhap && bccomp($r['conNhap'], '0', 3)>0): ?>
            <tr>
                <td colspan="6">
                    <form method="post" action="<?= e($base.'&action=cancel&id='.rawurlencode($p['maPYCN'])) ?>" class="form-grid">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= e($p['maPYCN']) ?>">
                        <input type="hidden" name="pb" value="<?= e($r['maPBN']) ?>">
                        <input type="hidden" name="nonceHuy" value="<?= e($duLieu['nonceHuy']) ?>">
                        <div>
                            <label>Số lượng không tiếp tục giao</label>
                            <input name="slHuy" type="number" min="0.001" max="<?= e($r['conNhap']) ?>" step="0.001" required>
                        </div>
                        <div>
                            <label>Lý do điều chỉnh/hủy phần chờ</label>
                            <input name="lyDo" maxlength="500" required>
                        </div>
                        <div class="form-actions">
                            <button class="button danger">Hủy lượng chưa nhập</button>
                        </div>
                    </form>
                </td>
            </tr>
            <?php
endif;
endforeach;
?>
        </tbody>
    </table>

    <?php
if(!empty($p['kiemDinh']['lichSuHuy'])): ?>
    <details><summary>Lịch sử hủy phần chưa nhận</summary>
        <?php
foreach($p['kiemDinh']['lichSuHuy'] as $log): ?>
        <p><?= e($log['maPBN'].' / '.dinhDangSoLuong($log['soLuong']).' / '.$log['lyDo'].' / '.tenTaiKhoanHienThi($log['nguoi']).' / '.$log['thoiGian']) ?></p>
        <?php
endforeach;
?>
    </details>
    <?php
endif;
?>
</section>

<?php
endif;
?>

<?php
if ($rawNhap): ?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Phần nguyên liệu chờ nhập thuộc kho phụ trách</h2>
    <?php
if(empty($duLieu['dsNhom'])): ?>
    <p>Không có phần nguyên liệu chờ nhập thuộc kho phụ trách.</p>
    <?php
endif;
?>

    <div class="table-scroll">
    <table>
        <thead>
            <tr>
                <th>Kho</th>
                <th>Phiếu nguồn / KHSX / Đơn hàng</th>
                <th>Nguyên liệu / lô</th>
                <th class="number-cell">Được giao</th>
                <th class="number-cell">Đã nhập</th>
                <th class="number-cell">Còn nhập</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($duLieu['dsNhom'] ?? [] as $r): ?>
            <tr>
                <td><?= e($r['maKho']) ?></td>
                <td>
                    <a href="<?= e($base.'&nhom='.rawurlencode($r['maNhomDP'])) ?>"><?= e('Nhập kho '.$r['maKho'].' – '.$r['maPYCN']) ?></a>
                    <br><small><?= e(dinhDangNgayGio($r['ngayDP'])) ?></small>
                    <?php hienThiKeHoachDonHang($r); ?>
                </td>
                <td><?= e($r['maMH'].' – '.$r['tenMH']) ?><br><small>Lô: <?= e($r['maLo']) ?></small></td>
                <td class="number-cell">
                    <?= e(dinhDangSoLuong($r['slDieuPhoi']).' '.$r['dvt']) ?>
                    <?php if (bccomp($r['slHuy'], '0', 3) > 0): ?><br><small>Đã hủy: <?= e(dinhDangSoLuong($r['slHuy']).' '.$r['dvt']) ?></small><?php endif; ?>
                </td>
                <td class="number-cell"><?= e(dinhDangSoLuong($r['slDaNhap']).' '.$r['dvt']) ?></td>
                <td class="number-cell"><strong><?= e(dinhDangSoLuong($r['conNhap']).' '.$r['dvt']) ?></strong></td>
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
if(!empty($duLieu['nhom'])): $n = $duLieu['nhom'];
?>

<section class="panel">
    <h2>Nhập nguyên liệu tại kho <?= e($n[0]['maKho']) ?></h2>
    <p>Phiếu nguồn: <?= e($n[0]['maPYCN']) ?></p>
    <?php hienThiKeHoachDonHang($n[0]); ?>
    <form method="post" action="<?= e($base.'&action=preview&nhom='.rawurlencode($n[0]['maNhomDP'])) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="nhom" value="<?= e($n[0]['maNhomDP']) ?>">
        <table>
            <thead>
                <tr>
                    <th>Nguyên liệu, lô và số lượng</th>
                    <th>Vị trí / còn chỗ</th>
                    <th>Thực nhập</th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody data-rows>

                <?php
$default = [];
foreach($n as $pb)$default[] = ['pb' => $pb['maPBN'], 'vt' => '', 'sl' => ''];
$rows = $duLieu['post']['nhap'] ?? $default;
if(!is_array($rows))$rows = [];
foreach(array_values($rows) as $i => $r): if(!is_array($r))continue;
?>

                <tr>
                    <td>
                        <select name="nhap[<?= $i ?>][pb]">
                            <?php
foreach($n as $pb): ?>
                            <option
                                value="<?= e($pb['maPBN']) ?>" <?= ($r['pb'] ?? '') === $pb['maPBN']?'selected':'' ?>>
                                <?= e($pb['maMH'].' - Lô '.$pb['maLo'].' - Còn nhập '.dinhDangSoLuong($pb['conNhap']).' '.$pb['dvt']
                                    .' - Được giao '.dinhDangSoLuong($pb['slDieuPhoi']).' - Đã nhập '.dinhDangSoLuong($pb['slDaNhap'])) ?>
                            </option>
                            <?php
endforeach;
?>
                        </select>
                    </td>
                    <td>
                        <select name="nhap[<?= $i ?>][vt]">
                            <option value="">Chọn đúng vị trí nguyên liệu</option>
                            <?php
foreach($duLieu['dsViTri'] as $mh => $vts):
$donViViTri = '';
foreach ($n as $phanNhap) {
    if ($phanNhap['maMH'] === $mh) {
        $donViViTri = $phanNhap['dvt'];
        break;
    }
}
foreach($vts as $vt): ?>
                            <option
                                value="<?= e($vt['maVTK']) ?>" <?= ($r['vt'] ?? '') === $vt['maVTK']?'selected':'' ?>><?= e($mh.' / '.nhanViTriKho($vt['maKho'], $vt['maVTK'], $vt['khuVuc'], $vt['conLai'], $donViViTri, $vt['tenKho'] ?? '')) ?></option>
                            <?php
endforeach;
endforeach;
?>
                        </select>
                    </td>
                    <td>
                        <input
                            type="number" min="0" step="0.001"
                            name="nhap[<?= $i ?>][sl]"
                            value="<?= e(is_scalar($r['sl'] ?? '')?($r['sl'] ?? ''):'') ?>">
                    </td>
                    <td>
                        <button type="button" class="text-button" onclick="tpBoDong(this)">Bỏ</button>
                    </td>
                </tr>
                <?php
endforeach;
?>
            </tbody>
        </table>
        <div class="form-tools">
            <button type="button" class="button secondary" onclick="tpThemDong(this)">Thêm dòng / vị trí</button>
        </div>
        <label>Ghi chú<input name="ghiChu" maxlength="500" value="<?= e(giaTriDaNhap('ghiChu')) ?>">
        </label>
        <div class="form-actions"><a class="button secondary" href="<?= e($base) ?>">Hủy</a>
            <button class="button">Tiếp tục - xem trước</button>
        </div>
    </form>

    <?php
if($duLieu['previewNhap']): $v = $duLieu['previewNhap'];
?>
    <div class="notice info">
        <h3>Xem trước - chưa ghi chứng từ hoặc tồn kho</h3>
        <?php
foreach($v['rows'] as $r): ?>
        <p><?= e($r['maMH'].' / '.$r['lo'].' / '.$r['vt'].' / '.dinhDangSoLuong($r['sl'])) ?></p>
        <?php
endforeach;
?>

        <form method="post" action="<?= e($base.'&action=confirm&nhom='.rawurlencode($n[0]['maNhomDP'])) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="ticket" value="<?= e($v['ticket']) ?>">
            <button class="button">Xác nhận nhập và cập nhật tồn</button>
        </form>
    </div>
    <?php
endif;
?>
</section>

<?php
endif;
?>

<?php
else: ?>

<?php if (!$chiTietPhieu): ?>
<section class="panel">
    <h2>Các đợt giao nguyên liệu đã lập</h2>
    <table>
        <thead>
            <tr>
                <th>Phiếu</th>
                <th>Đơn bổ sung / NCC</th>
                <th>Ngày lập</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach($duLieu['dsPhieu'] ?? [] as $r): ?>
            <tr>
                <td><a href="<?= e($base.'&id='.rawurlencode($r['maPYCN'])) ?>"><?= e($r['maPYCN']) ?></a>
                </td>
                <td><?= e(maDonBoSungHienThi($r['maDBS']).' - '.$r['tenNCC']) ?><?php hienThiKeHoachDonHang($r); ?></td>
                <td><?= e($r['ngayLap']) ?></td>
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

<?php
endif;
?>

