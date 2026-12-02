<?php
defined('ALPHAONE') || exit;
$page = $duLieu['page'];
$loai = $duLieu['loai'];
$base = 'index.php?page=' . $page . '&loai=' . $loai;
$p = $duLieu['phieu'];
?>

<?php if ($page === 'yeu_cau_xuat_nguyen_lieu'): ?>

<div class="page-heading">
    <div><span class="eyebrow">NGUYÊN LIỆU</span>
        <h1>Lập yêu cầu xuất nguyên liệu</h1>
    </div>
</div>

<?php else:
$trangNghiepVu = $page;
$loaiNghiepVu = $loai;
$tieuDeNghiepVu = ($page === 'dieu_phoi_xuat' ? 'Điều phối yêu cầu xuất ' : 'Lập phiếu xuất ').($loai === 'thanh_pham' ? 'thành phẩm' : 'nguyên liệu');
include __DIR__.'/../dungChung/tieuDeNghiepVu.php';
endif;
?>

<?php foreach($duLieu['loi'] as $loi): ?>
<p class="notice error"><?= e($loi) ?></p>
<?php endforeach;
?>

<?php if($duLieu['message']): ?>
<p class="notice success"><?= e($duLieu['message']) ?></p>
<?php endif;
?>

<?php if($page==='yeu_cau_xuat_nguyen_lieu' && $chiTietPhieu && !$p): ?>

<section class="panel">
    <h2>Nội dung sản xuất thuộc xưởng phụ trách</h2>
    <form method="post" action="<?= e($base) ?>&amp;action=create">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Nội dung KHSX<select name="maCTKHSX" required>
                <option value="">Chọn nội dung sản xuất</option>
                <?php foreach($duLieu['keHoach'] as $ct): ?>
                <option
                    value="<?= e($ct['maCTKHSX']) ?>"><?= e($ct['maKHSX'].' - '.$ct['maMH'].' - '.dinhDangSoLuong($ct['slSX']).' - '.$ct['tenX']) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <div class="form-actions">
            <button class="button">Lập phiếu theo định mức</button>
        </div>
    </form>
</section>

<?php endif;
?>

<?php if ($page==='yeu_cau_xuat_nguyen_lieu' && !$chiTietPhieu): ?>
<div class="form-tools"><a class="button" href="<?= e($base) ?>&amp;form=1">Lập yêu cầu xuất nguyên liệu</a>
</div>
<?php endif;
?>

<?php if($page==='dieu_phoi_xuat'&&$loai==='thanh_pham'): ?>

<section class="panel">
    <h2>Xuất thành phẩm cho đơn hàng</h2>

    <?php if (!$chiTietPhieu): ?>
    <form method="get" action="index.php">
        <input type="hidden" name="page" value="dieu_phoi_xuat">
        <input type="hidden" name="loai" value="thanh_pham">
        <label>Đơn hàng<select name="maDH" required>
                <option value="">Chọn đơn hàng</option>
                <?php foreach($duLieu['donHang'] as $d): ?>
                <option
                    value="<?= e($d['maDH']) ?>" <?= ($duLieu['donChon']['maDH']??'')===$d['maDH']?'selected':'' ?>><?= e($d['maDH'].' - '.$d['tenKH'].' - Hạn giao: '.($d['hanGiao']??'Chưa khai báo')) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <div class="form-actions">
            <button class="button secondary">Xem tồn đủ điều kiện</button>
        </div>
    </form>
    <?php endif;
