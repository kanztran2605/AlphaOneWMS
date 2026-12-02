<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../dungChung/thongBao.php';
?>

<div class="page-heading">
    <div><span class="eyebrow">KIỂM ĐỊNH THÀNH PHẨM</span>
        <h1>Phiếu nguồn và kết quả QC</h1>
    </div>
</div>

<?php
if(!empty($duLieu['phieu'])) {
    include __DIR__.'/../yeuCau/chiTietYCNhapTP.php';
}
?>

<?php if (!$chiTietPhieu): ?>

<section class="panel">
    <h2>Phiếu thành phẩm</h2>
    <?php
if(empty($duLieu['dsPhieu'])): ?>
    <p>Không có phiếu yêu cầu nhập thành phẩm cần kiểm định.</p>
    <?php
endif;
?>

    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Phiếu</th>
                    <th>Người lập / ngày</th>
                    <th>KHSX / đơn hàng</th>
                    <th>Thành phẩm</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach($duLieu['dsPhieu'] ?? [] as $r): ?>
                <tr>
                    <td><a href="index.php?page=kiem_dinh_thanh_pham&amp;id=<?= e($r['maPYCN']) ?>"><?= e($r['maPYCN']) ?></a>
                    </td>
                    <td><?= e(tenTaiKhoanHienThi($r['maTKLap'], $r['nguoiLap']).' / '.$r['ngayLap']) ?></td>
                    <td><?= e($r['maKHSX'].' / '.$r['maDH']) ?></td>
                    <td><?= e($r['tenMH']) ?></td>
                    <td><?php hienThiTrangThai($r['trangThai']); ?></td>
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

