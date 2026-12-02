<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mKetnoi.php';
include_once __DIR__ . '/mChinhSachGhiNghiepVu.php';
// Kiểm tra dùng chung cho các nghiệp vụ kho; giữ một nguồn logic để tránh lệch transaction.
function kiemTraSoLuongDuong($giaTri)
{
    if (!is_scalar($giaTri) || is_bool($giaTri) || !preg_match('/^\d{1,12}(?:\.\d{1,3})?$/D', (string) $giaTri) || bccomp((string) $giaTri,
    '0', 3) <= 0) {
        throw new InvalidArgumentException('Số lượng phải dương, tối đa 3 số thập phân.');
    }
    return bcadd((string) $giaTri, '0', 3);
}
// Hàng đếm được dùng số nguyên; nguyên liệu theo thể tích giữ đủ ba số lẻ.
function kiemTraSoLuongTheoDonVi($soLuong, $donVi)
{
    if (in_array(mb_strtolower($donVi, 'UTF-8'), [
        'bút',
        'vỏ',
        'cái',
        'bộ'
    ], true) && bccomp($soLuong, bcdiv($soLuong, '1', 0), 3) !== 0) {
        throw new InvalidArgumentException('Số lượng ' . $donVi . ' phải là số nguyên.');
    }
}
function kiemTraMaChungTu($giaTri)
{
    if (!is_string($giaTri) || !preg_match('/^[a-zA-Z0-9_-]{1,20}$/D', $giaTri)) {
        throw new InvalidArgumentException('Mã không hợp lệ.');
    }
    return strtoupper($giaTri);
}
function kiemTraSoLuongBut($giaTri, $choPhepKhong = false)
{
    if (!is_scalar($giaTri) || is_bool($giaTri) || !preg_match('/^\d{1,9}(?:\.0{1,3})?$/D', (string) $giaTri)) {
        throw new InvalidArgumentException('Số lượng phải là số nguyên không âm, tối đa 999999999.');
    }
    $tong = (int) $giaTri;
    if (!$choPhepKhong && $tong === 0) {
        throw new InvalidArgumentException('Số lượng phải lớn hơn 0.');
    }
    return $tong;
}
function kiemTraVanBan($giaTri, $gioiHan = 500)
{
    if (!is_string($giaTri) || mb_strlen(trim($giaTri)) > $gioiHan) {
        throw new InvalidArgumentException('Văn bản vượt giới hạn.');
    }
    return trim($giaTri);
}
function taoMaChungTu($tienTo)
{
    return $tienTo . strtoupper(bin2hex(random_bytes(9)));
}
// Cấp mã trong transaction; khóa đặt tên giữ tới khi Model đóng kết nối sau commit/rollback.
function taoMaTuanTu($conn, $bang, $cotMa, $tienTo, $khoaDong = true)
{
    $choPhep = [
        'PhieuYCNhapKho' => ['maPYCN'],
        'PhieuNhapKho' => ['maPN'],
        'LoHang' => ['maLo'],
        'PhieuKiemKe' => ['maPKK'],
        'PhieuYCXuatKho' => ['maPYCX'],
        'PhieuXuatKho' => ['maPX'],
        'DonBoSungNL' => ['maDBS'],
        'PhanBoNhapKho' => ['maPBN', 'maNhomDP'],
        'PhanBoXuatKho' => ['maPBX', 'maNhomDP'],
        'PhieuDieuChinhTon' => ['maPDC']
    ];
    if (!isset($choPhep[$bang]) || !in_array($cotMa, $choPhep[$bang], true) || !preg_match('/^[A-Z]{2,5}$/D', $tienTo)) {
        throw new InvalidArgumentException('Cấu hình sinh mã chứng từ không hợp lệ.');
    }
    $trangThai = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT DATABASE() db,@@in_transaction trongGiaoDich'));
    $tenKhoa = $trangThai['db'] . ':ma:' . $bang . ':' . $cotMa . ':' . $tienTo;
    if ($khoaDong) {
        if (!$trangThai['trongGiaoDich']) throw new LogicException('Cấp mã ghi phải nằm trong transaction.');
        $stmt = mysqli_prepare($conn, 'SELECT GET_LOCK(?,5) daKhoa');
        mysqli_stmt_bind_param($stmt, 's', $tenKhoa);
        mysqli_stmt_execute($stmt);
        $khoa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ((int)$khoa['daKhoa'] !== 1) throw new RuntimeException('Đang có giao dịch cấp mã. Vui lòng thử lại.');
    }
    // Đơn bổ sung hiển thị tối thiểu bốn chữ số, vẫn tính cả mã năm chữ số đã cấp.
    $laDonBoSung = $bang === 'DonBoSungNL' && $tienTo === 'DBS';
    $soChuSo = $bang === 'LoHang' || $laDonBoSung ? 4 : 5;
    $bieuThuc = '^' . $tienTo . '[0-9]{4,' . ($bang === 'LoHang' ? 4 : 5) . '}$';
    $sql = "SELECT `$cotMa` ma FROM `$bang` WHERE `$cotMa` REGEXP ?";
    if ($khoaDong) $sql .= ' FOR UPDATE'; // Đọc hiện hành sau khi chờ khóa, không lấy snapshot cũ.
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $bieuThuc);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $soCuoi = 0;
    if ($laDonBoSung) {
        $maCu = require __DIR__ . '/../config/ma_don_bo_sung.php';
        foreach ($maCu as $maHienThi) {
            $soCuoi = max($soCuoi, (int)substr($maHienThi, 3));
        }
    }
    while ($row = mysqli_fetch_assoc($kq)) $soCuoi = max($soCuoi, (int)substr($row['ma'], strlen($tienTo)));
    mysqli_stmt_close($stmt);
    // Một transaction có thể xin nhiều mã nhóm trước khi INSERT các dòng phân bổ.
    static $daCap = [];
    $khoaPhien = mysqli_thread_id($conn) . ':' . $tenKhoa;
    if ($khoaDong) $soCuoi = max($soCuoi, $daCap[$khoaPhien] ?? 0);
    $soMoi = $soCuoi + 1;
    if ($soMoi > ($bang === 'LoHang' ? 9999 : 99999)) throw new RuntimeException('Đã hết dải mã ' . $tienTo . '.');
    if ($khoaDong) $daCap[$khoaPhien] = $soMoi;
    return $tienTo . str_pad((string)$soMoi, $soChuSo, '0', STR_PAD_LEFT);
}
function tinhTongSoLuong($danhSachDong, $tenCot)
{
    $tong = '0';
    foreach ($danhSachDong as $dong) {
        $tong = bcadd($tong, $dong[$tenCot] ?? '0', 3);
    }
    return $tong;
}
function kiemTraQuyenThanhPham($conn, $taiKhoan, $vaiTro)
{
    $sql = "SELECT t.maTK,t.maVT FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT
        WHERE t.maTK=? AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $taiKhoan['maTK']);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $dong = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $dong[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$dong || !in_array($dong[0]['maVT'], array_merge($vaiTro, ['ADMIN']), true)) {
        throw new DomainException('Không có quyền thực hiện thao tác.');
    }
    return $dong[0];
}
function kiemTraPhanCongXuong($conn, $taiKhoan, $maXuong)
{
    if ($taiKhoan['maVT'] === 'ADMIN') {
        return;
    }
    $sql = "SELECT p.maX FROM PhanCongXuong p JOIN Xuong x ON x.maX=p.maX
        WHERE p.maTK=? AND p.maX=? AND x.trangThai='HOAT_DONG'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $taiKhoan['maTK'], $maXuong);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuTruyVan3 = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuTruyVan3[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$duLieuTruyVan3) {
        throw new DomainException('Xưởng ngoài phân công.');
    }
}
function kiemTraPhanCongKho($conn, $taiKhoan, $maKho)
{
    if ($taiKhoan['maVT'] === 'ADMIN') {
        return;
    }
    $sql = 'SELECT maKho FROM PhanCongKho WHERE maTK=? AND maKho=?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $taiKhoan['maTK'], $maKho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuTruyVan4 = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuTruyVan4[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$duLieuTruyVan4) {
        throw new DomainException('Kho ngoài phân công.');
    }
}
function layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan, $khoaDong = false)
{
    $sql = "SELECT p.*,ct.maKHSX,ct.maMH,ct.maX,ct.slSX,k.maDH,k.trangThai AS trangThaiKHSX,
        m.tenMH,m.dvt,x.tenX,t.tenDN AS nguoiLap,q.tenDN AS nguoiQC
        FROM PhieuYCNhapKho p JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX
        JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX JOIN MatHang m ON m.maMH=ct.maMH
        JOIN Xuong x ON x.maX=ct.maX JOIN TaiKhoan t ON t.maTK=p.maTKLap
        LEFT JOIN TaiKhoan q ON q.maTK=p.maTKQC
        WHERE p.maPYCN=? AND p.loaiNhap='NHAP_THANH_PHAM'" . ($khoaDong ? ' FOR UPDATE' : '');
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $ma);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $dong = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $dong[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$dong) {
        throw new InvalidArgumentException('Phiếu không tồn tại hoặc thiếu nguồn truy vết.');
    }
    $phieu = $dong[0];
    if ($taiKhoan['maVT'] === 'QUAN_DOC') {
        kiemTraPhanCongXuong($conn, $taiKhoan, $phieu['maX']);
    }
    $sql = 'SELECT ct.*,l.maMH,l.maKHSX FROM ChiTietYCNhap ct JOIN LoHang l ON l.maLo=ct.maLo
        WHERE ct.maPYCN=? ORDER BY ct.maCTYN' . ($khoaDong ? ' FOR UPDATE' : '');
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $ma);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuTruyVan6 = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuTruyVan6[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    $phieu['chiTiet'] = $duLieuTruyVan6;
    if (!$phieu['chiTiet']) {
        throw new InvalidArgumentException('Phiếu chưa có chi tiết.');
    }
    foreach ($phieu['chiTiet'] as $chiTiet) {
        if ($chiTiet['maMH'] !== $phieu['maMH'] || $chiTiet['maKHSX'] !== $phieu['maKHSX']) {
            throw new InvalidArgumentException('Lô sai nội dung sản xuất.');
        }
    }
    return $phieu;
}
function tinhSucChuaKho($conn, $kho, $maMH)
{
    // Chuẩn sức chứa thành phẩm bút: chỉ vị trí được khai báo TP_BUT (đơn vị bút).
    // Đọc có khóa để thấy dữ liệu mới nhất sau khi chờ phiên nhập/điều phối khác.
    $sql = 'SELECT maKho,tenKho FROM Kho WHERE maKho=? FOR UPDATE';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $kho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuKho = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuKho[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    $tenKho = $duLieuKho[0]['tenKho'] ?? '';
    $sql = "SELECT k.maKho FROM Kho k JOIN KhoMatHang h ON h.maKho=k.maKho JOIN MatHang m ON m.maMH=h.maMH
        WHERE k.maKho=? AND h.maMH=? AND m.dvt='Bút'
        AND k.loaiKho='THANH_PHAM' AND k.trangThai='HOAT_DONG'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $kho, $maMH);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuTruyVan8 = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuTruyVan8[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$duLieuTruyVan8) {
        throw new InvalidArgumentException('Kho sai loại, ngừng hoạt động hoặc không được lưu mặt hàng.');
    }
    $sql = "SELECT p.maTK FROM PhanCongKho p JOIN TaiKhoan t ON t.maTK=p.maTK JOIN VaiTro v ON v.maVT=t.maVT
        WHERE p.maKho=? AND t.maVT='NVQLK' AND t.trangThai='HOAT_DONG' AND v.trangThai='HOAT_DONG'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $kho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $duLieuTruyVan9 = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $duLieuTruyVan9[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    if (!$duLieuTruyVan9) {
        throw new InvalidArgumentException('Kho chưa có NVQLK đang hoạt động.');
    }
    $sql = "SELECT v.* FROM ViTriKho v WHERE v.maKho=? AND v.trangThai='HOAT_DONG'
        AND v.khuVuc='TP_BUT' AND v.sucChua IS NOT NULL ORDER BY v.maVTK FOR UPDATE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $kho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $danhSachViTri = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $danhSachViTri[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    $sql = "SELECT t.*,m.dvt,k.loaiKho FROM TonKho t JOIN ViTriKho v ON v.maVTK=t.maVTK
        JOIN Kho k ON k.maKho=v.maKho JOIN LoHang l ON l.maLo=t.maLo JOIN MatHang m ON m.maMH=l.maMH
        WHERE v.maKho=? AND v.khuVuc='TP_BUT' FOR UPDATE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $kho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $ton = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $ton[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    $daDungTheoViTri = [];
    foreach ($ton as $tonKho) {
        if (bccomp($tonKho['slTon'], '0', 3) > 0 && $tonKho['dvt'] !== 'Bút') {
            throw new InvalidArgumentException('Vị trí chứa hàng khác đơn vị; chưa thể quy đổi sức chứa bút.');
        }
        $daDungTheoViTri[$tonKho['maVTK']] = bcadd($daDungTheoViTri[$tonKho['maVTK']] ?? '0', $tonKho['slTon'], 3);
    }
    $trong = '0';
    foreach ($danhSachViTri as & $viTri) {
        $viTri['tenKho'] = $tenKho;
        $viTri['daDung'] = $daDungTheoViTri[$viTri['maVTK']] ?? '0';
        $viTri['conLai'] = bcsub($viTri['sucChua'], $viTri['daDung'], 3);
        if (bccomp($viTri['conLai'], '0', 3) < 0) {
            throw new InvalidArgumentException('Vị trí đã vượt sức chứa.');
        }
        $trong = bcadd($trong, $viTri['conLai'], 3);
    }
    unset($viTri);
    $sql = "SELECT pb.slDieuPhoi,pb.slDaNhap,m.dvt FROM PhanBoNhapKho pb
        JOIN ChiTietYCNhap ct ON ct.maCTYN=pb.maCTYN AND ct.maPYCN=pb.maPYCN
        JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH
        WHERE pb.maKho=? AND pb.trangThai='DA_DIEU_PHOI' FOR UPDATE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $kho);
    mysqli_stmt_execute($stmt);
    $kq = mysqli_stmt_get_result($stmt);
    $phanChoNhap = [];
    while ($row = mysqli_fetch_assoc($kq)) {
        $phanChoNhap[] = $row;
    }
    mysqli_free_result($kq);
    mysqli_stmt_close($stmt);
    $giuCho = '0';
    foreach ($phanChoNhap as $dong) {
        if ($dong['dvt'] !== 'Bút') {
            throw new InvalidArgumentException('Phần chờ có đơn vị khác, không cộng chung sức chứa.');
        }
        $giuCho = bcadd($giuCho, bcsub($dong['slDieuPhoi'], $dong['slDaNhap'], 3), 3);
    }
    return [
        'viTri' => $danhSachViTri,
        'trong' => $trong,
        'giuCho' => $giuCho,
        'khaDung' => bcsub($trong, $giuCho, 3)
    ];
}
function kiemTraNguonKiemDinh($phieu)
{
    $ketQuaQC = json_decode($phieu['qcDuLieu'] ?? '', true);
    if ($phieu['trangThaiKHSX'] !== 'SAN_SANG_SX' || !$phieu['maTKQC'] || !$phieu['ngayKD'] || !is_array($ketQuaQC) || empty($ketQuaQC['hoanTat']) || empty($ketQuaQC['tieuChi']['approved'])) {
        throw new InvalidArgumentException('Thiếu kết quả QC hoàn tất/truy vết hoặc nguồn KHSX không còn hợp lệ.');
    }
    $tongTheoChiTiet = [];
    foreach ($ketQuaQC['nhom'] ?? [] as $nhom) {
        if (!in_array($nhom['loai'] ?? '', ['DAT', 'LOI'], true)) {
            throw new InvalidArgumentException('Nhóm QC sai phân loại.');
        }
        $tongTheoChiTiet[$nhom['ct']][$nhom['loai']] = ($tongTheoChiTiet[$nhom['ct']][$nhom['loai']] ?? 0) + kiemTraSoLuongBut($nhom['sl']);
        foreach ($ketQuaQC['tieuChi']['criteria'] as $tieuChi) {
            $danhGia = $nhom['checks'][$tieuChi['ma']] ?? '';
            if (!in_array($danhGia, ['DAT', 'LOI'], true) || ($nhom['loai'] === 'DAT' && $danhGia !== 'DAT')) {
                throw new InvalidArgumentException('Kết quả tiêu chí QC không hợp lệ.');
            }
        }
    }
    foreach ($phieu['chiTiet'] as $chiTiet) {
        if ($chiTiet['slDat'] === null || $chiTiet['slLoi'] === null || kiemTraSoLuongBut($chiTiet['slDat'], true) + kiemTraSoLuongBut($chiTiet['slLoi'],
        true) !== kiemTraSoLuongBut($chiTiet['slYC']) || !in_array($chiTiet['ketQuaKD'], [
            'DAT_TOAN_BO',
            'DAT_MOT_PHAN',
            'KHONG_DAT'
        ], true)) {
            throw new InvalidArgumentException('Số lượng/kết quả QC không hợp lệ.');
        }
        if (($tongTheoChiTiet[$chiTiet['maCTYN']]['DAT'] ?? 0) !== kiemTraSoLuongBut($chiTiet['slDat'], true) || ($tongTheoChiTiet[$chiTiet['maCTYN']]['LOI'] ?? 0) !== kiemTraSoLuongBut($chiTiet['slLoi'],
        true)) {
            throw new InvalidArgumentException('Nhóm QC không khớp lượng đã hoàn tất.');
        }
    }
    return $ketQuaQC;
}
function kiemTraLoaiKhoPhuTrach($taiKhoan, $loai)
{
    $ketNoi = new clsKetnoi();
    $conn = $ketNoi->moketnoi();
    try {
        kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVQLK']);
        if ($taiKhoan['maVT'] === 'ADMIN') {
            return;
        }
        $types = [
            'nguyen_lieu' => 'NGUYEN_LIEU',
            'thanh_pham' => 'THANH_PHAM',
            'hang_loi' => 'HANG_LOI'
        ];
        $duLieuTruyVan13 = [];
        if (isset($types[$loai])) {
            $sql = "SELECT k.maKho FROM PhanCongKho p JOIN Kho k ON k.maKho=p.maKho WHERE p.maTK=? AND k.loaiKho=? AND k.trangThai='HOAT_DONG'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $taiKhoan['maTK'], $types[$loai]);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan13 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan13[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        }
        if (!isset($types[$loai]) || !$duLieuTruyVan13) {
            throw new DomainException('Bạn không được phép truy cập chức năng này.');
        }
    } finally {
        $ketNoi->dongketnoi($conn);
    }
}