?>

    <?php if($duLieu['donChon']): ?>

    <h3><?= e($duLieu['donChon']['maDH'].' - '.$duLieu['donChon']['tenKH']) ?></h3>
    <p>Hạn giao: <?= e($duLieu['donChon']['hanGiao']??'Chưa khai báo') ?> - KHSX liên quan: <?= e(implode(', ',array_unique(array_column($duLieu['phanBoDon'],'kh')))) ?></p>

    <?php if(empty($duLieu['donChon']['denHan'])): ?>
    <p class="notice info">Chưa đến hạn giao hoặc chưa khai báo hạn giao. Hạn giao đơn hàng: <?= e($duLieu['donChon']['hanGiao']??'Chưa khai báo') ?>. Chỉ được điều phối từ ngày đến hạn.</p>

    <?php elseif(!$duLieu['phanBoDon']): ?>
    <p class="notice info">Không có thành phẩm đạt QC còn tồn, truy vết đúng KHSX của đơn hàng này.</p>
    <?php else: ?>

    <form method="post" action="<?= e($base) ?>&amp;action=preview_allocate">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="maDH" value="<?= e($duLieu['donChon']['maDH']) ?>">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>KHSX</th>
                        <th>Kho</th>
                        <th>SL đặt</th>
                        <th>Tồn khả dụng QC đạt</th>
                        <th>Phân bổ xuất</th>
                    </tr>
                </thead>
                <tbody>

                    <?php foreach($duLieu['phanBoDon'] as $i=>$d): ?>
                    <tr>
                        <td><?= e($d['mh']) ?><input type="hidden" name="phanBo[<?= $i ?>][mh]" value="<?= e($d['mh']) ?>">
                        </td>
                        <td><?= e($d['kh']) ?><input type="hidden" name="phanBo[<?= $i ?>][kh]" value="<?= e($d['kh']) ?>">
                        </td>
                        <td><?= e($d['kho']) ?><input type="hidden" name="phanBo[<?= $i ?>][kho]" value="<?= e($d['kho']) ?>">
                        </td>
                        <td><?= e(dinhDangSoLuong($d['slDat'])) ?></td>
                        <td><?= e(dinhDangSoLuong($d['khaDung'])) ?></td>
                        <td>
                            <input name="phanBo[<?= $i ?>][sl]" inputmode="decimal" placeholder="0">
                        </td>
                    </tr>
                    <?php endforeach;
?>

                </tbody>
            </table>
        </div>
        <div class="form-actions">
            <button class="button">Tiến hành điều phối thành phẩm</button>
        </div>
    </form>

    <?php endif;
endif;
?>
</section>

<?php endif;
?>

<?php if(!$chiTietPhieu && $duLieu['dsPhieu']): ?>
<section class="panel">
    <h2>Phiếu yêu cầu xuất kho</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu</th>
                    <th>Loại</th>
                    <th>KHSX / Đơn hàng</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($duLieu['dsPhieu'] as $d): ?>
                <tr>
                    <td><a href="<?= e($base.'&id='.rawurlencode($d['maPYCX'])) ?>"><?= e($d['maPYCX']) ?></a>
                    </td>
                    <td><?php hienThiLoaiNghiepVuKho($d['loaiXuat']); ?></td>
                    <td><?php hienThiKeHoachDonHang($d); ?></td>
                    <td><?php hienThiTrangThai($d['trangThai']); ?></td>
                </tr>
                <?php endforeach;
?>
            </tbody>
        </table>
    </div>
</section>
<?php endif;
?>

<?php if($p): ?>
<section class="panel">
    <h2>Phiếu <?= e($p['maPYCX']) ?></h2>
    <p><?php hienThiTrangThai($p['trangThai']); ?></p>
    <?php hienThiKeHoachDonHang($p); ?>
    <table>
        <thead>
            <tr>
                <th>Hàng hóa</th>
                <th>KHSX</th>
                <th>Số yêu cầu</th>
                <th>Tồn khả dụng theo kho</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($p['dong'] as $d): ?>
            <tr>
                <td><?= e($d['maMH'].' - '.$d['tenMH']) ?></td>
                <td><?= e($d['maKHSX']??'Theo KHSX khi phân bổ') ?></td>
                <td><?= e(dinhDangSoLuong($d['slYC']).' '.$d['dvt']) ?></td>
                <td>
                    <?php foreach($duLieu['khaDung'][$d['maCTYX']]['kho'] as $k=>$sl): ?>
                    <?= e($k.': '.dinhDangSoLuong($sl)) ?><br>
                    <?php endforeach;
