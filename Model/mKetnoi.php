<?php
defined('ALPHAONE') || exit;
class clsKetnoi
{
    function moketnoi()
    {
        // Lỗi SQL phải đi qua catch/rollback của Model.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = mysqli_connect("localhost", "admin", "123456", "alphaone", 3306);
        mysqli_set_charset($conn, "utf8mb4");
        return $conn;
    }

    function dongketnoi($conn)
    {
        $conn->close();
    }
}
