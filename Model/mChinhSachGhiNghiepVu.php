<?php
defined('ALPHAONE') || exit;
// Kiểm tra cờ vận hành và database thực, không tin thông số gửi từ trình duyệt.
function kiemTraGhiNghiepVu($conn)
{
    $cauHinh = include __DIR__ . '/../config.php';
    $ketQua = mysqli_query($conn, 'SELECT DATABASE() AS tenDatabase');
    $database = mysqli_fetch_assoc($ketQua)['tenDatabase'];
    mysqli_free_result($ketQua);
    if (($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true || $database !== 'alphaone') {
        throw new DomainException('Chức năng ghi nghiệp vụ đang tạm khóa. Chỉ được xem dữ liệu.');
    }
}
