<?php
// Tên hiển thị theo danh sách đã chốt; không chứa mật khẩu, không thay schema.
defined('ALPHAONE') || exit;
$names = [
    'ADMIN' => 'Admin',
    'GD' => 'Giám Đốc',
    'NVDPK' => 'Nhân Viên Điều Phối Kho',
    'QC' => 'Nhân Viên Kiểm Định Chất Lượng',
    'NVQLKXL01' => 'Nhân Viên Quản Lý Kho XL01',
];
foreach (['NL', 'TP'] as $type) {
    for ($i = 1; $i <= 5; $i++) {
        $code = $type . sprintf('%02d', $i);
        $names['NVQLK' . $code] = 'Nhân Viên Quản Lý Kho ' . $code;
    }
}
for ($i = 1; $i <= 5; $i++) {
    $code = 'XG' . sprintf('%02d', $i);
    $names['QD' . $code] = 'Quản Đốc Xưởng ' . $code;
}
return $names;
