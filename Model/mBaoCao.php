<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
class clsMBaoCao
{

    public function layBoLoc()
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            // Chỉ đọc danh mục thật; phần tổng hợp N-X-T nằm ngoài M1.
            $kho = mysqli_query($conn, "SELECT maKho,tenKho FROM Kho WHERE trangThai='HOAT_DONG' ORDER BY maKho");
            $hang = mysqli_query($conn, "SELECT maMH,tenMH,dvt FROM MatHang WHERE trangThai='DANG_KINH_DOANH' ORDER BY maMH");
            return ['dsKho' => mysqli_fetch_all($kho, MYSQLI_ASSOC),
            'dsMatHang' => mysqli_fetch_all($hang, MYSQLI_ASSOC)];
        }
        finally {
            $p->dongketnoi($conn);
        }
    }
}
