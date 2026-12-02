<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mTraCuuHangLo.php';
class clsCTraCuuHangLo
{
    public function xuLy($action, $taiKhoan, $page = 'tra_cuu_hang_hoa')
    {
        if ($action !== 'view' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            throw new LogicException('Tra cứu chỉ nhận GET.');
        }
        $boLoc = [];
        foreach ([
            'maMH',
            'maLo',
            'maKho',
            'maVTK',
            'trangThai',
            'tu_khoa',
            'mau',
            'loaiDau',
            'loaiHang',
            'tu_ngay',
            'den_ngay'
        ] as $k) {
            $boLoc[$k] = docChuoi($_GET, $k);
            if (mb_strlen($boLoc[$k]) > 150) {
                throw new InvalidArgumentException('Tiêu chí tra cứu quá dài.');
            }
        }
        if (!in_array($boLoc['loaiHang'], [
            '',
            'SAN_PHAM',
            'NGUYEN_LIEU'
        ], true) || !in_array($boLoc['trangThai'], [
            '',
            'DANG_KINH_DOANH',
            'NGUNG_KINH_DOANH'
        ], true)) {
            throw new InvalidArgumentException('Loại hàng/trạng thái không hợp lệ.');
        }
        foreach (['tu_ngay', 'den_ngay'] as $k) {
            if ($boLoc[$k] !== '') {
                $duLieu = DateTime::createFromFormat('!Y-m-d', $boLoc[$k]);
                if (!$duLieu || $duLieu->format('Y-m-d') !== $boLoc[$k]) {
                    throw new InvalidArgumentException('Ngày không hợp lệ.');
                }
            }
        }
        if (($boLoc['tu_ngay'] === '') !== ($boLoc['den_ngay'] === '') || $boLoc['tu_ngay'] > $boLoc['den_ngay']) {
            throw new InvalidArgumentException('Từ ngày không được sau Đến ngày; cần chọn đủ khoảng ngày.');
        }
        if (!in_array($page, ['tra_cuu_hang_hoa', 'tra_cuu_lo_hang'], true)) {
            throw new InvalidArgumentException('Trang tra cứu không hợp lệ.');
        }
        if ($page === 'tra_cuu_hang_hoa') {
            $boLoc['maLo'] = '';
            $boLoc['maVTK'] = '';
        }
        $model = new clsMTraCuuHangLo();
        $data = $model->traCuu($taiKhoan, $boLoc);
        $data['loc'] = $boLoc;
        $data['page'] = $page;
        return [
            'view' => 'View/traCuu/traCuuHangLo.php',
            'data' => $data
        ];
    }
}
