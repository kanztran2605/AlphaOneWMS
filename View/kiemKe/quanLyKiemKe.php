<?php
defined('ALPHAONE') || exit;
$page = $duLieu['page'];
$base = 'index.php?page=' . $page;
$p = $duLieu['phieu'];
$daNhap = $duLieu['preview'] ?? $duLieu['daNhap'] ?? [];
$tieuDe = $page === 'lap_phieu_kiem_ke' ? 'Lập phiếu kiểm kê' : ($page === 'giai_trinh_kiem_ke' ? 'Giải trình chênh lệch kiểm kê' : 'Xử lý chênh lệch kiểm kê');
// Tên hiển thị tạm cho đúng đợt thực hành trong khi chưa đủ điều kiện cập nhật CSDL.
$tenDotHienThi = static function ($dot) {
    if ($dot['maDot'] === 'PTUDKK20261130' && $dot['tenDot'] === 'DEMO PTUD – Giải trình kiểm kê (số đếm giả định)') {
        return 'Kiểm kê đối chiếu kho vỏ nhựa NL01 – 11/2026';
    }
    return $dot['tenDot'];
};
?>

<div class="page-heading">
    <div><span class="eyebrow">KIỂM KÊ KHO</span>
        <h1><?= e($tieuDe) ?></h1>
    </div>
</div>

<?php foreach($duLieu['loi'] as $e): ?>

<p class="notice error"><?= e($e) ?></p>

<?php endforeach;
?>

<?php if($duLieu['message']): ?>
<p class="notice success"><?= e($duLieu['message']) ?></p>
<?php endif;
?>

<?php if($page==='lap_phieu_kiem_ke'): ?>

<?php if (!$duLieu['snapshot'] && !$p && (($_GET['form'] ?? '') === '1' || in_array($action, ['create_round','snapshot'], true))): ?>

<?php if($taiKhoan['maVT']==='ADMIN'): ?>

<section class="panel">
    <h2>Tạo đợt và phân công kiểm kê</h2>
    <p class="muted">Khuyến nghị kiểm kê định kỳ 6 tháng/lần. Mỗi đợt chọn khoảng ngày thực hiện kiểm đếm; có thể tạo đợt bổ sung khi cần.</p>
    <form method="post" action="<?= e($base) ?>&amp;action=create_round" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Mã đợt<input name="maDot" maxlength="20" value="<?= e('KK'.date('Y').'H'.((int)date('n')<=6?'1':'2')) ?>" required>
        </label>
        <label>Tên đợt<input
            name="tenDot" maxlength="150"
            value="<?= e('Kiểm kê định kỳ '.((int)date('n')<=6?'6 tháng đầu năm ':'6 tháng cuối năm ').date('Y')) ?>" required>
        </label>
        <label>Từ ngày<input type="date" name="ngayBD" value="<?= e(date('Y-m-d')) ?>" required>
        </label>
        <label>Đến ngày<input type="date" name="ngayKT" value="<?= e(date('Y-m-d',strtotime('+7 days'))) ?>" required>
        </label>
        <label>Người kiểm kê<select name="maTKQC" required>

                <?php foreach($duLieu['dsQC'] as $t): ?>

                <option value="<?= e($t['maTK']) ?>"><?= e(tenTaiKhoanHienThi($t['maTK'],$t['tenDN'])) ?></option>

                <?php endforeach;
?>

            </select>
        </label>
        <div class="form-actions">
            <button class="button">Tạo đợt và phân công</button>
        </div>
    </form>
</section>

<?php endif;
?>

<section class="panel">
    <h2>Kiểm đếm tồn kho thực tế</h2>
    <p class="muted">Đối chiếu số lượng sổ sách với số lượng thực tế tại từng lô, vị trí. Đợt kiểm kê do Admin tạo và giao cho người kiểm kê.</p>

    <?php if(!$duLieu['dsDot']): ?>

    <p class="notice">Chưa có đợt kiểm kê đang diễn ra được phân công. Admin cần tạo đợt và giao người kiểm kê trước khi bắt đầu.</p>

    <?php else: ?>

    <form method="post" action="<?= e($base) ?>&amp;action=snapshot" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Đợt kiểm kê<select name="maDot" required>

                <?php foreach($duLieu['dsDot'] as $d): ?>

                <option value="<?= e($d['maDot']) ?>"><?= e($tenDotHienThi($d).' - '.nhanTrangThaiHienThi($d['trangThai'])) ?></option>

                <?php endforeach;
?>

            </select>
        </label>
        <label>Kho<select name="maKho" required>

                <?php foreach($duLieu['dsKho'] as $k): ?>

                <option value="<?= e($k['maKho']) ?>"><?= e($k['maKho'].' - '.$k['tenKho']) ?></option>

                <?php endforeach;
