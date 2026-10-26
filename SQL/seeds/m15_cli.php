<?php
// Hàm nhỏ cho công cụ bảo trì M1.5; không dùng qua HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
defined('ALPHAONE') || define('ALPHAONE', true);
include_once __DIR__ . '/../../Model/mKetnoi.php';

function m15Doc($conn, $sql, $thamSo = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    try {
        if ($thamSo) {
            mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSo)), ...$thamSo);
        }
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_field_count($stmt) === 0) { return []; }
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    } finally { mysqli_stmt_close($stmt); }
}

function m15TaiKhoan()
{
    return [
        'GD' => ['maTK' => 'DEV_TK_GD', 'tenDN' => 'giamdoc'],
        'NVDPK' => ['maTK' => 'DEV_TK_NVDPK', 'tenDN' => 'dieuphoi'],
        'NVQLK' => ['maTK' => 'DEV_TK_NVQLK', 'tenDN' => 'quanlykho'],
        'QC' => ['maTK' => 'DEV_TK_QC', 'tenDN' => 'qc'],
        'QUAN_DOC' => ['maTK' => 'DEV_TK_QUAN_DOC', 'tenDN' => 'quandoc'],
        'ADMIN' => ['maTK' => 'DEV_TK_ADMIN', 'tenDN' => 'admin'],
    ];
}

function m15DuongDanRieng($path, $phaiCo = true)
{
    if ($path === '' || str_contains($path, '://')) {
        throw new RuntimeException('Cần đường dẫn file cục bộ ngoài webroot.');
    }
    $thuMuc = realpath(dirname($path));
    $duongDan = realpath($path);
    if ($duongDan === false && !$phaiCo && $thuMuc !== false) {
        $duongDan = $thuMuc . DIRECTORY_SEPARATOR . basename($path);
    }
    if ($duongDan === false || ($phaiCo && !is_file($duongDan))) {
        throw new RuntimeException('Không tìm thấy file/thư mục bảo mật đã chỉ định.');
    }
    // Với XAMPP, chặn toàn bộ htdocs, không chỉ thư mục ứng dụng.
    $webroot = realpath(__DIR__ . '/../../..');
    $chuan = str_replace('\\', '/', $duongDan);
    $web = rtrim(str_replace('\\', '/', $webroot), '/');
    if (PHP_OS_FAMILY === 'Windows') { $chuan = strtolower($chuan); $web = strtolower($web); }
    if ($chuan === $web || str_starts_with($chuan, $web . '/')) {
        throw new RuntimeException('File bí mật/backup phải nằm ngoài htdocs.');
    }
    $kiem = dirname($duongDan);
    while (true) {
        if (file_exists($kiem . '/.git')) {
            throw new RuntimeException('Không đặt file bí mật trong một Git checkout.');
        }
        $cha = dirname($kiem);
        if ($cha === $kiem) { break; }
        $kiem = $cha;
    }
    return $duongDan;
}

function m15DocMatKhau($file)
{
    $file = m15DuongDanRieng($file);
    if (filesize($file) > 65536) { throw new RuntimeException('File bí mật quá lớn.'); }
    $duLieu = json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
    if (($duLieu['format'] ?? '') !== 'alphaone-dev-v1' || !is_array($duLieu['accounts'] ?? null)) {
        throw new RuntimeException('Sai định dạng file bí mật.');
    }
    $matKhau = [];
    foreach (m15TaiKhoan() as $role => $tk) {
        $dong = $duLieu['accounts'][$role] ?? [];
        if (($dong['maTK'] ?? '') !== $tk['maTK'] || ($dong['tenDN'] ?? '') !== $tk['tenDN']
            || !is_string($dong['matKhau'] ?? null) || strlen($dong['matKhau']) < 20 || strlen($dong['matKhau']) > 72) {
            throw new RuntimeException('Thiếu hoặc sai thông tin bí mật của ' . $role . '.');
        }
        $matKhau[$role] = $dong['matKhau'];
    }
    return $matKhau;
}