?>
                </td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>

    <?php if($page==='dieu_phoi_xuat'&&$p['loaiXuat']==='XUAT_NGUYEN_LIEU'&&$p['trangThai']==='CHO_DIEU_PHOI'): ?>
    <form method="post" action="<?= e($base) ?>&amp;action=preview_allocate">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($p['maPYCX']) ?>">
        <?php $i=0;
foreach($p['dong'] as $d): foreach($duLieu['khaDung'][$d['maCTYX']]['kho'] as $k=>$sl): ?>
        <div class="form-grid">
            <input readonly name="phanBo[<?= $i ?>][mh]" value="<?= e($d['maMH']) ?>">
            <input readonly name="phanBo[<?= $i ?>][kho]" value="<?= e($k) ?>">
            <label>Số phân bổ (còn <?= e(dinhDangSoLuong($sl)) ?>)<input name="phanBo[<?= $i ?>][sl]" inputmode="decimal">
            </label>
        </div>
        <?php $i++;
endforeach;
endforeach;
?>
        <div class="form-actions">
            <button class="button">Kiểm tra phân bổ</button>
        </div>
    </form>
    <?php endif;
?>
</section>
<?php endif;
?>

<?php if($page==='dieu_phoi_xuat' && $p && $p['phan']): ?>

<section class="panel">
    <h2>Các phần điều phối xuất</h2>

    <?php $daHien=[];
foreach($p['phan'] as $b): ?>

    <p><?= e('Phần xuất kho '.$b['maKho'].' - '.$b['maMH'].' - '.dinhDangSoLuong($b['slDieuPhoi']).' '.$b['dvt']) ?>
        <?php hienThiTrangThai($b['trangThai']); ?>
    </p>
    <?php hienThiKeHoachDonHang([
        'maKHSX' => $b['maKHSX'] ?? $p['maKHSX'],
        'maDHHienThi' => $p['maDHHienThi']
    ]); ?>

    <?php if($b['trangThai']==='DA_DIEU_PHOI'&&!isset($daHien[$b['maNhomDP']])): $daHien[$b['maNhomDP']]=true;
?>

    <form method="post" action="<?= e($base) ?>&amp;action=cancel" onsubmit="return confirm('Hủy toàn bộ phần chưa xuất của kho này?')">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="nhom" value="<?= e($b['maNhomDP']) ?>">
        <label>Lý do hủy phần chưa xuất<input name="lyDo" required maxlength="200">
        </label>
        <button class="button secondary">Hủy phần chưa xuất</button>
    </form>

    <?php endif;
endforeach;
?>
</section>

<?php endif;
?>

<?php if($duLieu['previewPhanBo']): ?>

<section class="panel">
    <h2>Xem trước các phần điều phối xuất</h2>
    <table>
        <thead>
            <tr>
                <th>Kho</th>
                <th>Hàng hóa</th>
                <th>KHSX</th>
                <th>Số phân bổ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($duLieu['previewPhanBo']['phanBo'] as $b): ?>
            <tr>
                <td><?= e($b['kho']) ?></td>
                <td><?= e($b['mh']) ?></td>
                <td><?= e($b['kh']??'') ?></td>
                <td><?= e(dinhDangSoLuong($b['sl'])) ?></td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>
    <form method="post" action="<?= e($base) ?>&amp;action=allocate">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="ticket" value="<?= e($duLieu['previewPhanBo']['ticket']) ?>">
        <div class="form-actions">
            <button class="button">Tiến hành điều phối</button>
        </div>
    </form>
</section>

<?php endif;
?>

<?php if($page==='lap_phieu_xuat'): ?>

