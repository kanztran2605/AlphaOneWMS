<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/../Model/mBaoCao.php';
class clsCBaoCao
{
    

    public function chuanBi($taiKhoan)
    {
        $p = new clsMBaoCao();
        if (!in_array($taiKhoan['maVT'], ['GD', 'ADMIN'], true) || $taiKhoan['trangThai'] !== 'HOAT_DONG' || $taiKhoan['trangThaiVT'] !== 'HOAT_DONG') {
            throw new DomainException('Chỉ Giám đốc/Admin được xem báo cáo nhập – xuất – tồn.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            throw new LogicException('Báo cáo chỉ nhận yêu cầu GET và không thay đổi dữ liệu.');
        }
        $duLieu = $p->layBoLoc();
        $duLieu['loi'] = [];
        $duLieu['thongBao'] = '';
        $duLieu['bang'] = [];
        $duLieu['bieuDo'] = [];
        $duLieu['maKho'] = docChuoi($_GET, 'maKho');
        $duLieu['maMH'] = docChuoi($_GET, 'maMH');
        $duLieu['tu_ngay'] = docChuoi($_GET, 'tu_ngay', date('Y-m-01'));
        $duLieu['den_ngay'] = docChuoi($_GET, 'den_ngay', date('Y-m-d'));
        foreach (['tu_ngay', 'den_ngay'] as $cot) {
            $ngay = $duLieu[$cot];
            if ($ngay !== '') {
                $date = DateTime::createFromFormat('!Y-m-d', $ngay);
                if (!$date || $date->format('Y-m-d') !== $ngay) {
                    $duLieu['loi'][] = 'Khoảng thời gian không hợp lệ. Vui lòng kiểm tra lại.';
                }
            }
        }
        if ($duLieu['tu_ngay'] === '' || $duLieu['den_ngay'] === '' || $duLieu['tu_ngay'] > $duLieu['den_ngay']) {
            $duLieu['loi'][] = 'Khoảng thời gian không hợp lệ. Vui lòng kiểm tra lại.';
        }
        if (($duLieu['maKho'] !== '' && !in_array($duLieu['maKho'], array_column($duLieu['dsKho'], 'maKho'), true)) || ($duLieu['maMH'] !== '' && !in_array($duLieu['maMH'],
        array_column($duLieu['dsMatHang'], 'maMH'), true))) {
            $duLieu['loi'][] = 'Kho hoặc mặt hàng không hợp lệ. Vui lòng chọn lại.';
        }
        if ($duLieu['loi']) {
            http_response_code(422);
        } else {
            try {
                $baoCao = $p->layBaoCao($duLieu['maKho'], $duLieu['maMH'], $duLieu['tu_ngay'], $duLieu['den_ngay']);
                $duLieu = array_merge($duLieu, $baoCao);
                if (!$duLieu['bang']) {
                    $duLieu['thongBao'] = 'Không tìm thấy dữ liệu nhập – xuất – tồn kho phù hợp với tiêu chí thống kê.';
                }
            } catch (UnexpectedValueException $e) {
                http_response_code(409);
                $duLieu['loi'][] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('bao_cao_nxt: ' . get_class($e) . ' code=' . $e->getCode());
                http_response_code(503);
                $duLieu['loi'][] = 'Không thể tải dữ liệu báo cáo nhập – xuất – tồn kho. Vui lòng thử lại sau.';
            }
        }
        return array_merge($duLieu, $this->chuanBiBieuDo($duLieu));
    }

    // Chỉ tổ chức dữ liệu hiển thị. Không thay phép tính NXT hoặc nguồn chứng từ.
    public function chuanBiBieuDo($duLieu)
    {
        $nhom = [
            'vo' => ['ten' => 'Vỏ bút', 'hang' => []],
            'dau' => ['ten' => 'Đầu bút', 'hang' => []],
            'co_che' => ['ten' => 'Cơ chế', 'hang' => []],
            'muc' => ['ten' => 'Mực bút', 'hang' => []],
            'thanh_pham' => ['ten' => 'Thành phẩm', 'hang' => []]
        ];
        $nhomKho = ['NL01' => 'vo', 'NL02' => 'vo', 'NL03' => 'dau', 'NL04' => 'co_che', 'NL05' => 'muc'];
        $danhMuc = [];
        foreach ($duLieu['danhMucBieuDo'] as $hang) {
            $cacNhom = [];
            foreach (explode(',', $hang['dsKho'] ?? '') as $kho) {
                if (isset($nhomKho[$kho])) $cacNhom[$nhomKho[$kho]] = true;
            }
            $maNhom = !empty($hang['laThanhPham']) ? 'thanh_pham' : (count($cacNhom) === 1 ? key($cacNhom) : 'khac');
            $hang['nhom'] = $maNhom;
            $danhMuc[$hang['maMH']] = $hang;
            if (!isset($nhom[$maNhom])) $nhom[$maNhom] = ['ten' => 'Khác / chưa phân nhóm', 'hang' => []];
            $nhom[$maNhom]['hang'][$hang['maMH']] = $hang;
        }
        // Không bỏ sót một mã mới nếu danh mục thay đổi trong lúc tải báo cáo.
        foreach (array_merge($duLieu['bang'], $duLieu['bieuDo']) as $hang) {
            if (!isset($danhMuc[$hang['maMH']])) {
                $hang['nhom'] = 'khac';
                $danhMuc[$hang['maMH']] = $hang;
                if (!isset($nhom['khac'])) $nhom['khac'] = ['ten' => 'Khác / chưa phân nhóm', 'hang' => []];
                $nhom['khac']['hang'][$hang['maMH']] = $hang;
            }
        }
        $nhomChon = docChuoi($_GET, 'nhom', 'vo');
        if (!isset($nhom[$nhomChon])) $nhomChon = 'vo';
        // Bộ lọc mặt hàng luôn được ưu tiên, không mở rộng sang toàn nhóm.
        if (isset($danhMuc[$duLieu['maMH']])) $nhomChon = $danhMuc[$duLieu['maMH']]['nhom'];
        $donVi = [];
        foreach ($nhom[$nhomChon]['hang'] as $hang) {
            if ($duLieu['maMH'] === '' || $duLieu['maMH'] === $hang['maMH']) $donVi[$hang['dvt']] = $hang['dvt'];
        }
        $dvt = docChuoi($_GET, 'don_vi');
        if (!isset($donVi[$dvt])) $dvt = $donVi ? reset($donVi) : '';
        $cheDo = docChuoi($_GET, 'kieu_bieu_do', 'ma_hang');
        if (!in_array($cheDo, ['ma_hang', 'thoi_gian'], true)) $cheDo = 'ma_hang';
        $theoMa = [];
        $theoNgay = [];
        $chiTietNgay = [];
        $tonCuoi = [];
        $soNgay = 0;
        if (!$duLieu['loi'] && $duLieu['tu_ngay'] !== '' && $duLieu['den_ngay'] !== '') {
            $soNgay = (new DateTimeImmutable($duLieu['tu_ngay']))->diff(new DateTimeImmutable($duLieu['den_ngay']))->days;
        }
        $moc = $soNgay > 366 ? 'thang' : ($soNgay > 60 ? 'tuan' : 'ngay');
        foreach ($duLieu['bieuDo'] as $dong) {
            if ($danhMuc[$dong['maMH']]['nhom'] !== $nhomChon || $dong['dvt'] !== $dvt) continue;
            $chiTietNgay[] = $dong;
            $ma = $dong['maMH'];
            if (!isset($theoMa[$ma])) $theoMa[$ma] = ['nhan' => $ma, 'ten' => $dong['tenMH'], 'slNhap' => '0', 'slXuat' => '0'];
            $ngay = new DateTimeImmutable($dong['ngay']);
            if ($moc === 'thang') $ngay = $ngay->modify('first day of this month');
            if ($moc === 'tuan') $ngay = $ngay->modify('-' . ((int)$ngay->format('N') - 1) . ' days');
            $khoa = $ngay->format('Y-m-d');
            if (!isset($theoNgay[$khoa])) {
                $nhan = $moc === 'thang' ? $ngay->format('m/Y') : $ngay->format('d/m/Y');
                $theoNgay[$khoa] = ['nhan' => $nhan, 'ten' => $moc === 'tuan' ? 'Tuần bắt đầu ' . $nhan : $nhan, 'slNhap' => '0', 'slXuat' => '0'];
            }
            foreach (['slNhap', 'slXuat'] as $cot) {
                $theoMa[$ma][$cot] = bcadd($theoMa[$ma][$cot], $dong[$cot], 3);
                $theoNgay[$khoa][$cot] = bcadd($theoNgay[$khoa][$cot], $dong[$cot], 3);
            }
        }
        foreach ($duLieu['bang'] as $dong) {
            if ($danhMuc[$dong['maMH']]['nhom'] !== $nhomChon || $dong['dvt'] !== $dvt) continue;
            $ma = $dong['maMH'];
            if (!isset($tonCuoi[$ma])) $tonCuoi[$ma] = ['maMH' => $ma, 'tenMH' => $dong['tenMH'], 'soLuong' => '0'];
            $tonCuoi[$ma]['soLuong'] = bcadd($tonCuoi[$ma]['soLuong'], $dong['tonCuoi'], 3);
        }
        ksort($theoMa);
        ksort($theoNgay);
        return ['nhomHang' => $nhom, 'nhomChon' => $nhomChon, 'donViBieuDo' => $donVi, 'dvtBieuDo' => $dvt,
            'cheDoBieuDo' => $cheDo, 'mocThoiGian' => $moc, 'cotBieuDo' => $cheDo === 'ma_hang' ? $theoMa : $theoNgay,
            'tongTheoMa' => $theoMa, 'chiTietNgay' => $chiTietNgay, 'tonCuoiBieuDo' => $tonCuoi];
    }
}
