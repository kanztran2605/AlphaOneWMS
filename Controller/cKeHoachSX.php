<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mKeHoachSX.php';
class clsCKeHoachSX
{
    

    public function thongBaoKetQua($taiKhoan)
    {
        $p = new clsMKeHoachSX();
        if (!in_array($taiKhoan['maVT'], [
            'NVDPK',
            'QUAN_DOC',
            'ADMIN'
        ], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Bạn không có quyền xem kết quả xử lý kế hoạch.');
        }
        $ds = $p->layThongBaoKetQua($taiKhoan);
        $ma = docChuoi($_GET, 'maKHSX');
        $keHoach = null;
        $noiDung = [];
        $dinhMuc = [];
        if ($ma !== '') {
            foreach ($ds as $dong) {
                if ($dong['maKHSX'] === $ma) {
                    $keHoach = $dong;
                }
            }
            if (!$keHoach) {
                throw new DomainException('Kế hoạch đã thay đổi hoặc không thuộc xưởng phụ trách.');
            }
            $chiTiet = $p->layNoiDungTheoPhamVi($taiKhoan, $ma);
            $noiDung = $chiTiet['noiDung'];
            $dinhMuc = $chiTiet['dinhMuc'];
        }
        return [
            'dsThongBao' => $ds,
            'keHoach' => $keHoach,
            'noiDung' => $noiDung,
            'dinhMuc' => $dinhMuc
        ];
    }

    private function kiemTraQuyen($taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['GD', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Giám đốc/Admin đang hoạt động được duyệt kế hoạch sản xuất.');
        }
    }

    public function xemTienDo($taiKhoan)
    {
        $p = new clsMKeHoachSX();
        if (!in_array($taiKhoan['maVT'], ['QUAN_DOC', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Quản đốc/Admin đang hoạt động được xem tiến độ sản xuất.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            throw new LogicException('Xem tiến độ chỉ nhận GET và không thay đổi dữ liệu.');
        }
        $maKHSX = docChuoi($_GET, 'maKHSX');
        $maChiTiet = docChuoi($_GET, 'maCTKHSX');
        foreach ([$maKHSX, $maChiTiet] as $ma) {
            if ($ma !== '' && !preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $ma)) {
                throw new InvalidArgumentException('Mã kế hoạch hoặc nội dung sản xuất không hợp lệ.');
            }
        }
        if ($maChiTiet !== '' && $maKHSX === '') {
            throw new InvalidArgumentException('Cần chọn kế hoạch sản xuất trước khi chọn nội dung.');
        }
        $duLieu = [
            'loi' => [],
            'thongBao' => '',
            'dsKeHoach' => [],
            'keHoach' => null,
            'dsNoiDung' => [],
            'noiDung' => null
        ];
        try {
            $duLieu = array_merge($duLieu, $p->layTienDoSanXuat($taiKhoan, $maKHSX, $maChiTiet));
            if (!$duLieu['dsKeHoach']) {
                $duLieu['thongBao'] = 'Chưa có kế hoạch sản xuất phù hợp.';
            } elseif ($duLieu['noiDung'] && !$duLieu['noiDung']['coGhiNhan']) {
                $duLieu['thongBao'] = 'Chưa ghi nhận thành phẩm hoàn thành cho nội dung sản xuất này.';
            }
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            $duLieu['loi'][] = 'Kế hoạch sản xuất đã thay đổi hoặc không còn thuộc xưởng phụ trách. Vui lòng tải lại dữ liệu.';
            $duLieu['dsKeHoach'] = $p->layTienDoSanXuat($taiKhoan, '', '')['dsKeHoach'];
        } catch (UnexpectedValueException $e) {
            http_response_code(409);
            $duLieu['loi'][] = 'Dữ liệu số lượng sản xuất không hợp lệ. Không thể tính tiến độ.';
        } catch (Throwable $e) {
            error_log('tien_do_san_xuat: ' . get_class($e) . ' code=' . $e->getCode());
            http_response_code(503);
            $duLieu['loi'][] = 'Không thể tải dữ liệu tiến độ sản xuất. Vui lòng thử lại sau.';
        }
        return [
            'view' => 'View/keHoach/xemTienDoSanXuat.php',
            'data' => $duLieu
        ];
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
        $headers = [
            'maKHSX',
            'maDH',
            'ngayBD',
            'ngayHT',
            'maMH',
            'maX',
            'slSX',
            'ghiChuKHSX',
            'ghiChuChiTiet'
        ];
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
        $p = new clsMKeHoachSX();
        $this->kiemTraQuyen($taiKhoan);
        $hopLe = [
            'view',
            'template',
            'import',
            'approve',
            'reject'
        ];
        if (!in_array($action, $hopLe, true)) {
            throw new InvalidArgumentException('Thao tác KHSX không hợp lệ.');
        }
        $laPost = in_array($action, [
            'import',
            'approve',
            'reject'
        ], true);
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
        $duLieu = [
            'loi' => [],
            'chiTietLoi' => [],
            'maTrung' => [],
            'thongBao' => '',
            'chiTiet' => null,
            'coNguoiXuLy' => $p->daCoNguoiXuLy()
        ];
        try {
            if ($laPost) {
                $cauHinh = include __DIR__ . '/../config.php';
                if (($cauHinh['cho_phep_ghi_nghiep_vu'] ?? false) !== true) {
                    throw new DomainException('Chức năng ghi nghiệp vụ chưa được mở trên hệ thống chính. Chỉ được xem dữ liệu.');
                }
            }
            if ($action === 'template') {
                $this->taiFileMau();
            }
            if ($action === 'import') {
                $this->nhapExcel($taiKhoan);
            }
            if ($action === 'approve') {
                $this->duyetKeHoach($taiKhoan);
            }
            if ($action === 'reject') {
                $this->tuChoiKeHoach($taiKhoan);
            }
        } catch (clsLoiKHSX $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
            $duLieu['chiTietLoi'] = $e->chiTiet;
            $duLieu['maTrung'] = $e->maTrung;
        } catch (DomainException $e) {
            http_response_code(403);
            $duLieu['loi'][] = $e->getMessage();
        } catch (Throwable $e) {
            // Ghi mã lỗi, không công bố SQL, file upload hoặc thông tin nhạy cảm.
            error_log('KHSX action=' . $action . '; type=' . get_class($e) . '; code=' . $e->getCode());
            http_response_code(503);
            if ($action === 'import') {
                $duLieu['loi'][] = 'Không thể lưu file kế hoạch. Toàn bộ giao dịch đã được hoàn tác. Vui lòng thử lại.';
            } else {
                $duLieu['loi'][] = 'Không thể lưu kết quả xử lý kế hoạch sản xuất. Toàn bộ giao dịch đã được hoàn tác. Vui lòng thử lại.';
            }
        }
        return $this->hienThiKeHoach($action, $duLieu);
    }

    public function nhapExcel($taiKhoan)
    {
        $p = new clsMKeHoachSX();
        $file = $_FILES['file_excel'] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new clsLoiKHSX('Chưa nhận được file Excel hợp lệ. Hãy chọn lại file .xlsx không quá 5 MB.');
        }
        $ketQua = $p->nhapExcel($file['tmp_name'], (string) $file['name'], $taiKhoan['maTK']);
        $this->chuyenTrang($ketQua['maKHSX'][0] ?? '', 'Đã nhập ' . $ketQua['soKeHoach'] . ' KHSX và ' . $ketQua['soChiTiet'] . ' dòng chi tiết.');
    }

    public function duyetKeHoach($taiKhoan)
    {
        $p = new clsMKeHoachSX();
        $ma = $this->docMa($_POST, 'maKHSX');
        $ketQua = $p->duyet($ma, $taiKhoan['maTK']);
        if ($ketQua['trangThai'] === 'SAN_SANG_SX') {
            $thongBao = 'Duyệt kế hoạch thành công: nguyên liệu đủ, kế hoạch sẵn sàng sản xuất.';
        } else {
            $thongBao = 'Đã duyệt kế hoạch nhưng thiếu nguyên liệu; đơn bổ sung nguyên liệu đã được tạo.';
        }
        $this->chuyenTrang($ma, $thongBao);
    }

    public function tuChoiKeHoach($taiKhoan)
    {
        $p = new clsMKeHoachSX();
        $ma = $this->docMa($_POST, 'maKHSX');
        $p->tuChoi($ma, docChuoi($_POST, 'lyDoTC'), $taiKhoan['maTK']);
        $this->chuyenTrang($ma, 'Từ chối kế hoạch sản xuất thành công. Tồn kho không thay đổi.');
    }

    private function hienThiKeHoach($action, $duLieu)
    {
        $p = new clsMKeHoachSX();
        if (isset($_SESSION['m2_flash'])) {
            $duLieu['thongBao'] = (string) $_SESSION['m2_flash'];
            unset($_SESSION['m2_flash']);
        }
        $boLoc = [
            'tuKhoa' => docChuoi($_GET, 'tu_khoa'),
            'trangThai' => docChuoi($_GET, 'trang_thai')
        ];
        $trangThaiHopLe = [
            '',
            'CHO_DUYET',
            'SAN_SANG_SX',
            'CHO_BO_SUNG_NL',
            'HOAN_THANH',
            'TU_CHOI'
        ];
        if (mb_strlen($boLoc['tuKhoa']) > 80 || !in_array($boLoc['trangThai'], $trangThaiHopLe, true)) {
            http_response_code(422);
            $duLieu['loi'][] = 'Bộ lọc kế hoạch không hợp lệ.';
            $boLoc = [
                'tuKhoa' => '',
                'trangThai' => ''
            ];
        }
        $duLieu['boLoc'] = $boLoc;
        $duLieu['dsKeHoach'] = $p->layDanhSach($boLoc);
        $maXem = docChuoi($_GET, 'maKHSX');
        if ($maXem === '' && in_array($action, ['approve', 'reject'], true)) {
            $maXem = docChuoi($_POST, 'maKHSX');
        }
        if ($maXem !== '') {
            try {
                $duLieu['chiTiet'] = $p->layChiTiet($this->docMa([
                    'maKHSX' => $maXem
                ], 'maKHSX'));
            } catch (clsLoiKHSX $e) {
                http_response_code(404);
                $duLieu['loi'][] = $e->getMessage();
            }
        }
        return [
            'view' => 'View/keHoach/duyetKeHoachSX.php',
            'data' => $duLieu
        ];
    }
}