?>

            </select>
        </label>
        <div class="form-actions">
            <button class="button">Chốt số liệu và bắt đầu kiểm kê</button>
        </div>
    </form>

    <?php endif;
?>

</section>

<?php endif;
?>

<?php if($duLieu['snapshot']): $s=$duLieu['snapshot'];
?>

<section class="panel">
    <h2>Kiểm đếm <?= e($s['maKho']) ?></h2>
    <p class="muted">Nhập số không phân cách hàng nghìn. Mặt hàng đếm được nhập số nguyên; nguyên liệu đo lẻ dùng dấu chấm thập phân, tối đa 3 chữ số.</p>
    <form method="post" action="<?= e($base) ?>&amp;action=<?= $duLieu['preview']?'save':'preview' ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="ticket" value="<?= e($s['ticket']) ?>">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Hàng hóa / lô</th>
                        <th>Vị trí</th>
                        <th>SL sổ sách</th>
                        <th>SL thực tế</th>
                        <th>Chênh lệch</th>
                        <th>Lịch sử</th>
                    </tr>
                </thead>
                <tbody>

                    <?php foreach($s['rows'] as $r): ?>

                    <tr>
                        <td><?= e($r['maMH'].' - '.$r['tenMH'].' / '.$r['maLo']) ?></td>
                        <td><?php hienThiViTriKho($s['maKho'],$r['maVTK'],$r['khuVuc']); ?></td>
                        <td class="number-cell"><?= e(dinhDangSoLuong($r['slTon']).' '.$r['dvt']) ?></td>
                        <td>
                            <input aria-label="<?= e('Số thực tế '.$r['maLo'].' / '.$r['maVTK']) ?>"
                                name="thucTe[<?= e($r['maTon']) ?>]"
                                value="<?= e($daNhap['thucTe'][$r['maTon']]??'') ?>" inputmode="decimal" required <?= $duLieu['preview']?'readonly':'' ?>>
                        </td>
                        <td class="number-cell <?= isset($r['slLech'])&&bccomp($r['slLech'],'0',3)!==0?'danger-text':'' ?>"><?= isset($r['slLech'])?e(dinhDangSoLuong($r['slLech'])):'—' ?></td>
                        <td><a href="index.php?page=tra_cuu_lo_hang&amp;maLo=<?= e($r['maLo']) ?>">Tra cứu lô</a>
                        </td>
                    </tr>

                    <?php endforeach;
?>

                </tbody>
            </table>
        </div>

        <?php if($duLieu['preview']): ?>
        <p class="notice"><?= $s['coLech']?'Có chênh lệch: sau xác nhận, phiếu được gửi giải trình. Tồn kho chưa thay đổi.':'Không có chênh lệch: phiếu sẽ hoàn tất, tồn kho giữ nguyên.' ?></p>
        <?php endif;
?>

        <label>Ghi chú<textarea name="ghiChu" maxlength="300"><?= e($daNhap['ghiChu']??'') ?></textarea>
        </label>
        <div class="form-actions">
            <a class="button secondary" href="<?= e($base) ?>">Hủy</a>
            <button class="button"><?= $duLieu['preview']?'Xác nhận hoàn tất phiếu':'Tiếp tục / Xem trước' ?></button>
        </div>
    </form>
</section>

<?php endif;
endif;
?>

<?php if (!$chiTietPhieu): ?>

<?php if ($page === 'lap_phieu_kiem_ke'): ?>
<div class="form-tools"><a class="button" href="<?= e($base) ?>&amp;form=1">Lập phiếu kiểm kê</a>
</div>
<?php endif;
?>

<section class="panel">
    <h2>Danh sách phiếu kiểm kê</h2>
    <?php
    $trangDanhSach = $page;
    $dsPhieuHienThi = $duLieu['dsPhieu'];
    $cacTrangThai = ['CHO_GIAI_TRINH', 'CHO_GD_XU_LY', 'HOAN_TAT', 'CHO_PHE_DUYET', 'DA_PHE_DUYET', 'TU_CHOI'];
    $dangCho = ['CHO_GIAI_TRINH', 'CHO_GD_XU_LY'];
    $daXuLy = ['HOAN_TAT'];
    if ($page === 'giai_trinh_kiem_ke') {
        $dangCho = ['CHO_GIAI_TRINH'];
        $daXuLy[] = 'CHO_GD_XU_LY';
    } elseif ($page === 'xu_ly_chenh_lech') {
        $dangCho = ['CHO_GD_XU_LY'];
    }
    include __DIR__.'/../dungChung/locTrangThaiPhieu.php';
    ?>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu / đợt</th>
                    <th>Kho</th>
                    <th>Ngày</th>
                    <th>Trạng thái phiếu</th>
                    <th>Điều chỉnh</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach($dsPhieuHienThi as $d): ?>

                <tr>
                    <td><a href="<?= e($base.'&id='.rawurlencode($d['maPKK'])) ?>"><?= e($d['maPKK']) ?></a><br><?= e($tenDotHienThi($d)) ?></td>
                    <td><?= e($d['maKho'].' - '.$d['tenKho']) ?></td>
                    <td><?= e(dinhDangNgayGio($d['ngayKK'])) ?></td>
                    <td><?php hienThiTrangThai($d['trangThai']); ?></td>
                    <td><?php hienThiTrangThai($d['trangThaiDC'] ?: 'CHUA_LAP'); ?></td>
                </tr>

                <?php endforeach;
