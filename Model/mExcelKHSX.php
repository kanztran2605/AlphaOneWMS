<?php
defined('ALPHAONE') || exit;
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
class clsMExcelKHSX
{
    private function napExcel()
    {
        if (!class_exists(IOFactory::class) || !class_exists('ZipArchive'))
        {
            throw new clsLoiKHSX('Cần PhpSpreadsheet và PHP extension zip để đọc/tải mẫu Excel.');
        }
    }
    // Phép tính DECIMAL chính xác, phù hợp cột DECIMAL(18,3), không dùng float cho quyết định tồn.

    private function soLuong($giaTri)
    {
        if (!is_int($giaTri) && !is_float($giaTri) && !is_string($giaTri)) {
            throw new clsLoiKHSX('Số lượng không phải số.');
        }
        $s = trim((string) $giaTri);
        if (!preg_match('/^\d{1,15}(?:\.\d{1,3})?$/D', $s)) {
            throw new clsLoiKHSX('Số lượng vượt miền DECIMAL(18,3) hoặc sai định dạng.');
        }
        return bcadd($s, '0', 3);
    }

    private function docNgayExcel($cell, $dong, $tenCot, & $loi)
    {
        $giaTri = $cell->getValue();
        try {
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                throw new RuntimeException();
            }
            if (is_numeric($giaTri)) {
                if (!ExcelDate::isDateTime($cell) || (float) $giaTri < 1 || (float) $giaTri > 2958465 || floor((float) $giaTri) != (float) $giaTri) {
                    throw new RuntimeException();
                }
                $ngay = ExcelDate::excelToDateTimeObject((float) $giaTri);
            } else {
                $chuoi = trim((string) $giaTri);
                $ngay = false;
                foreach (['!Y-m-d', '!d/m/Y'] as $dinhDang) {
                    $thu = DateTime::createFromFormat($dinhDang, $chuoi);
                    if ($dinhDang === '!Y-m-d') {
                        $mau = 'Y-m-d';
                    } else {
                        $mau = 'd/m/Y';
                    }
                    if ($thu && $thu->format($mau) === $chuoi) {
                        $ngay = $thu;
                        break;
                    }
                }
                if (!$ngay) {
                    throw new RuntimeException();
                }
            }
            if ($ngay->format('Y') < '1900' || $ngay->format('Y') > '9999') {
                throw new RuntimeException();
            }
            return $ngay->format('Y-m-d');
        } catch (Throwable $e) {
            $loi[] = "Dòng $dong, cột $tenCot: ngày không hợp lệ; dùng yyyy-mm-dd, dd/mm/yyyy hoặc ngày Excel.";
            return '';
        }
    }

    public function docExcel($file, $tenFile)
    {
        $this->napExcel();
        if (!class_exists(IOFactory::class))
        {
            throw new clsLoiKHSX('Chưa cài PhpSpreadsheet. Hãy chạy composer install.');
        }
        if (!class_exists('ZipArchive')) {
            throw new clsLoiKHSX('PHP chưa bật extension zip nên chưa thể đọc file .xlsx.');
        }
        if (!is_file($file) || filesize($file) === 0 || filesize($file) > 5 * 1024 * 1024 || strtolower(pathinfo($tenFile,
        PATHINFO_EXTENSION)) !== 'xlsx') {
            throw new clsLoiKHSX('File không đúng định dạng. Vui lòng dùng .xlsx không quá 5 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime, [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream'
        ], true)) {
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
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->statIndex($i);
                    $size += $entry['size'];
                    if ($size > 20 * 1024 * 1024 || $zip->numFiles > 500 || preg_match('~(vbaProject|externalLinks/|embeddings/)~i',
                    $entry['name'])) {
                        throw new RuntimeException();
                    }
                }
            } finally {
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
            if (count($sheetInfo) !== 1 || $sheetInfo[0]['totalRows'] > 1001 || $sheetInfo[0]['totalColumns'] > 9) {
                throw new clsLoiKHSX('Cần sheet KHSX, tối đa 1000 dòng dữ liệu và 9 cột.');
            }
            $reader->setLoadSheetsOnly('KHSX');
            $book = $reader->load($file);
        } catch (clsLoiKHSX $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new clsLoiKHSX('Không đọc được file Excel. File có thể hỏng hoặc không đúng định dạng .xlsx.');
        }
        try {
            $sheet = $book->getSheet(0);
            $soDong = $sheet->getHighestDataRow();
            $soCot = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            if ($soDong < 2 || $soDong > 1001 || $soCot > 9) {
                throw new clsLoiKHSX('File phải có 1–1000 dòng dữ liệu và không quá 9 cột.');
            }
            $choPhep = [
                'makhsx',
                'madh',
                'ngaybd',
                'ngayht',
                'mamh',
                'max',
                'slsx',
                'ghichukhsx',
                'ghichuchitiet'
            ];
            $batBuoc = [
                'makhsx',
                'madh',
                'ngaybd',
                'ngayht',
                'mamh',
                'max',
                'slsx'
            ];
            $cot = [];
            $loi = [];
            for ($i = 1; $i <= $soCot; $i++) {
                $ten = strtolower(trim((string) $sheet->getCell([$i, 1])->getValue()));
                if ($ten === '') {
                    $loi[] = 'Cột ' . $i . ' thiếu tên.';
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
                foreach ($cot as $conn) {
                    if (trim((string) $sheet->getCell([$conn, $r])->getValue()) !== '') {
                        $coDuLieu = true;
                        break;
                    }
                }
                if (!$coDuLieu) {
                    continue;
                }
                foreach ($cot as $ten => $conn) {
                    if ($sheet->getCell([$conn, $r])->getDataType() === DataType::TYPE_FORMULA) {
                        $loi[] = "Dòng $r, cột $ten: không chấp nhận công thức; hãy dán giá trị.";
                    }
                    if (in_array($sheet->getCell([$conn, $r])->getDataType(), [DataType::TYPE_BOOL, DataType::TYPE_ERROR],
                    true)) {
                        $loi[] = "Dòng $r, cột $ten: ô boolean/lỗi Excel không hợp lệ.";
                    }
                }
                $dong = [
                    'dongExcel' => $r
                ];
                foreach ([
                    'makhsx' => 'maKHSX',
                    'madh' => 'maDH',
                    'mamh' => 'maMH',
                    'max' => 'maX'
                ] as $ten => $dich) {
                    $dong[$dich] = strtoupper(trim((string) $sheet->getCell([$cot[$ten], $r])->getValue()));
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
                    // Ô số giữ giá trị gốc; ô chuỗi không đoán dấu chấm là nghìn hay thập phân.
                    if (is_string($sl) && !preg_match('/^\d+$/D', trim($sl))) {
                        throw new clsLoiKHSX('Ô chuỗi số lượng chỉ nhận chữ số không có dấu phân cách; hãy dùng ô số Excel.');
                    }
                    $dong['slSX'] = $this->soLuong($sl);
                } catch (clsLoiKHSX $e) {
                    $loi[] = "Dòng $r, cột slSX: " . $e->getMessage();
                    $dong['slSX'] = '0.000';
                }
                if (bccomp($dong['slSX'], '0', 3) <= 0) {
                    $loi[] = "Dòng $r, cột slSX: phải là số dương và tối đa 3 chữ số thập phân.";
                    $dong['slSX'] = 0;
                }
                if (isset($cot['ghichukhsx'])) {
                    $dong['ghiChuKHSX'] = trim((string) $sheet->getCell([$cot['ghichukhsx'], $r])->getValue());
                } else {
                    $dong['ghiChuKHSX'] = '';
                }
                if (isset($cot['ghichuchitiet'])) {
                    $dong['ghiChuChiTiet'] = trim((string) $sheet->getCell([$cot['ghichuchitiet'], $r])->getValue());
                } else {
                    $dong['ghiChuChiTiet'] = '';
                }
                if (mb_strlen($dong['ghiChuKHSX']) > 500 || mb_strlen($dong['ghiChuChiTiet']) > 500) {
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
        } finally {
            $book->disconnectWorksheets();
            unset($book);
        }
    }
}
