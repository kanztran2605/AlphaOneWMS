<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mTraCuu.php';
class clsCTraCuu
{
    public function xuLy($action, $taiKhoan, $page = 'lich_su_nhap_xuat')
    {
        if (!in_array($taiKhoan['maVT'], [
            'GD',
            'ADMIN',
            'NVDPK',
            'NVQLK'
        ], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Bạn không có quyền tra cứu chứng từ kho.');
        }
        if ($action !== 'view' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            throw new LogicException('Tra cứu chỉ nhận GET, không thay đổi dữ liệu.');
        }
        $loc = [
            'loai' => docChuoi($_GET, 'loai', 'nhap'),
            'che_do' => docChuoi($_GET, 'che_do', 'lich_su'),
            'trangThai' => docChuoi($_GET, 'trangThai'),
            'trang' => 1
        ];
        if ($page === 'lap_phieu_xuat') {
            $loc['loai'] = 'xuat';
            $loc['che_do'] = 'chung_tu';
        }
        $duLieu = [
            'loi' => [],
            'dsKho' => [],
            'dsPhieu' => [],
            'chiTiet' => null,
            'tong' => 0,
            'trang' => 1,
            'soTrang' => 1,
            'pageTraCuu' => $page
        ];
        $duLieu['message'] = $_SESSION['tp_flash'] ?? '';
        unset($_SESSION['tp_flash']);
        foreach ([
            'maMH',
            'maLo',
            'maKho',
            'tu_ngay',
            'den_ngay',
            'id',
            'nguon'
        ] as $cot) {
            $loc[$cot] = docChuoi($_GET, $cot);
        }
        if (!in_array($loc['loai'], ['nhap', 'xuat'], true) || !in_array($loc['che_do'], ['lich_su', 'chung_tu'], true) || !in_array($loc['trangThai'],
        [
            '',
            'DA_XAC_NHAN',
            'CHO_XAC_NHAN',
            'HUY'
        ], true)) {
            throw new InvalidArgumentException('Loại tra cứu hoặc trạng thái không hợp lệ.');
        }
        foreach ([
            'maMH',
            'maLo',
            'maKho',
            'id',
            'nguon'
        ] as $cot) {
            if ($loc[$cot] !== '' && !preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $loc[$cot])) {
                $duLieu['loi'][] = 'Tiêu chí tìm kiếm không hợp lệ: ' . $cot . '.';
            }
        }
        foreach (['tu_ngay', 'den_ngay'] as $cot) {
            $ngay = DateTime::createFromFormat('!Y-m-d', $loc[$cot]);
            if ($loc[$cot] !== '' && (!$ngay || $ngay->format('Y-m-d') !== $loc[$cot])) {
                $duLieu['loi'][] = 'Tiêu chí tìm kiếm không hợp lệ: ngày không đúng định dạng.';
            }
        }
        if (($loc['tu_ngay'] === '') !== ($loc['den_ngay'] === '') || $loc['tu_ngay'] > $loc['den_ngay']) {
            $duLieu['loi'][] = 'Tiêu chí tìm kiếm không hợp lệ: chọn đủ Từ ngày - Đến ngày theo thứ tự tăng dần.';
        }
        $trang = docChuoi($_GET, 'trang', '1');
        if (!ctype_digit($trang) || (int) $trang < 1 || strlen($trang) > 6) {
            $duLieu['loi'][] = 'Số trang không hợp lệ.';
        } else {
            $loc['trang'] = (int) $trang;
        }
        $model = new clsMTraCuu();
        try {
            $duLieu['dsKho'] = $model->layKho($taiKhoan);
            if ($loc['maKho'] !== '' && !in_array($loc['maKho'], array_column($duLieu['dsKho'], 'maKho'), true)) {
                throw new DomainException('Kho ngoài phạm vi được phép tra cứu.');
            }
            if (!$duLieu['loi']) {
                $duLieu = array_merge($duLieu, $model->layDanhSach($taiKhoan, $loc));
                if ($loc['id'] !== '') {
                    if ($loc['nguon'] === '') {
                        throw new InvalidArgumentException('Thiếu mã phiếu nguồn.');
                    }
                    $duLieu['chiTiet'] = $model->layChiTiet($taiKhoan, $loc['loai'], $loc['id'], $loc['nguon']);
                }
            } else {
                http_response_code(422);
            }
        } catch (DomainException $e) {
            throw $e;
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            $duLieu['loi'][] = $e->getMessage();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('lich_su_' . $loc['loai'] . ': ' . get_class($e) . ' code=' . $e->getCode());
            $duLieu['loi'][] = 'Không thể tải lịch sử ' . ($loc['loai'] === 'nhap' ? 'nhập' : 'xuất') . ' kho. Vui lòng thử lại sau.';
        }
        $duLieu['loc'] = $loc;
        return [
            'view' => 'View/traCuu/traCuuLichSuNhapXuatKho.php',
            'data' => $duLieu
        ];
    }
}
