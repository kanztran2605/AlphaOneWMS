<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mKeHoachSX.php';
class clsCKeHoachSX
{
    public $model;

    public function __construct() {
        $this->model = new clsMKeHoachSX();
    }

    public function thongBaoKetQua($taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVDPK', 'QUAN_DOC', 'ADMIN'], true)
         || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Bạn không có quyền xem kết quả xử lý kế hoạch.');
        }
        return ['dsThongBao' => $this->model->layThongBaoKetQua($taiKhoan)];
    }

    private function kiemTraQuyen($taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['GD', 'ADMIN'], true)
         || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Giám đốc/Admin đang hoạt động được duyệt kế hoạch sản xuất.');
        }
    }

    private function docMa($nguon, $ten)
    {
        $ma = docChuoi($nguon, $ten);
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $ma)) {
            throw new clsLoiKHSX('Mã kế hoạch sản xuất không hợp lệ.');
        }
        return $ma;
    }

    private function chuyenTrang($maKHSX, $thongBao)
    {
        $_SESSION['m2_flash'] = $thongBao;
        $url = 'index.php?page=duyet_ke_hoach&action=view';
        if ($maKHSX !== '') {
            $url .= '&maKHSX=' . rawurlencode($maKHSX);
        }
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function taiFileMau()
    {
        if (!class_exists('ZipArchive') || !class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            throw new clsLoiKHSX('Cần cài PhpSpreadsheet và bật PHP extension zip để tải mẫu Excel.');
        }
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('KHSX');
        $headers = ['maKHSX', 'maDH', 'ngayBD', 'ngayHT', 'maMH', 'maX', 'slSX', 'ghiChuKHSX', 'ghiChuChiTiet'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF123B70');
        $sheet->freezePane('A2');
        foreach (range('A', 'I') as $cot) {
            $sheet->getColumnDimension($cot)->setWidth(18);
        }
        $huongDan = $book->createSheet();
        $huongDan->setTitle('HuongDan');
        $huongDan->fromArray([
        ['HƯỚNG DẪN NHẬP KHSX'],
        ['Mỗi dòng là một sản phẩm/xưởng của kế hoạch; lặp maKHSX nếu kế hoạch có nhiều chi tiết.'],
        ['Cột bắt buộc: maKHSX, maDH, ngayBD, ngayHT, maMH, maX, slSX.'],
        ['Ngày dùng yyyy-mm-dd, dd/mm/yyyy hoặc kiểu ngày Excel; slSX > 0 và tối đa 3 số thập phân.'],
        ['Không dùng công thức. Toàn bộ file được kiểm tra trước và lưu trong một giao dịch.'],
        ], null, 'A1');
        $huongDan->getColumnDimension('A')->setWidth(110);
        $huongDan->getStyle('A1')->getFont()->setBold(true)->getColor()->setARGB('FF123B70');
        $book->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="mau_nhap_khsx.xlsx"');
        header('Cache-Control: no-store');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        $book->disconnectWorksheets();
        exit;
    }

    public function xuLy($action, $taiKhoan)
    {
        $this->kiemTraQuyen($taiKhoan);
        $hopLe = ['view', 'template', 'import', 'approve', 'reject'];
        if (!in_array($action, $hopLe, true)) {
            throw new InvalidArgumentException('Thao tác KHSX không hợp lệ.');
        }
        $laPost = in_array($action, ['import', 'approve', 'reject'], true);
        if ($laPost && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            throw new LogicException('Thao tác lưu KHSX chỉ nhận POST.');
        }
        if ($laPost && !csrfHopLe()) {
            throw new DomainException('Phiên biểu mẫu không hợp lệ hoặc đã hết hạn.');
        }
        if (!$laPost && $_SERVER['REQUEST_METHOD'] !== 'GET') {
            throw new InvalidArgumentException('Trang KHSX chỉ nhận GET.');
        }
        $duLieu = ['loi' => [], 'chiTietLoi' => [], 'maTrung' => [], 'thongBao' => '', 'chiTiet' => null,
        'coNguoiXuLy' => $this->model->daCoNguoiXuLy()];
        try {
            if ($laPost) {
                $cauHinh = include __DIR__ . '/../config.php';
                if ($cauHinh['db_name'] === 'alphaone'
                    || ($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true) {
                    throw new DomainException('Chức năng ghi nghiệp vụ chưa được mở trên hệ thống chính. Chỉ được xem dữ liệu.');
                }
            }
            if ($action === 'template') {
                $this->taiFileMau();
            }
            if ($action === 'import') {
                $file = $_FILES['file_excel'] ?? null;
                if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)
                 || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                 || !is_uploaded_file($file['tmp_name'] ?? '')) {
                    throw new clsLoiKHSX('Chưa nhận được file Excel hợp lệ. Hãy chọn lại file .xlsx không quá 5 MB.');
                }
                $ketQua = $this->model->nhapExcel($file['tmp_name'], (string)$file['name'], $taiKhoan['maTK']);
                $this->chuyenTrang($ketQua['maKHSX'][0] ?? '', 'Đã nhập ' . $ketQua['soKeHoach']
                . ' KHSX và ' . $ketQua['soChiTiet'] . ' dòng chi tiết.');
            }
            if ($action === 'approve') {
                $ma = $this->docMa($_POST, 'maKHSX');
                $ketQua = $this->model->duyet($ma, $taiKhoan['maTK']);
                $thongBao = $ketQua['trangThai'] === 'SAN_SANG_SX'
                ? 'Duyệt kế hoạch thành công: nguyên liệu đủ, kế hoạch sẵn sàng sản xuất.'
                : 'Đã duyệt kế hoạch nhưng thiếu nguyên liệu; đơn bổ sung nguyên liệu đã được tạo.';
                $this->chuyenTrang($ma, $thongBao);
            }
            if ($action === 'reject') {
                $ma = $this->docMa($_POST, 'maKHSX');
                $this->model->tuChoi($ma, docChuoi($_POST, 'lyDoTC'), $taiKhoan['maTK']);
                $this->chuyenTrang($ma, 'Từ chối kế hoạch sản xuất thành công. Tồn kho không thay đổi.');
            }
        }
        catch (clsLoiKHSX $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
            $duLieu['chiTietLoi'] = $e->chiTiet;
            $duLieu['maTrung'] = $e->maTrung;
        }
        catch (DomainException $e) {
            http_response_code(403);
            $duLieu['loi'][] = $e->getMessage();
        }
        catch (Throwable $e) {
            // Ghi mã lỗi, không công bố SQL, file upload hoặc thông tin nhạy cảm.
            error_log('M2 action=' . $action . '; type=' . get_class($e) . '; code=' . $e->getCode());
            http_response_code(503);
            $duLieu['loi'][] = $action === 'import'
            ? 'Không thể lưu file kế hoạch. Toàn bộ giao dịch đã được hoàn tác. Vui lòng thử lại.'
            : 'Không thể lưu kết quả xử lý kế hoạch sản xuất. Toàn bộ giao dịch đã được hoàn tác. Vui lòng thử lại.';
        }
        if (isset($_SESSION['m2_flash'])) {
            $duLieu['thongBao'] = (string)$_SESSION['m2_flash'];
            unset($_SESSION['m2_flash']);
        }
        $duLieu['dsKeHoach'] = $this->model->layDanhSach();
        $maXem = docChuoi($_GET, 'maKHSX');
        if ($maXem === '' && in_array($action, ['approve', 'reject'], true)) {
            $maXem = docChuoi($_POST, 'maKHSX');
        }
        if ($maXem !== '') {
            try {
                $duLieu['chiTiet'] = $this->model->layChiTiet($this->docMa(['maKHSX' => $maXem], 'maKHSX'));
            }
            catch (clsLoiKHSX $e) {
                http_response_code(404);
                $duLieu['loi'][] = $e->getMessage();
            }
        }
        return ['view' => 'View/keHoach/duyetKeHoachSX.php', 'data' => $duLieu];
    }
}
