<?php
defined('ALPHAONE') || exit;

$tuyChon = ['' => 'Tất cả', 'cho_xu_ly' => 'Chờ xử lý', 'da_xu_ly' => 'Đã xử lý'];
foreach ($cacTrangThai as $maTrangThai) {
    $tuyChon[$maTrangThai] = nhanTrangThaiHienThi($maTrangThai);
}
$trangThaiLoc = $_GET['loc_trang_thai'] ?? '';
if (!is_string($trangThaiLoc) || !isset($tuyChon[$trangThaiLoc])) {
    $trangThaiLoc = '';
}
if ($trangThaiLoc !== '') {
    $dsPhieuHienThi = array_filter($dsPhieuHienThi, static function ($dong) use ($trangThaiLoc, $dangCho, $daXuLy) {
        if ($trangThaiLoc === 'cho_xu_ly') return in_array($dong['trangThai'], $dangCho, true);
        if ($trangThaiLoc === 'da_xu_ly') return in_array($dong['trangThai'], $daXuLy, true);
        return $dong['trangThai'] === $trangThaiLoc || ($dong['trangThaiDC'] ?? null) === $trangThaiLoc;
    });
}
?>
<form method="get" action="index.php" class="form-tools">
    <input type="hidden" name="page" value="<?= e($trangDanhSach) ?>">
    <label>Trạng thái
        <select name="loc_trang_thai">
            <?php foreach ($tuyChon as $ma => $nhan): ?>
            <option value="<?= e($ma) ?>" <?= $ma === $trangThaiLoc ? 'selected' : '' ?>><?= e($nhan) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button secondary" type="submit">Lọc phiếu</button>
</form>
