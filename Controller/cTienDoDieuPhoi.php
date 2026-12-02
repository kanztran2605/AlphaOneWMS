<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mTienDoDieuPhoi.php';
class clsCTienDoDieuPhoi
{
    public function xuLy($action, $taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['NVDPK', 'ADMIN'], true)) {
            throw new DomainException('Bạn không được phép truy cập chức năng này.');
        }
        if ($action !== 'view' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            throw new LogicException('Tiến độ chỉ nhận GET.');
        }
        $boLoc = [];
        foreach ([
            'chieu',
            'loai',
            'maPhieu',
            'maKho',
            'trangThai',
            'tuNgay',
            'denNgay'
        ] as $k) {
            $boLoc[$k] = docChuoi($_GET, $k);
        }
        if ($boLoc['loai'] === '') {
            $boLoc['loai'] = docChuoi($_GET, 'loaiNhap');
        }
        $id = docChuoi($_GET, 'id');
        $duLieu = [
            'boLoc' => $boLoc,
            'loi' => [],
            'dsKho' => [],
            'dsPhieu' => [],
            'phieu' => null
        ];
        try {
            if (!in_array($boLoc['chieu'], [
                '',
                'nhap',
                'xuat'
            ], true) || !in_array($boLoc['loai'], [
                '',
                'NHAP_NGUYEN_LIEU',
                'NHAP_THANH_PHAM',
                'NHAP_HANG_LOI',
                'XUAT_NGUYEN_LIEU',
                'XUAT_THANH_PHAM'
            ], true) || !in_array($boLoc['trangThai'], [
                '',
                'CHO_KIEM_DINH',
                'CHO_DIEU_PHOI',
                'DA_DIEU_PHOI',
                'KHONG_CO_HANG_DAT',
                'DA_NHAP_KHO',
                'DA_XUAT_KHO',
                'HUY'
            ], true)) {
                throw new InvalidArgumentException('Chiều, loại hoặc trạng thái không hợp lệ.');
            }
            if ($boLoc['chieu'] !== '' && $boLoc['loai'] !== '' && !str_starts_with($boLoc['loai'], strtoupper($boLoc['chieu']) . '_')) {
                throw new InvalidArgumentException('Chiều nghiệp vụ và loại phiếu không khớp.');
            }
            foreach ([
                $id,
                $boLoc['maPhieu'],
                $boLoc['maKho']
            ] as $ma) {
                if ($ma !== '' && !preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $ma)) {
                    throw new InvalidArgumentException('Mã tìm kiếm không hợp lệ.');
                }
            }
            foreach (['tuNgay', 'denNgay'] as $key) {
                if ($boLoc[$key] !== '') {
                    $dt = DateTime::createFromFormat('!Y-m-d', $boLoc[$key]);
                    if (!$dt || $dt->format('Y-m-d') !== $boLoc[$key]) {
                        throw new InvalidArgumentException('Định dạng ngày không hợp lệ.');
                    }
                }
            }
            if ($boLoc['tuNgay'] !== '' && $boLoc['denNgay'] !== '' && $boLoc['tuNgay'] > $boLoc['denNgay']) {
                throw new InvalidArgumentException('Từ ngày không được sau Đến ngày.');
            }
            $modelTienDoDieuPhoi = new clsMTienDoDieuPhoi();
            $duLieu = array_merge($duLieu, $modelTienDoDieuPhoi->layDuLieu($taiKhoan, $boLoc, $id));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $duLieu['loi'][] = $e->getMessage();
        } catch (OutOfBoundsException $e) {
            http_response_code(404);
            $duLieu['loi'][] = $e->getMessage();
        } catch (UnexpectedValueException $e) {
            http_response_code(409);
            $duLieu['loi'][] = 'Số liệu tiến độ chưa nhất quán. Không thể hiển thị kết quả.';
        } catch (Throwable $e) {
            http_response_code(503);
            error_log('tien_do_dieu_phoi ' . $e->getMessage());
            $duLieu['loi'][] = 'Không thể tải tiến độ điều phối. Vui lòng thử lại.';
        }
        return [
            'view' => 'View/dieuPhoi/xemTienDoDieuPhoi.php',
            'data' => $duLieu
        ];
    }
}