<?php if (!$chiTietPhieu): ?>
<section class="panel">
    <h2>Phần điều phối thuộc kho phụ trách</h2>
    <table>
        <thead>
            <tr>
                <th>Phần xuất / phiếu nguồn</th>
                <th>Hàng hóa / KHSX / Đơn hàng</th>
                <th class="number-cell">Phân bổ</th>
                <th class="number-cell">Đã xuất</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($duLieu['phan'] as $b): ?>
            <tr>
                <td><a href="<?= e($base.'&nhom='.rawurlencode($b['maNhomDP'])) ?>"><?= e('Xuất kho '.$b['maKho'].' – '.$b['maPYCX']) ?></a>
                    <br><small><?= e(dinhDangNgayGio($b['ngayDP'])) ?></small>
                </td>
                <td><?= e($b['maMH'].' – '.$b['tenMH']) ?>
                    <?php hienThiKeHoachDonHang($b); ?>
                </td>
                <td class="number-cell"><?= e(dinhDangSoLuong($b['slDieuPhoi']).' '.$b['dvt']) ?></td>
                <td class="number-cell"><?= e(dinhDangSoLuong($b['slDaXuat']).' '.$b['dvt']) ?></td>
                <td><?php hienThiTrangThai($b['trangThai']); ?></td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>
</section>

<?php endif;
?>

<?php if($p && $duLieu['nhom'] && !empty($p['phan'])): ?>
<section class="panel">
    <h2>Chọn lô và vị trí xuất tại kho <?= e($p['phan'][0]['maKho']) ?></h2>
    <p>Phiếu nguồn: <?= e($p['maPYCX']) ?></p>
    <form method="post" action="<?= e($base) ?>&amp;action=preview&amp;nhom=<?= e($duLieu['nhom']) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="nhom" value="<?= e($duLieu['nhom']) ?>">
        <?php $i=0;
foreach($p['phan'] as $b): ?>
        <h3><?= e($b['maMH'].' – '.$b['tenMH'].' - Phân bổ '.dinhDangSoLuong($b['slDieuPhoi']).' '.$b['dvt']) ?></h3>
        <?php hienThiKeHoachDonHang([
            'maKHSX' => $b['maKHSX'] ?? $p['maKHSX'],
            'maDHHienThi' => $p['maDHHienThi']
        ]); ?>
        <?php foreach($duLieu['khaDungPhan'][$b['maPBX']]['ton'] as $t): if($t['maKho']!==$b['maKho']||($b['maKHSX']!==null&&$b['maKHSX']!==$t['maKHSX']))continue;
?>
        <div class="form-grid">
            <div><?= e($t['maLo']) ?><br><?php hienThiViTriKho($t['maKho'],$t['maVTK'],$t['khuVuc']); ?></div>
            <label>Tồn <?= e(dinhDangSoLuong($t['slTon'])) ?><input name="xuat[<?= $i ?>][sl]" inputmode="decimal" placeholder="Số xuất">
                <input type="hidden" name="xuat[<?= $i ?>][pb]" value="<?= e($b['maPBX']) ?>">
                <input type="hidden" name="xuat[<?= $i ?>][ton]" value="<?= e($t['maTon']) ?>">
            </label>
        </div>
        <?php $i++;
endforeach;
endforeach;
?>
        <div class="form-actions">
            <button class="button">Tiếp tục</button>
        </div>
    </form>
</section>
<?php endif;
?>

<?php if($duLieu['preview']): ?>
<section class="panel">
    <h2>Xem trước phiếu xuất</h2>
    <?php foreach($duLieu['preview']['rows'] as $r): ?>
    <p><?= e($duLieu['preview']['ton'][$r['ton']]['maLo'].' - '.dinhDangSoLuong($r['sl'])) ?></p>
    <?php endforeach;
?>
    <form method="post" action="<?= e($base) ?>&amp;action=confirm">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="ticket" value="<?= e($duLieu['preview']['ticket']) ?>">
        <button class="button">Xác nhận xuất kho</button>
    </form>
</section>
<?php endif;
endif;
?>

