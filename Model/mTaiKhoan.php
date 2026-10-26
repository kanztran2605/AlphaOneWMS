<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
class clsMTaiKhoan
{

    private function themTenHienThi($tk)
    {
        if (!$tk) {
            return null;
        }
        $names = include __DIR__ . '/../config/tai_khoan_hien_thi.php';
        $tk['tenHienThi'] = $names[$tk['maTK']] ?? ($tk['tenVT'] ?? $tk['tenDN']);
        return $tk;
    }
    // M1 chỉ đọc dữ liệu. Không có câu lệnh ghi tài khoản/phân công.

    private function docDanhSach($sql, $thamSo = [])
    {
        $p = new clsKetnoi();
        $conn = $p->moketnoi();
        try {
            $stmt = mysqli_prepare($conn, $sql);
            if ($thamSo) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSo)), ...$thamSo);
            }
            mysqli_stmt_execute($stmt);
            $ds = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
            mysqli_stmt_close($stmt);
            return $ds;
        }
        finally {
            $p->dongketnoi($conn);
        }
    }

    public function layTheoTenDN($tenDN)
    {
        $ds = $this->docDanhSach('SELECT t.maTK,t.tenDN,t.matKhau,t.maVT,
            t.trangThai,v.tenVT,v.trangThai AS trangThaiVT
            FROM TaiKhoan t JOIN VaiTro v ON t.maVT=v.maVT WHERE t.tenDN=? LIMIT 1', [$tenDN]);
        return $this->themTenHienThi($ds ? $ds[0] : null);
    }

    public function layTheoMa($maTK)
    {
        $ds = $this->docDanhSach('SELECT t.maTK,t.tenDN,t.email,t.sdt,t.trangThai,
            t.ngayTao,t.ngayCN,t.maVT,v.tenVT,v.trangThai AS trangThaiVT
            FROM TaiKhoan t LEFT JOIN VaiTro v ON t.maVT=v.maVT WHERE t.maTK=? LIMIT 1', [$maTK]);
        return $this->themTenHienThi($ds ? $ds[0] : null);
    }

    public function layDanhSach($tuKhoa = '')
    {
        $tim = '%' . $tuKhoa . '%';
        $ds = $this->docDanhSach('SELECT t.maTK,t.tenDN,t.email,t.sdt,t.maVT,
            t.trangThai,v.tenVT FROM TaiKhoan t LEFT JOIN VaiTro v ON t.maVT=v.maVT
            WHERE t.maTK LIKE ? OR t.tenDN LIKE ? ORDER BY t.maTK', [$tim, $tim]);
        foreach ($ds as &$tk) {
            $tk = $this->themTenHienThi($tk);
        }
        return $ds;
    }

    public function layVaiTro()
    {
        return $this->docDanhSach("SELECT maVT,tenVT,trangThai FROM VaiTro
            WHERE maVT IN ('GD','NVDPK','NVQLK','QC','QUAN_DOC','ADMIN') ORDER BY maVT");
    }

    public function layKho()
    {
        return $this->docDanhSach('SELECT maKho,tenKho,trangThai FROM Kho ORDER BY maKho');
    }

    public function layXuong()
    {
        return $this->docDanhSach('SELECT maX,tenX,trangThai FROM Xuong ORDER BY maX');
    }

    public function layPhanCongKho($maTK)
    {
        return $this->docDanhSach('SELECT k.maKho,k.tenKho,k.trangThai FROM PhanCongKho p
            JOIN Kho k ON p.maKho=k.maKho WHERE p.maTK=? ORDER BY k.maKho', [$maTK]);
    }

    public function layPhanCongXuong($maTK)
    {
        return $this->docDanhSach('SELECT x.maX,x.tenX,x.trangThai FROM PhanCongXuong p
            JOIN Xuong x ON p.maX=x.maX WHERE p.maTK=? ORDER BY x.maX', [$maTK]);
    }
}
