<?php
defined('ALPHAONE') || exit;

// Cấu hình mặc định là chỉ xem; database chính luôn bị khóa ghi nghiệp vụ.
function kiemTraGhiNghiepVu($conn)
{
    $cauHinh = include __DIR__ . '/../config.php';
    $ketQua = mysqli_query($conn, 'SELECT DATABASE() AS tenDatabase');
    $database = mysqli_fetch_assoc($ketQua)['tenDatabase'];
    mysqli_free_result($ketQua);
    if ($database === 'alphaone'
        || ($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true
        || $database !== $cauHinh['db_name']) {
        throw new DomainException('Chức năng ghi nghiệp vụ chưa được mở trên hệ thống chính. Chỉ được xem dữ liệu.');
    }
}
