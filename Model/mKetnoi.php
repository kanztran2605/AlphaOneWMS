<?php
defined('ALPHAONE') || exit;
class clsKetnoi
{

    public function moketnoi()
    {
        $cauHinh = include __DIR__ . '/../config.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = mysqli_init();
        mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        try {
            mysqli_real_connect($conn, $cauHinh['db_host'], $cauHinh['db_user'],
            $cauHinh['db_password'], $cauHinh['db_name'], $cauHinh['db_port']);
            mysqli_set_charset($conn, 'utf8mb4');
            return $conn;
        }
        catch (mysqli_sql_exception $e) {
            // Chỉ trả thông báo chung, không lộ cấu hình hay câu SQL ra trình duyệt.
            throw new RuntimeException('Không thể kết nối database alphaone. Vui lòng kiểm tra MySQL và cấu hình.');
        }
    }

    public function dongketnoi($conn)
    {
        if ($conn instanceof mysqli) {
            mysqli_close($conn);
        }
    }
}