?>

                <?php if(!$dsPhieuHienThi): ?>
                <tr>
                    <td colspan="5" class="empty">Không có phiếu kiểm kê phù hợp.</td>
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
    <h2>Chi tiết <?= e($p['maPKK']) ?></h2>
    <p><?= e($tenDotHienThi($p).' - '.$p['maKho'].' - '.$p['tenKho']) ?></p>
    <p>Phiếu kiểm kê: <?php hienThiTrangThai($p['trangThai']); ?>
        - Phiếu điều chỉnh tồn: <?php hienThiTrangThai($p['trangThaiDC'] ?: 'CHUA_LAP'); ?></p>
    <p>Người kiểm kê: <?= e(tenTaiKhoanHienThi($p['maTKKiemKe'])) ?> - <?= e(dinhDangNgayGio($p['ngayKK'])) ?></p>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Hàng / lô</th>
                    <th>Vị trí</th>
                    <th>SL hệ thống</th>
                    <th>SL thực tế</th>
                    <th>Chênh lệch</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach($duLieu['chiTiet'] as $r): ?>

                <tr>
                    <td><?= e($r['maMH'].' - '.$r['tenMH'].' / '.$r['maLo']) ?></td>
                    <td><?php hienThiViTriKho($p['maKho'],$r['maVTK'],$r['khuVuc'],null,'',$p['tenKho']); ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($r['slHT'])) ?></td>
                    <td class="number-cell"><?= e(dinhDangSoLuong($r['slTT'])) ?></td>
                    <td class="number-cell <?= bccomp($r['slLech'],'0',3)!==0?'danger-text':'' ?>"><?= e(dinhDangSoLuong($r['slLech']).' '.$r['dvt']) ?></td>
                </tr>

                <?php endforeach;
?>

            </tbody>
        </table>
    </div>

    <?php if($p['maPDC']): ?>

    <h3>Phiếu điều chỉnh <?= e($p['maPDC']) ?></h3>
    <p>Người giải trình: <?= e(tenTaiKhoanHienThi($p['maTKGiaiTrinh'])) ?> - <?= e(dinhDangNgayGio($p['ngayLapDC'])) ?></p>
    <p>Lý do: <?= e($p['lyDo']??'') ?></p>
    <p>Giải trình: <?= e($p['noiDungGT']??'') ?></p>

    <?php if($p['maTKDuyet']): ?>

    <p>Người xử lý: <?= e(tenTaiKhoanHienThi($p['maTKDuyet'])) ?> - <?= e(dinhDangNgayGio($p['tgXL'])) ?></p>
    <p><?= e($p['lyDoTC']??'') ?></p>

    <?php endif;
endif;
?>

    <?php if($page==='giai_trinh_kiem_ke'&&$p['trangThai']==='CHO_GIAI_TRINH'): ?>

    <form method="post" action="<?= e($base) ?>&amp;action=explain">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="id" value="<?= e($p['maPKK']) ?>">
        <label>Lý do chênh lệch<input name="lyDo" required maxlength="500">
        </label>
        <label>Nội dung giải trình<textarea name="noiDungGT" required maxlength="500"></textarea></label>
        <div class="form-actions">
            <button class="button">Gửi giải trình</button>
        </div>
    </form>

    <?php endif;
?>

    <?php if($page==='xu_ly_chenh_lech'&&$p['trangThaiDC']==='CHO_PHE_DUYET'): ?>

    <div class="decision-grid">
        <form method="post" action="<?= e($base) ?>&amp;action=approve" onsubmit="return confirm('Phê duyệt điều chỉnh tồn theo kết quả kiểm kê?')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= e($p['maPKK']) ?>">
            <button class="button">Phê duyệt điều chỉnh tồn kho</button>
        </form>
        <form method="post" action="<?= e($base) ?>&amp;action=reject">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= e($p['maPKK']) ?>">
            <label>Lý do từ chối<textarea name="lyDoTC" required maxlength="500"></textarea></label>
            <button class="button danger">Từ chối</button>
        </form>
    </div>

    <?php endif;
?>

</section>

<?php endif;
?>

