<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
include_once __DIR__ . '/mChinhSachGhiNghiepVu.php';
$m2Autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($m2Autoload)) {
    include_once $m2Autoload;
}
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
class clsLoiKHSX extends DomainException
{
    public $chiTiet;
    public $maTrung = [];

    public function __construct($thongBao, $chiTiet = [])
    {
        parent::__construct($thongBao);
        $this->chiTiet = $chiTiet;
    }
}
class clsMKeHoachSX
{
    private $coCotNguoiXuLy = null;

    public function daCoNguoiXuLy()
    {
        if ($this->coCotNguoiXuLy === null) {
            $this->coCotNguoiXuLy = (bool)$this->doc("SELECT COLUMN_NAME FROM information_schema.columns
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kehoachsx' AND COLUMN_NAME='maTKXL'");
        }
        return $this->coCotNguoiXuLy;
    }

    private function kiemTraNguoiXuLy($conn, $maTK, $canLuuNguoiXuLy = true)
    {
        if ($canLuuNguoiXuLy && !$this->daCoNguoiXuLy()) {
            throw new clsLoiKHSX('Chức năng xử lý kế hoạch hiện chưa sẵn sàng. Vui lòng liên hệ quản trị viên.');
        }
        $tk = $this->truyVan($conn, "SELECT t.maTK FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT
            WHERE t.maTK=? AND t.maVT IN ('GD','ADMIN') AND t.trangThai='HOAT_DONG'
              AND v.trangThai='HOAT_DONG' LOCK IN SHARE MODE", [$maTK]);
        if (!$tk) {
            throw new clsLoiKHSX('Người xử lý không có quyền hoặc đã ngừng hoạt động.');
        }
    }

    private function napExcel()
    {
        if (!class_exists(IOFactory::class) || !class_exists('ZipArchive')) {
            throw new clsLoiKHSX('Cần PhpSpreadsheet và PHP extension zip để đọc/tải mẫu Excel.');
        }
    }
    // Phép tính DECIMAL chính xác, phù hợp cột DECIMAL(18,3), không dùng float cho quyết định tồn.

    private function soLuong($giaTri)
    {
        if (!is_int($giaTri) && !is_float($giaTri) && !is_string($giaTri)) {
            throw new clsLoiKHSX('Số lượng không phải số.');
        }
        $s = trim((string)$giaTri);
        if (!preg_match('/^\d{1,15}(?:\.\d{1,3})?$/D', $s)) {
            throw new clsLoiKHSX('Số lượng vượt miền DECIMAL(18,3) hoặc sai định dạng.');
        }
        return bcadd($s, '0', 3);
    }

    private function truyVan($conn, $sql, $thamSo = [])
    {
        $stmt = mysqli_prepare($conn, $sql);
        try {
            if ($thamSo) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSo)), ...$thamSo);
            }
            mysqli_stmt_execute($stmt);
            // mysqli_affected_rows(conn) có thể về -1 sau khi statement đã đóng.
            if (mysqli_stmt_field_count($stmt) === 0) {
                return mysqli_stmt_affected_rows($stmt);
            }
            return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        }
        finally {
            mysqli_stmt_close($stmt);
        }
    }

    private function doc($sql, $thamSo = [])
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            return $this->truyVan($conn, $sql, $thamSo);
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function layDanhSach()
    {
        $join = $this->daCoNguoiXuLy() ? 'LEFT JOIN TaiKhoan t ON t.maTK=k.maTKXL' : 'LEFT JOIN TaiKhoan t ON 1=0';
        return $this->doc("SELECT k.maKHSX,k.ngayLap,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,
            k.maDH,d.hanGiao,kh.tenKH,t.tenDN AS nguoiXuLy,COUNT(ct.maCTKHSX) AS soDong,
            COALESCE(SUM(ct.slSX),0) AS tongSLSX
            FROM KeHoachSX k JOIN DonHang d ON d.maDH=k.maDH JOIN KhachHang kh ON kh.maKH=d.maKH
            LEFT JOIN ChiTietKHSX ct ON ct.maKHSX=k.maKHSX
            $join
            GROUP BY k.maKHSX,k.ngayLap,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,k.maDH,d.hanGiao,kh.tenKH,t.tenDN
            ORDER BY CASE k.trangThai WHEN 'CHO_DUYET' THEN 0 ELSE 1 END,k.ngayLap DESC,k.maKHSX");
    }

    public function layThongBaoKetQua($taiKhoan)
    {
        // Thông báo trong ứng dụng lấy từ kết quả đã COMMIT, không cần tạo bảng mới.
        $dieuKien = '';
        $params = [];
        if ($taiKhoan['maVT'] === 'QUAN_DOC') {
            $dieuKien = " AND EXISTS (SELECT 1 FROM ChiTietKHSX ct JOIN PhanCongXuong pc ON pc.maX=ct.maX
                JOIN Xuong x ON x.maX=ct.maX WHERE ct.maKHSX=k.maKHSX AND pc.maTK=? AND x.trangThai='HOAT_DONG')";
            $params[] = $taiKhoan['maTK'];
        }
        elseif (!in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true)) {
            throw new clsLoiKHSX('Không có quyền đọc kết quả kế hoạch tại trang này.');
        }
        return $this->doc("SELECT k.maKHSX,k.maDH,k.ngayBD,k.ngayHT,k.trangThai,k.tgXL,k.lyDoTC
            FROM KeHoachSX k WHERE k.trangThai IN ('SAN_SANG_SX','CHO_BO_SUNG_NL','TU_CHOI')" . $dieuKien . '
            ORDER BY k.tgXL DESC,k.maKHSX', $params);
    }

    public function layChiTiet($maKHSX)
    {
        $join = $this->daCoNguoiXuLy() ? 'LEFT JOIN TaiKhoan t ON t.maTK=k.maTKXL' : 'LEFT JOIN TaiKhoan t ON 1=0';
        $ds = $this->doc('SELECT k.*,d.ngayDat,d.hanGiao,d.trangThai AS trangThaiDH,
            kh.maKH,kh.tenKH,kh.sdt,kh.diaChi,t.tenDN AS nguoiXuLy
            FROM KeHoachSX k JOIN DonHang d ON d.maDH=k.maDH
            JOIN KhachHang kh ON kh.maKH=d.maKH ' . $join . '
            WHERE k.maKHSX=?', [$maKHSX]);
        if (!$ds) {
            throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
        }
        $keHoach = $ds[0];
        $keHoach['chiTiet'] = $this->doc('SELECT ct.maCTKHSX,ct.maMH,m.tenMH,m.dvt,ct.slSX,ct.ghiChu,
            x.maX,x.tenX,COALESCE(SUM(dh.slDat),0) AS slDat
            FROM ChiTietKHSX ct JOIN MatHang m ON m.maMH=ct.maMH JOIN Xuong x ON x.maX=ct.maX
            LEFT JOIN ChiTietDH dh ON dh.maDH=? AND dh.maMH=ct.maMH
            WHERE ct.maKHSX=?
            GROUP BY ct.maCTKHSX,ct.maMH,m.tenMH,m.dvt,ct.slSX,ct.ghiChu,x.maX,x.tenX
            ORDER BY ct.maCTKHSX', [$keHoach['maDH'], $maKHSX]);
        $keHoach['nguyenLieu'] = $this->tinhNhuCau($maKHSX);
        $keHoach['dinhMuc'] = $this->doc('SELECT ct.maCTKHSX,ct.maMH AS maMHSP,dm.maMHNL,dm.slCan
            FROM ChiTietKHSX ct JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
            WHERE ct.maKHSX=? ORDER BY ct.maCTKHSX,dm.maMHNL', [$maKHSX]);
        $keHoach['boSung'] = $this->doc('SELECT d.maDBS,d.trangThai,c.maMHNL,c.slCan,c.slTon,c.slThieu
            FROM DonBoSungNL d JOIN ChiTietBoSungNL c ON c.maDBS=d.maDBS WHERE d.maKHSX=?
            ORDER BY d.maDBS,c.maMHNL', [$maKHSX]);
        $keHoach['thieuDinhMuc'] = $this->doc('SELECT ct.maMH,m.tenMH FROM ChiTietKHSX ct
            JOIN MatHang m ON m.maMH=ct.maMH LEFT JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
            WHERE ct.maKHSX=? GROUP BY ct.maMH,m.tenMH HAVING COUNT(dm.maDM)=0', [$maKHSX]);
        return $keHoach;
    }

    private function tonKhaDung($conn, $maMHNL)
    {
        $ton = $this->truyVan($conn, "SELECT COALESCE(SUM(t.slTon),0) AS slTon
            FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo JOIN ViTriKho v ON v.maVTK=t.maVTK
            JOIN Kho k ON k.maKho=v.maKho
            WHERE l.maMH=? AND l.trangThai='DANG_LUU_KHO' AND v.trangThai='HOAT_DONG'
              AND (l.hsd IS NULL OR l.hsd>=CURRENT_DATE)
              AND k.trangThai='HOAT_DONG' AND k.loaiKho='NGUYEN_LIEU'", [$maMHNL])[0]['slTon'];
        $choXuat = $this->truyVan($conn, "SELECT COALESCE(SUM(pb.slDieuPhoi-pb.slDaXuat),0) AS slChoXuat
            FROM PhanBoXuatKho pb JOIN ChiTietYCXuat ct ON ct.maCTYX=pb.maCTYX
            WHERE ct.maMH=? AND pb.trangThai='DA_DIEU_PHOI'", [$maMHNL])[0]['slChoXuat'];
        $con = bcsub($ton, $choXuat, 3);
        return bccomp($con, '0', 3) < 0 ? '0.000' : $con;
    }

    private function tinhNhuCauBangKetNoi($conn, $maKHSX)
    {
        $ds = $this->truyVan($conn, 'SELECT dm.maMHNL,m.tenMH,m.dvt,
            CEILING(SUM(ct.slSX*dm.slCan)*1000)/1000 AS slCan
            FROM ChiTietKHSX ct JOIN DinhMucNL dm ON dm.maMHSP=ct.maMH
            JOIN NguyenLieu nl ON nl.maMH=dm.maMHNL JOIN MatHang m ON m.maMH=nl.maMH
            WHERE ct.maKHSX=? GROUP BY dm.maMHNL,m.tenMH,m.dvt ORDER BY dm.maMHNL', [$maKHSX]);
        foreach ($ds as &$dong) {
            $dong['slTon'] = $this->tonKhaDung($conn, $dong['maMHNL']);
            $thieu = bcsub($dong['slCan'], $dong['slTon'], 3);
            $dong['slThieu'] = bccomp($thieu, '0', 3) > 0 ? $thieu : '0.000';
        }
        unset($dong);
        return $ds;
    }

    public function tinhNhuCau($maKHSX)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            return $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function taoMa($tienTo, $nguon)
    {
        return $tienTo . strtoupper(substr(hash('sha256', $nguon), 0, 20 - strlen($tienTo)));
    }

    public function duyet($maKHSX, $maTK)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK);
            $ds = $this->truyVan($conn, 'SELECT * FROM KeHoachSX WHERE maKHSX=? FOR UPDATE', [$maKHSX]);
            if (!$ds) {
                throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
            }
            if ($ds[0]['trangThai'] !== 'CHO_DUYET') {
                throw new clsLoiKHSX('Kế hoạch sản xuất đã được xử lý hoặc trạng thái đã thay đổi. Vui lòng tải lại dữ liệu.');
            }
            $chiTiet = $this->truyVan($conn, 'SELECT maCTKHSX,maMH,maX,slSX FROM ChiTietKHSX
                WHERE maKHSX=? FOR UPDATE', [$maKHSX]);
            if (!$chiTiet) {
                throw new clsLoiKHSX('Kế hoạch chưa có chi tiết sản xuất.');
            }
            $nguon = [];
            foreach ($chiTiet as $i => $dong) {
                $nguon[] = $dong + ['dongExcel' => $i+1, 'maKHSX' => $maKHSX, 'maDH' => $ds[0]['maDH'],
                'ngayBD' => $ds[0]['ngayBD'], 'ngayHT' => $ds[0]['ngayHT'], 'ghiChuKHSX' => $ds[0]['ghiChu'] ?? ''];
            }
            if (!$ds[0]['ngayBD'] || !$ds[0]['ngayHT'] || $ds[0]['ngayHT'] < $ds[0]['ngayBD']) {
                throw new clsLoiKHSX('Ngày bắt đầu/hoàn thành của kế hoạch không hợp lệ.');
            }
            // Duyệt phải đối chiếu lại nguồn đơn hàng, số lượng, xưởng và định mức hiện tại.
            $this->kiemTraDuLieuNhap($conn, $nguon, true, $maKHSX);
            foreach ($chiTiet as $dong) {
                $hopLe = $this->truyVan($conn, "SELECT x.maX FROM Xuong x JOIN XuongSanPham xs
                    ON xs.maX=x.maX AND xs.maMH=? JOIN MatHang m ON m.maMH=?
                    WHERE x.maX=? AND x.trangThai='HOAT_DONG' AND m.trangThai='DANG_KINH_DOANH'", [$dong['maMH'], $dong['maMH'], $dong['maX']]);
                if (!$hopLe) {
                    throw new clsLoiKHSX('Sản phẩm hoặc phân công xưởng của kế hoạch không còn hợp lệ.');
                }
                if (!$this->truyVan($conn, 'SELECT maDM FROM DinhMucNL WHERE maMHSP=? FOR UPDATE', [$dong['maMH']])) {
                    throw new clsLoiKHSX('Sản phẩm ' . $dong['maMH'] . ' chưa có định mức nguyên liệu hợp lệ.');
                }
            }
            try {
                $nguyenLieu = $this->tinhNhuCauBangKetNoi($conn, $maKHSX);
            }
            catch (mysqli_sql_exception $e) {
                error_log('M2: không truy xuất được tồn khả dụng; mã lỗi ' . $e->getCode());
                throw new clsLoiKHSX('Không thể kiểm tra tình trạng nguyên liệu. Vui lòng thử lại.');
            }
            if (!$nguyenLieu) {
                throw new clsLoiKHSX('Không thể xác định nhu cầu nguyên liệu của kế hoạch.');
            }
            $thieu = [];
            foreach ($nguyenLieu as $dong) {
                if (bccomp($dong['slThieu'], '0', 3) > 0) {
                    $thieu[] = $dong;
                }
            }
            if ($thieu) {
                if ($this->truyVan($conn, 'SELECT maDBS FROM DonBoSungNL WHERE maKHSX=? FOR UPDATE', [$maKHSX])) {
                    throw new clsLoiKHSX('Kế hoạch đã có đơn bổ sung nguyên liệu; không tạo trùng.');
                }
                $maDBS = $this->taoMa('DB', $maKHSX);
                $this->truyVan($conn, "INSERT INTO DonBoSungNL(maDBS,ngayTao,trangThai,ghiChu,maKHSX)
                    VALUES(?,CURRENT_DATE,'CHO_NHAP_NL',?,?)", [$maDBS, 'Tự động tạo khi duyệt KHSX thiếu nguyên liệu.', $maKHSX]);
                foreach ($thieu as $dong) {
                    $maCTBS = $this->taoMa('BS', $maDBS . '|' . $dong['maMHNL']);
                    $this->truyVan($conn, 'INSERT INTO ChiTietBoSungNL
                        (maCTBS,slCan,slTon,slThieu,ghiChu,maDBS,maMHNL) VALUES(?,?,?,?,?,?,?)',
                    [$maCTBS, $dong['slCan'], $dong['slTon'], $dong['slThieu'], 'Thiếu tại thời điểm duyệt KHSX.', $maDBS, $dong['maMHNL']]);
                }
                $trangThai = 'CHO_BO_SUNG_NL';
            }
            else {
                $trangThai = 'SAN_SANG_SX';
            }
            $soDong = $this->truyVan($conn, "UPDATE KeHoachSX SET trangThai=?,lyDoTC=NULL,tgXL=NOW(),maTKXL=?
                WHERE maKHSX=? AND trangThai='CHO_DUYET'", [$trangThai, $maTK, $maKHSX]);
            if ($soDong !== 1) {
                throw new clsLoiKHSX('Trạng thái kế hoạch vừa thay đổi. Vui lòng tải lại.');
            }
            mysqli_commit($conn);
            $transaction = false;
            return ['trangThai' => $trangThai, 'thieu' => $thieu];
        }
        catch (Throwable $e) {
            if ($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function tuChoi($maKHSX, $lyDo, $maTK)
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 500) {
            throw new clsLoiKHSX('Lý do từ chối bắt buộc và không vượt quá 500 ký tự.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK);
            $ds = $this->truyVan($conn, 'SELECT trangThai FROM KeHoachSX WHERE maKHSX=? FOR UPDATE', [$maKHSX]);
            if (!$ds) {
                throw new clsLoiKHSX('Kế hoạch sản xuất không tồn tại.');
            }
            if ($ds[0]['trangThai'] !== 'CHO_DUYET') {
                throw new clsLoiKHSX('Kế hoạch sản xuất đã được xử lý hoặc trạng thái đã thay đổi. Vui lòng tải lại dữ liệu.');
            }
            $soDong = $this->truyVan($conn, "UPDATE KeHoachSX SET trangThai='TU_CHOI',lyDoTC=?,tgXL=NOW(),maTKXL=?
                WHERE maKHSX=? AND trangThai='CHO_DUYET'", [$lyDo, $maTK, $maKHSX]);
            if ($soDong !== 1) {
                throw new clsLoiKHSX('Trạng thái kế hoạch vừa thay đổi. Vui lòng tải lại.');
            }
            mysqli_commit($conn);
            $transaction = false;
        }
        catch (Throwable $e) {
            if ($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    private function docNgayExcel($cell, $dong, $tenCot, &$loi)
    {
        $giaTri = $cell->getValue();
        try {
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                throw new RuntimeException();
            }
            if (is_numeric($giaTri)) {
                if (!ExcelDate::isDateTime($cell) || (float)$giaTri < 1 || (float)$giaTri > 2958465
                 || floor((float)$giaTri) != (float)$giaTri) {
                    throw new RuntimeException();
                }
                $ngay = ExcelDate::excelToDateTimeObject((float)$giaTri);
            }
            else {
                $chuoi = trim((string)$giaTri);
                $ngay = false;
                foreach (['!Y-m-d', '!d/m/Y'] as $dinhDang) {
                    $thu = DateTime::createFromFormat($dinhDang, $chuoi);
                    $mau = $dinhDang === '!Y-m-d' ? 'Y-m-d' : 'd/m/Y';
                    if ($thu && $thu->format($mau) === $chuoi) {
                        $ngay = $thu;
                        break;
                    }
                }
                if (!$ngay) {
                    throw new RuntimeException();
                }
            }
            if ($ngay->format('Y')<'1900' || $ngay->format('Y')>'9999') {
                throw new RuntimeException();
            }
            return $ngay->format('Y-m-d');
        }
        catch (Throwable $e) {
            $loi[] = "Dòng $dong, cột $tenCot: ngày không hợp lệ; dùng yyyy-mm-dd, dd/mm/yyyy hoặc ngày Excel.";
            return '';
        }
    }

    private function docExcel($file, $tenFile)
    {
        $this->napExcel();
        if (!class_exists(IOFactory::class)) {
            throw new clsLoiKHSX('Chưa cài PhpSpreadsheet. Hãy chạy composer install.');
        }
        if (!class_exists('ZipArchive')) {
            throw new clsLoiKHSX('PHP chưa bật extension zip nên chưa thể đọc file .xlsx.');
        }
        if (!is_file($file) || filesize($file) === 0 || filesize($file) > 5 * 1024 * 1024
         || strtolower(pathinfo($tenFile, PATHINFO_EXTENSION)) !== 'xlsx') {
            throw new clsLoiKHSX('File không đúng định dạng. Vui lòng dùng .xlsx không quá 5 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'], true)) {
            throw new clsLoiKHSX('Nội dung file không phải workbook .xlsx hợp lệ.');
        }
        try {
            // Chặn zip bomb và tài liệu nhúng trước khi thư viện nạp workbook vào RAM.
            $zip = new ZipArchive();
            if ($zip->open($file) !== true) {
                throw new RuntimeException();
            }
            try {
                $size = 0;
                for ($i = 0; $i<$zip->numFiles; $i++) {
                    $entry = $zip->statIndex($i);
                    $size += $entry['size'];
                    if ($size>20*1024*1024 || $zip->numFiles>500
                     || preg_match('~(vbaProject|externalLinks/|embeddings/)~i', $entry['name'])) {
                        throw new RuntimeException();
                    }
                }
            }
            finally {
                $zip->close();
            }
            if (IOFactory::identify($file) !== 'Xlsx') {
                throw new RuntimeException();
            }
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(false);
            $infos = $reader->listWorksheetInfo($file);
            $sheetInfo = [];
            foreach ($infos as $thongTinSheet) {
                if ($thongTinSheet['worksheetName'] === 'KHSX') {
                    $sheetInfo[] = $thongTinSheet;
                }
            }
            if (count($sheetInfo) !== 1 || $sheetInfo[0]['totalRows']>1001 || $sheetInfo[0]['totalColumns']>9) {
                throw new clsLoiKHSX('Cần sheet KHSX, tối đa 1000 dòng dữ liệu và 9 cột.');
            }
            $reader->setLoadSheetsOnly('KHSX');
            $book = $reader->load($file);
        }
        catch (clsLoiKHSX $e) {
            throw $e;
        }
        catch (Throwable $e) {
            throw new clsLoiKHSX('Không đọc được file Excel. File có thể hỏng hoặc không đúng định dạng .xlsx.');
        }
        try {
            $sheet = $book->getSheet(0);
            $soDong = $sheet->getHighestDataRow();
            $soCot = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            if ($soDong < 2 || $soDong > 1001 || $soCot > 9) {
                throw new clsLoiKHSX('File phải có 1–1000 dòng dữ liệu và không quá 9 cột.');
            }
            $choPhep = ['makhsx', 'madh', 'ngaybd', 'ngayht', 'mamh', 'max', 'slsx', 'ghichukhsx', 'ghichuchitiet'];
            $batBuoc = ['makhsx', 'madh', 'ngaybd', 'ngayht', 'mamh', 'max', 'slsx'];
            $cot = [];
            $loi = [];
            for ($i = 1; $i <= $soCot; $i++) {
                $ten = strtolower(trim((string)$sheet->getCell([$i, 1])->getValue()));
                if ($ten === '') {
                    $loi[] = 'Cột '. $i .' thiếu tên.';
                    continue;
                }
                if (!in_array($ten, $choPhep, true)) {
                    $loi[] = 'Cột không hỗ trợ: ' . $ten;
                    continue;
                }
                if (isset($cot[$ten])) {
                    $loi[] = 'Cột bị lặp: ' . $ten;
                    continue;
                }
                $cot[$ten] = $i;
            }
            $thieuCot = array_values(array_diff($batBuoc, array_keys($cot)));
            if ($thieuCot) {
                $loi[] = 'Thiếu cột bắt buộc: ' . implode(', ', $thieuCot);
            }
            if ($loi) {
                throw new clsLoiKHSX('Cấu trúc file Excel không hợp lệ.', $loi);
            }
            $ds = [];
            for ($r = 2; $r <= $soDong; $r++) {
                $coDuLieu = false;
                foreach ($cot as $c) {
                    if (trim((string)$sheet->getCell([$c, $r])->getValue()) !== '') {
                        $coDuLieu = true;
                        break;
                    }
                }
                if (!$coDuLieu) {
                    continue;
                }
                foreach ($cot as $ten => $c) {
                    if ($sheet->getCell([$c, $r])->getDataType() === DataType::TYPE_FORMULA) {
                        $loi[] = "Dòng $r, cột $ten: không chấp nhận công thức; hãy dán giá trị.";
                    }
                    if (in_array($sheet->getCell([$c, $r])->getDataType(), [DataType::TYPE_BOOL, DataType::TYPE_ERROR], true)) {
                        $loi[] = "Dòng $r, cột $ten: ô boolean/lỗi Excel không hợp lệ.";
                    }
                }
                $dong = ['dongExcel' => $r];
                foreach (['makhsx' => 'maKHSX', 'madh' => 'maDH', 'mamh' => 'maMH', 'max' => 'maX'] as $ten => $dich) {
                    $dong[$dich] = strtoupper(trim((string)$sheet->getCell([$cot[$ten], $r])->getValue()));
                    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $dong[$dich])) {
                        $loi[] = "Dòng $r, cột $ten: mã trống hoặc sai cấu trúc.";
                    }
                }
                $dong['ngayBD'] = $this->docNgayExcel($sheet->getCell([$cot['ngaybd'], $r]), $r, 'ngayBD', $loi);
                $dong['ngayHT'] = $this->docNgayExcel($sheet->getCell([$cot['ngayht'], $r]), $r, 'ngayHT', $loi);
                if ($dong['ngayBD'] !== '' && $dong['ngayHT'] !== '' && $dong['ngayHT'] < $dong['ngayBD']) {
                    $loi[] = "Dòng $r: ngày hoàn thành không được trước ngày bắt đầu.";
                }
                $sl = $sheet->getCell([$cot['slsx'], $r])->getValue();
                try {
                    $dong['slSX'] = $this->soLuong($sl);
                }
                catch (clsLoiKHSX $e) {
                    $dong['slSX'] = '0.000';
                }
                if (bccomp($dong['slSX'], '0', 3) <= 0) {
                    $loi[] = "Dòng $r, cột slSX: phải là số dương và tối đa 3 chữ số thập phân.";
                    $dong['slSX'] = 0;
                }
                $dong['ghiChuKHSX'] = isset($cot['ghichukhsx'])
                ? trim((string)$sheet->getCell([$cot['ghichukhsx'], $r])->getValue()) : '';
                $dong['ghiChuChiTiet'] = isset($cot['ghichuchitiet'])
                ? trim((string)$sheet->getCell([$cot['ghichuchitiet'], $r])->getValue()) : '';
                if (mb_strlen($dong['ghiChuKHSX'])>500 || mb_strlen($dong['ghiChuChiTiet'])>500) {
                    $loi[] = "Dòng $r: ghi chú không vượt quá 500 ký tự.";
                }
                $ds[] = $dong;
            }
            if (!$ds) {
                $loi[] = 'File không có dòng dữ liệu.';
            }
            if ($loi) {
                throw new clsLoiKHSX('Dữ liệu Excel không hợp lệ; không lưu dòng nào.', array_slice($loi, 0, 50));
            }
            return $ds;
        }
        finally {
            $book->disconnectWorksheets();
            unset($book);
        }
    }

    private function kiemTraDuLieuNhap($conn, $ds, $khoa = false, $maHienTai = null)
    {
        $loi = [];
        $keHoach = [];
        $cap = [];
        $tongMoi = [];
        $maTrung = [];
        foreach ($ds as $dong) {
            $r = $dong['dongExcel'];
            $ma = $dong['maKHSX'];
            // MySQL utf8mb4_unicode_ci so sánh mã không phân biệt hoa/thường.
            $ma = strtoupper($ma);
            $thongTin = implode('|', [$dong['maDH'], $dong['ngayBD'], $dong['ngayHT'], $dong['ghiChuKHSX']]);
            if(isset($keHoach[$ma]) && $keHoach[$ma]['thongTin'] !== $thongTin) {
                $loi[] = "Dòng $r: thông tin chung của KHSX $ma không nhất quán.";
            }
            elseif(!isset($keHoach[$ma])) {
                $keHoach[$ma] = ['thongTin' => $thongTin, 'dong' => $dong];
            }
            $khoaDong = strtoupper($ma.'|'.$dong['maMH'].'|'.$dong['maX']);
            if(isset($cap[$khoaDong])) {
                $loi[] = "Dòng $r: sản phẩm/xưởng bị lặp trong KHSX $ma.";
            }
            $cap[$khoaDong] = true;
            $tongKey = strtoupper($dong['maDH'].'|'.$dong['maMH']);
            $tongMoi[$tongKey] = bcadd($tongMoi[$tongKey] ?? '0', $dong['slSX'], 3);
        }
        $themKhoa = $khoa?' FOR UPDATE':'';
        foreach($keHoach as $ma => $item) {
            if ($maHienTai !== null && strcasecmp($ma, $maHienTai) === 0) {
                continue;
            }
            if($this->truyVan($conn, 'SELECT maKHSX FROM KeHoachSX WHERE maKHSX=?'.$themKhoa, [$ma])) {
                $loi[] = 'Mã kế hoạch sản xuất đã tồn tại: '.$ma.'.';
                $maTrung[] = $ma;
            }
        }
        $daKiem = [];
        foreach($ds as $dong) {
            $r = $dong['dongExcel'];
            $key = $dong['maDH'].'|'.$dong['maMH'].'|'.$dong['maX'];
            if(isset($daKiem[$key])) {
                continue;
            }
            $daKiem[$key] = true;
            if(!$this->truyVan($conn, 'SELECT maDH FROM DonHang WHERE maDH=?'.$themKhoa, [$dong['maDH']])) {
                $loi[] = "Dòng $r: mã đơn hàng không tồn tại.";
                continue;
            }
            $dat = $this->truyVan($conn, "SELECT ct.slDat FROM ChiTietDH ct JOIN SanPham sp ON sp.maMH=ct.maMH
                JOIN MatHang m ON m.maMH=sp.maMH WHERE ct.maDH=? AND ct.maMH=? AND m.trangThai='DANG_KINH_DOANH'".$themKhoa,
            [$dong['maDH'], $dong['maMH']]);
            if(!$dat) {
                $loi[] = "Dòng $r: sản phẩm không tồn tại/không hoạt động hoặc không thuộc đơn hàng.";
                continue;
            }
            $xuong = $this->truyVan($conn, "SELECT x.maX FROM Xuong x JOIN XuongSanPham xs ON xs.maX=x.maX
                WHERE x.maX=? AND xs.maMH=? AND x.trangThai='HOAT_DONG'".$themKhoa, [$dong['maX'], $dong['maMH']]);
            if(!$xuong) {
                $loi[] = "Dòng $r: xưởng không tồn tại/không hoạt động hoặc không sản xuất sản phẩm này.";
            }
            $dms = $this->truyVan($conn, 'SELECT dm.slCan,m.trangThai FROM DinhMucNL dm
                JOIN NguyenLieu nl ON nl.maMH=dm.maMHNL JOIN MatHang m ON m.maMH=nl.maMH
                WHERE dm.maMHSP=?'.$themKhoa, [$dong['maMH']]);
            if(!$dms) {
                $loi[] = "Dòng $r: sản phẩm chưa có định mức nguyên liệu hợp lệ.";
            }
            foreach($dms as $dm) {
                if(bccomp($dm['slCan'], '0', 3) <= 0 || $dm['trangThai'] !== 'DANG_KINH_DOANH') {
                    $loi[] = "Dòng $r: định mức không dương hoặc nguyên liệu ngừng kinh doanh.";
                }
            }
        }
        foreach($tongMoi as $key => $slMoi) {
            [$maDH, $maMH] = explode('|', $key, 2);
            $dat = $this->truyVan($conn, 'SELECT slDat FROM ChiTietDH WHERE maDH=? AND maMH=?'.$themKhoa, [$maDH, $maMH]);
            $slDat = '0';
            foreach($dat as $x) {
                $slDat = bcadd($slDat, $x['slDat'], 3);
            }
            $cu = $this->truyVan($conn, "SELECT ct.slSX FROM ChiTietKHSX ct JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
                WHERE k.maDH=? AND ct.maMH=? AND k.trangThai<>'TU_CHOI' AND (? IS NULL OR k.maKHSX<>?)".$themKhoa,
            [$maDH, $maMH, $maHienTai, $maHienTai]);
            $slCu = '0';
            foreach($cu as $x) {
                $slCu = bcadd($slCu, $x['slSX'], 3);
            }
            if(bccomp(bcadd($slCu, $slMoi, 3), $slDat, 3)>0) {
                $loi[] = "Đơn $maDH, sản phẩm $maMH: tổng số lượng sản xuất vượt số lượng đặt còn lại.";
            }
        }
        if($loi) {
            $e = new clsLoiKHSX('Dữ liệu Excel không hợp lệ; không lưu dòng nào.', array_slice(array_values(array_unique($loi)), 0, 50));
            $e->maTrung = $maTrung;
            throw $e;
        }
        return $keHoach;
    }

    public function nhapExcel($file, $tenFile, $maTK)
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $transaction = false;
        try {
            kiemTraGhiNghiepVu($conn);
            $ds = $this->docExcel($file, $tenFile);
            $this->kiemTraDuLieuNhap($conn, $ds, false);
            mysqli_query($conn, 'SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            mysqli_begin_transaction($conn);
            $transaction = true;
            $this->kiemTraNguoiXuLy($conn, $maTK, false);
            $keHoach = $this->kiemTraDuLieuNhap($conn, $ds, true);
            foreach($keHoach as $ma => $item) {
                $d = $item['dong'];
                $this->truyVan($conn, "INSERT INTO KeHoachSX
                    (maKHSX,ngayLap,ngayBD,ngayHT,trangThai,lyDoTC,tgXL,ghiChu,maDH)
                    VALUES(?,CURRENT_DATE,?,?,'CHO_DUYET',NULL,NULL,?,?)",
                [$ma, $d['ngayBD'], $d['ngayHT'], $d['ghiChuKHSX']?:null, $d['maDH']]);
            }
            foreach($ds as $i => $d) {
                $maCT = $this->taoMa('CT', $d['maKHSX'].'|'.$d['maMH'].'|'.$d['maX'].'|'.$i);
                $this->truyVan($conn, 'INSERT INTO ChiTietKHSX(maCTKHSX,slSX,ghiChu,maKHSX,maMH,maX) VALUES(?,?,?,?,?,?)',
                [$maCT, $d['slSX'], $d['ghiChuChiTiet']?:null, $d['maKHSX'], $d['maMH'], $d['maX']]);
            }
            mysqli_commit($conn);
            $transaction = false;
            return ['soKeHoach' => count($keHoach), 'soChiTiet' => count($ds), 'maKHSX' => array_keys($keHoach)];
        }
        catch(Throwable $e) {
            if($transaction) {
                mysqli_rollback($conn);
            }
            throw $e;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
