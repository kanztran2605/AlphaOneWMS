<?php
defined('ALPHAONE') || exit;
$f = $duLieu['loc'];
$laLo = $duLieu['page'] === 'tra_cuu_lo_hang';
$base = 'index.php?page=' . $duLieu['page'];
?>

<div class="page-heading">
    <h1><?= $laLo?'Tra cứu thông tin lô hàng':'Tra cứu thông tin hàng hóa' ?></h1>
</div>
<section class="panel">
    <form method="get" action="index.php" class="form-grid">
        <input type="hidden" name="page" value="<?= e($duLieu['page']) ?>">

        <?php foreach(($laLo?['maMH'=>'Mã hàng','tu_khoa'=>'Tên hàng','maLo'=>'Mã lô','maVTK'=>'Mã vị trí']:['maMH'=>'Mã hàng','tu_khoa'=>'Tên hàng','mau'=>'Màu mực','loaiDau'=>'Loại đầu bi']) as $k=>$nhan): ?>
        <label><?= e($nhan) ?><input name="<?= e($k) ?>" value="<?= e($f[$k]) ?>" maxlength="150">
        </label>
        <?php endforeach;
?>

        <label>Trạng thái hàng<select name="trangThai">
                <option value="">Tất cả</option>
                <?php foreach(['DANG_KINH_DOANH'=>'Đang kinh doanh','NGUNG_KINH_DOANH'=>'Ngừng kinh doanh'] as $ma=>$nhan): ?>
                <option value="<?= e($ma) ?>" <?= $f['trangThai']===$ma?'selected':'' ?>><?= e($nhan) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Loại hàng<select name="loaiHang">
                <option value="">Tất cả</option>
                <option value="SAN_PHAM" <?= $f['loaiHang']==='SAN_PHAM'?'selected':'' ?>>Sản phẩm</option>
                <option value="NGUYEN_LIEU" <?= $f['loaiHang']==='NGUYEN_LIEU'?'selected':'' ?>>Nguyên liệu</option>
            </select>
        </label>
        <label>Kho<select name="maKho">
                <option value="">Tất cả kho được phép xem</option>
                <?php foreach($duLieu['dsKho'] as $k): ?>
                <option
                    value="<?= e($k['maKho']) ?>" <?= $f['maKho']===$k['maKho']?'selected':'' ?>><?= e($k['maKho'].' - '.$k['tenKho']) ?></option>
                <?php endforeach;
?>
            </select>
        </label>
        <label>Từ ngày khai báo<input type="date" name="tu_ngay" value="<?= e($f['tu_ngay']) ?>">
        </label>
        <label>Đến ngày<input type="date" name="den_ngay" value="<?= e($f['den_ngay']) ?>">
        </label>
        <div class="form-actions form-span-2"><a class="button secondary" href="<?= e($base) ?>">Đặt lại</a>
            <button class="button">Tìm kiếm</button>
        </div>
    </form>
</section>

<?php if(!$laLo): ?>
<section class="panel">
    <h2>Hàng hóa phù hợp</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã / tên hàng</th>
                    <th>ĐVT</th>
                    <th>Màu / loại đầu</th>
                    <th>Tổng tồn trong phạm vi lọc</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($duLieu['dsHang'] as $h): ?>
                <tr>
                    <td><a href="index.php?page=tra_cuu_hang_hoa&amp;maMH=<?= e($h['maMH']) ?>"><?= e($h['maMH'].' - '.$h['tenMH']) ?></a>
                    </td>
                    <td><?= e($h['dvt']) ?></td>
                    <td><?= e(($h['mau']??'').' / '.($h['loaiDau']??'')) ?></td>
                    <td><?= e(dinhDangSoLuong($h['tongTon'])) ?></td>
                    <td><?php hienThiTrangThai($h['trangThai'],$h['trangThai']==='DANG_KINH_DOANH'?'Đang kinh doanh':'Ngừng kinh doanh'); ?></td>
                </tr>
                <?php endforeach;
?>

                <?php if(!$duLieu['dsHang']): ?>
                <tr>
                    <td colspan="5" class="empty">Không tìm thấy hàng hóa phù hợp.</td>
                </tr>
                <?php endif;
?>
            </tbody>
        </table>
    </div>
</section>

<?php else: ?>
<section class="panel">
    <h2>Chi tiết lô và vị trí lưu trữ</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Lô / hàng</th>
                    <th>KHSX / đơn hàng</th>
                    <th>Kho / vị trí</th>
                    <th>Tồn</th>
                    <th>Ngày cập nhật</th>
                    <th>Trạng thái lô</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($duLieu['dsLo'] as $l): if(!$l['maLo'])continue;
?>
                <tr>
                    <td><a href="index.php?page=tra_cuu_lo_hang&amp;maLo=<?= e($l['maLo']) ?>"><?= e($l['maLo']) ?></a><br><?= e($l['maMH']) ?></td>
                    <td><?= e(($l['maKHSX']??'—').' / '.($l['maDH']??'—')) ?></td>
                    <td><?php if ($l['maVTK']): ?><?php hienThiViTriKho($l['maKho'],$l['maVTK'],$l['khuVuc'],null,'',$l['tenKho']); ?><?php else: ?><?= 'Chưa nhập kho' ?><?php endif; ?></td>
                    <td><?= e(dinhDangSoLuong($l['slTon']).' '.$l['dvt']) ?></td>
                    <td><?= e($l['ngayCN']?dinhDangNgayGio($l['ngayCN']):'—') ?></td>
                    <td><?php hienThiTrangThai($l['trangThaiLo']); ?></td>
                </tr>
                <?php endforeach;
?>
            </tbody>
        </table>
    </div>
</section>

<?php endif;
?>

<?php if($laLo&&$f['maLo']!==''): ?>
<section class="panel">
    <h2>Lịch sử biến động lô <?= e($f['maLo']) ?></h2>
    <table>
        <thead>
            <tr>
                <th>Thời điểm</th>
                <th>Kho / vị trí</th>
                <th>Loại</th>
                <th>Số lượng</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($duLieu['lichSu'] as $r): ?>
            <tr>
                <td><?= e(dinhDangNgayGio($r['ngayPhatSinh'])) ?></td>
                <td><?= e($r['maKho'].' / '.$r['maVTK']) ?></td>
                <td><?= e($r['loaiBienDong']==='NHAP'?'Nhập kho':($r['loaiBienDong']==='XUAT'?'Xuất kho':'Điều chỉnh được duyệt')) ?></td>
                <td><?= e(dinhDangSoLuong($r['slBienDong'])) ?></td>
            </tr>
            <?php endforeach;
?>
        </tbody>
    </table>
</section>
<?php endif;
?>

