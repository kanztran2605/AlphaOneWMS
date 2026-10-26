<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mBaoCao.php';
class clsCBaoCao
{
    public $model;

    public function __construct()
    {
        $this->model = new clsMBaoCao();
    }

    public function chuanBi($taiKhoan)
    {
        if (!in_array($taiKhoan['maVT'], ['GD', 'ADMIN'], true)
         || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Giám đốc/Admin được xem báo cáo nhập – xuất – tồn.');
        }
        $duLieu = $this->model->layBoLoc();
        $duLieu['loi'] = [];
        foreach (['maKho', 'maMH', 'tu_ngay', 'den_ngay'] as $cot) {
            $duLieu[$cot] = docChuoi($_GET, $cot);
        }
        foreach (['tu_ngay', 'den_ngay'] as $cot) {
            $ngay = $duLieu[$cot];
            if ($ngay !== '') {
                $date = DateTime::createFromFormat('!Y-m-d', $ngay);
                if (!$date || $date->format('Y-m-d') !== $ngay) {
                    $duLieu['loi'][] = 'Khoảng thời gian không hợp lệ. Vui lòng kiểm tra lại.';
                }
            }
        }
        if (($duLieu['tu_ngay'] === '') !== ($duLieu['den_ngay'] === '')
         || ($duLieu['tu_ngay'] !== '' && $duLieu['tu_ngay'] > $duLieu['den_ngay'])) {
            $duLieu['loi'][] = 'Cần chọn đủ hai ngày và Từ ngày không lớn hơn Đến ngày.';
        }
        if (($duLieu['maKho'] !== '' && !in_array($duLieu['maKho'], array_column($duLieu['dsKho'], 'maKho'), true))
         || ($duLieu['maMH'] !== '' && !in_array($duLieu['maMH'], array_column($duLieu['dsMatHang'], 'maMH'), true))) {
            $duLieu['loi'][] = 'Kho hoặc mặt hàng không hợp lệ. Vui lòng chọn lại.';
        }
        if ($duLieu['loi']) {
            http_response_code(422);
        }
        return $duLieu;
    }
}
