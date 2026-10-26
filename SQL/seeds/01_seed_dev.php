<?php
// Seed DEV có kiểm tra trước, mặc định chỉ xem kế hoạch; không UPDATE/DELETE/DDL.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
include_once __DIR__ . '/m15_cli.php';

function m15ThamSo($argv)
{
    $ds = [];
    foreach (array_slice($argv, 1) as $arg) {
        $tach = explode('=', $arg, 2);
        $ten = $tach[0];
        if (!in_array($ten, ['--help','--dry-run','--apply','--env','--database','--backup','--credentials','--generate-credentials',
            '--accounts-only','--create-dev-resources','--kho','--xuong'], true)
            || isset($ds[$ten])) { throw new RuntimeException('Tham số không hợp lệ hoặc bị lặp.'); }
        if (in_array($ten, ['--help','--dry-run','--apply','--accounts-only','--create-dev-resources'], true) !== (count($tach) === 1)) {
            throw new RuntimeException('Sai cú pháp tham số.');
        }
        $ds[$ten] = $tach[1] ?? true;
    }
    if (isset($ds['--apply'], $ds['--dry-run'])) { throw new RuntimeException('Không dùng --apply cùng --dry-run.'); }
    if (isset($ds['--accounts-only']) && (isset($ds['--create-dev-resources']) || isset($ds['--kho']) || isset($ds['--xuong']))) {
        throw new RuntimeException('Chỉ tạo tài khoản không kết hợp tham số phân công.');
    }
    return $ds;
}

function m15ChanDuLieuThat($conn)
{
    $choPhep = ['vaitro','taikhoan','kho','xuong','phancongkho','phancongxuong'];
    $tables = m15Doc($conn, "SELECT TABLE_NAME,ENGINE FROM information_schema.tables
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'");
    if (count($tables) !== 41) { throw new RuntimeException('CSDL phải có đủ 41 bảng.'); }
    preg_match_all('/CREATE TABLE IF NOT EXISTS `([^`]+)`/', file_get_contents(__DIR__ . '/../alphaone.sql'), $nguon);
    $duKien = array_map('strtolower', $nguon[1]);
    $thucTe = array_map('strtolower', array_column($tables, 'TABLE_NAME'));
    sort($duKien); sort($thucTe);
    if ($duKien !== $thucTe) { throw new RuntimeException('Tên 41 bảng khác SQL nguồn; dừng.'); }
    $flags = m15Doc($conn, 'SELECT @@foreign_key_checks AS fk,@@check_constraint_checks AS ck')[0];
    if ((int) $flags['fk'] !== 1 || (int) $flags['ck'] !== 1) {
        throw new RuntimeException('FK/CHECK phải đang bật; không seed khi tắt ràng buộc.');
    }
    foreach ($tables as $table) {
        $ten = $table['TABLE_NAME'];
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $ten) || $table['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('Cấu trúc bảng/engine khác dự kiến.');
        }
        if (!in_array(strtolower($ten), $choPhep, true)
            && (int) m15Doc($conn, "SELECT COUNT(*) AS n FROM `$ten`")[0]['n'] > 0) {
            throw new RuntimeException('Có dữ liệu nghiệp vụ; không seed trên DB này. Hãy dùng bản DEV riêng.');
        }
    }
    $taiKhoan = m15TaiKhoan();
    foreach (m15Doc($conn, 'SELECT maTK,tenDN,maVT FROM TaiKhoan') as $tk) {
        if (!isset($taiKhoan[$tk['maVT']]) || $taiKhoan[$tk['maVT']]['maTK'] !== $tk['maTK']
            || $taiKhoan[$tk['maVT']]['tenDN'] !== $tk['tenDN']) {
            throw new RuntimeException('Có tài khoản ngoài seed DEV; không chạm dữ liệu đang có.');
        }
    }
}

function m15ChonPhanCong($conn, $args)
{
    if (isset($args['--accounts-only'])) { return null; }
    $kho = m15Doc($conn, "SELECT maKho FROM Kho WHERE trangThai='HOAT_DONG' AND loaiKho='THANH_PHAM' ORDER BY maKho");
    $xuong = m15Doc($conn, "SELECT maX FROM Xuong WHERE trangThai='HOAT_DONG' ORDER BY maX");
    $maKho = $args['--kho'] ?? (count($kho) === 1 ? $kho[0]['maKho'] : '');
    $maX = $args['--xuong'] ?? (count($xuong) === 1 ? $xuong[0]['maX'] : '');
    $themKho = false; $themXuong = false;
    // Ưu tiên danh mục có sẵn. Chỉ tạo danh mục tối thiểu khi có cờ riêng đã được duyệt.
    if (!$kho && $maKho === '' && isset($args['--create-dev-resources'])) { $maKho = 'DEV_KHO_TP01'; $themKho = true; }
    if (!$xuong && $maX === '' && isset($args['--create-dev-resources'])) { $maX = 'DEV_XUONG01'; $themXuong = true; }
    if ($maKho === '' || $maX === '') {
        throw new RuntimeException('Cần chọn kho thành phẩm/xưởng có sẵn bằng --kho/--xuong, hoặc dùng --accounts-only.');
    }
    if ((!$themKho && !in_array($maKho, array_column($kho, 'maKho'), true))
        || (!$themXuong && !in_array($maX, array_column($xuong, 'maX'), true))) {
        throw new RuntimeException('Kho/xưởng được chọn không hoạt động hoặc kho không đúng loại thành phẩm.');
    }
    if ($themKho && m15Doc($conn, 'SELECT maKho FROM Kho WHERE maKho=?', [$maKho])) {
        throw new RuntimeException('Mã kho DEV đã tồn tại nhưng không hợp lệ; không ghi đè.');
    }
    if ($themXuong && m15Doc($conn, 'SELECT maX FROM Xuong WHERE maX=?', [$maX])) {
        throw new RuntimeException('Mã xưởng DEV đã tồn tại nhưng không hoạt động; không ghi đè.');
    }
    foreach (m15Doc($conn, "SELECT maKho FROM PhanCongKho WHERE maTK IN ('DEV_TK_NVDPK','DEV_TK_NVQLK')") as $dong) {
        if ($dong['maKho'] !== $maKho) { throw new RuntimeException('Tài khoản DEV đã phụ trách kho khác; không tự mở rộng phân công.'); }
    }
    foreach (m15Doc($conn, 'SELECT maX FROM PhanCongXuong WHERE maTK=?', ['DEV_TK_QUAN_DOC']) as $dong) {
        if ($dong['maX'] !== $maX) { throw new RuntimeException('Quản đốc DEV đã phụ trách xưởng khác; không tự mở rộng phân công.'); }
    }
    return ['maKho'=>$maKho, 'maX'=>$maX, 'themKho'=>$themKho, 'themXuong'=>$themXuong];
}

$conn = null;
$daKhoa = false;
$transaction = false;
try {
    $args = m15ThamSo($argv);
    if (isset($args['--help'])) {
        echo "Mặc định: --dry-run (chỉ SELECT, không cần mật khẩu).\n";
        echo "Sinh bí mật riêng: --generate-credentials=DUONG_DAN_NGOAI_HTDOCS\n";
        echo "DB mặc định alphaone; có thể chọn bản copy đã tồn tại bằng --database=alphaone_dev_m15.\n";
        echo "Sau khi được duyệt: --apply --env=DEV --backup=FILE_SQL --credentials=FILE_JSON\n";
        echo "Chỉ tạo tài khoản: --accounts-only. Phân công có sẵn: --kho=MA_KHO --xuong=MA_XUONG.\n";
        echo "Chỉ sau khi được duyệt tạo danh mục DEV tối thiểu: --create-dev-resources.\n";
        exit(0);
    }
    if (isset($args['--generate-credentials'])) {
        if (count($args) !== 1) { throw new RuntimeException('Sinh bí mật là lệnh riêng, không kết hợp seed.'); }
        $file = m15DuongDanRieng($args['--generate-credentials'], false);
        $accounts = [];
        foreach (m15TaiKhoan() as $role => $tk) { $accounts[$role] = $tk + ['matKhau' => bin2hex(random_bytes(16))]; }
        $json = json_encode(['format'=>'alphaone-dev-v1','accounts'=>$accounts], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $handle = @fopen($file, 'x');
        if (!$handle) { throw new RuntimeException('Không tạo được file riêng hoặc file đã tồn tại; không ghi đè.'); }
        try {
            if (PHP_OS_FAMILY !== 'Windows' && !chmod($file, 0600)) { throw new RuntimeException('Không đặt được quyền 0600.'); }
            if (fwrite($handle, $json) !== strlen($json) || !fflush($handle)) { throw new RuntimeException('Không ghi đủ file bí mật.'); }
        } finally { fclose($handle); }
        echo "Đã sinh sáu mật khẩu ngẫu nhiên trong file riêng, không in mật khẩu/hash ra terminal. Chưa kết nối DB.\n";
        exit(0);
    }
    $apply = isset($args['--apply']);
    if ($apply) {
        if (($args['--env'] ?? '') !== 'DEV') { throw new RuntimeException('Chỉ cho phép --env=DEV.'); }
        $backup = m15DuongDanRieng($args['--backup'] ?? '');
        if (filesize($backup) === 0) { throw new RuntimeException('Backup trống.'); }
        $matKhau = m15DocMatKhau($args['--credentials'] ?? '');
    }
    $conn = (new clsKetnoi())->moketnoi();
    $database = $args['--database'] ?? 'alphaone';
    if (!is_string($database) || !preg_match('/^alphaone(?:_dev(?:_[a-z0-9]+)?)?$/D', $database)) {
        throw new RuntimeException('Chỉ nhận alphaone hoặc bản copy alphaone_dev[_nhan].');
    }
    // Chỉ chọn DB đã có; công cụ không CREATE DATABASE hay tự import schema.
    mysqli_select_db($conn, $database);
    echo 'Database đích: ' . $database . "\n";
    if ($apply) {
        $daKhoa = (int) m15Doc($conn, "SELECT GET_LOCK('alphaone_m15_seed_dev',5) AS ok")[0]['ok'] === 1;
        if (!$daKhoa) { throw new RuntimeException('Một seed khác đang chạy.'); }
        mysqli_begin_transaction($conn);
        $transaction = true;
    }
    m15ChanDuLieuThat($conn);
    $phanCong = m15ChonPhanCong($conn, $args);
    $roles = ['GD'=>'Giám đốc','NVDPK'=>'Nhân viên điều phối kho','NVQLK'=>'Nhân viên quản lý kho',
        'QC'=>'Nhân viên kiểm định chất lượng','QUAN_DOC'=>'Quản đốc xưởng sản xuất','ADMIN'=>'Quản trị hệ thống'];
    $them = 0;
    $giu = 0;
    foreach ($roles as $role => $ten) {
        $ds = m15Doc($conn, 'SELECT maVT,tenVT,trangThai FROM VaiTro WHERE maVT=? OR tenVT=?', [$role,$ten]);
        if ($ds) {
            if (count($ds)!==1 || $ds[0]['maVT']!==$role || $ds[0]['trangThai']!=='HOAT_DONG') {
                throw new RuntimeException('Vai trò trùng mã/tên hoặc ngừng hoạt động; không ghi đè.');
            }
        } elseif ($apply) {
            m15Doc($conn, "INSERT INTO VaiTro(maVT,tenVT,moTa,trangThai) VALUES(?,?,?,'HOAT_DONG')", [$role,$ten,'Vai trò dùng cho kiểm thử DEV M1.5']);
            $them++;
        }
        $tk = m15TaiKhoan()[$role];
        $ds = m15Doc($conn, 'SELECT maTK,tenDN,maVT,trangThai,matKhau FROM TaiKhoan WHERE maTK=? OR tenDN=?', [$tk['maTK'],$tk['tenDN']]);
        if ($ds) {
            if (count($ds)!==1 || $ds[0]['maTK']!==$tk['maTK'] || $ds[0]['tenDN']!==$tk['tenDN'] || $ds[0]['maVT']!==$role) {
                throw new RuntimeException('Mã/tên tài khoản đã được dùng; không ghi đè.');
            }
            if ($ds[0]['trangThai']!=='HOAT_DONG' || ($apply && !password_verify($matKhau[$role],$ds[0]['matKhau']))) {
                throw new RuntimeException('Tài khoản DEV đã khóa/đổi mật khẩu; không tự mở khóa hoặc đặt lại.');
            }
            $giu++;
        } elseif ($apply) {
            $hash = password_hash($matKhau[$role], PASSWORD_DEFAULT);
            m15Doc($conn, "INSERT INTO TaiKhoan(maTK,tenDN,matKhau,email,sdt,trangThai,maVT)
                VALUES(?,?,?,NULL,NULL,'HOAT_DONG',?)", [$tk['maTK'],$tk['tenDN'],$hash,$role]);
            $them++;
        }
        echo ($apply ? 'Kiểm tra/seed ' : 'Kế hoạch ') . $tk['maTK'] . ' / ' . $tk['tenDN'] . ' / ' . $role . "\n";
    }
    if ($phanCong && $phanCong['themKho'] && $apply) {
        m15Doc($conn, "INSERT INTO Kho(maKho,tenKho,loaiKho,trangThai) VALUES(?,?,'THANH_PHAM','HOAT_DONG')",
            [$phanCong['maKho'],'Kho thành phẩm DEV M1.5']); $them++;
    }
    if ($phanCong && $phanCong['themXuong'] && $apply) {
        m15Doc($conn, "INSERT INTO Xuong(maX,tenX,trangThai,ghiChu) VALUES(?,?,'HOAT_DONG',?)",
            [$phanCong['maX'],'Xưởng DEV M1.5','Dữ liệu DEV M1.5; không dùng cho sản xuất thật.']); $them++;
    }
    if ($phanCong) {
    foreach (['DEV_TK_NVDPK','DEV_TK_NVQLK'] as $maTK) {
        $ds = m15Doc($conn, 'SELECT maTK FROM PhanCongKho WHERE maTK=? AND maKho=?', [$maTK,$phanCong['maKho']]);
        if (!$ds && $apply) { m15Doc($conn, 'INSERT INTO PhanCongKho(maTK,maKho) VALUES(?,?)', [$maTK,$phanCong['maKho']]); $them++; }
    }
    $ds = m15Doc($conn, 'SELECT maTK FROM PhanCongXuong WHERE maTK=? AND maX=?', ['DEV_TK_QUAN_DOC',$phanCong['maX']]);
    if (!$ds && $apply) { m15Doc($conn, 'INSERT INTO PhanCongXuong(maTK,maX) VALUES(?,?)', ['DEV_TK_QUAN_DOC',$phanCong['maX']]); $them++; }
    echo 'Phân công: NVDPK + NVQLK -> ' . $phanCong['maKho'] . '; QUAN_DOC -> ' . $phanCong['maX'] . ". Không tạo tồn kho.\n";
    } else { echo "Chỉ tài khoản: không tạo hoặc ghi phân công kho/xưởng.\n"; }
    if ($apply) {
        mysqli_commit($conn); $transaction = false;
        echo "COMMIT: thêm $them dòng; giữ nguyên $giu tài khoản đã khớp. Không UPDATE/DELETE.\n";
    } else { echo "DRY-RUN: chỉ SELECT; chưa tạo vai trò/tài khoản/kho/xưởng/phân công.\n"; }
} catch (Throwable $e) {
    if ($transaction && $conn) { mysqli_rollback($conn); }
    // Không in lỗi SQL có khả năng chứa giá trị tham số mật khẩu/hash.
    $msg = $e instanceof mysqli_sql_exception ? 'Truy vấn thất bại; không công bố SQL/tham số, đã rollback nếu đang seed.' : $e->getMessage();
    fwrite(STDERR, 'DỪNG: ' . $msg . "\n");
    exit(1);
} finally {
    if ($conn) {
        if ($daKhoa) { m15Doc($conn, "SELECT RELEASE_LOCK('alphaone_m15_seed_dev')"); }
        mysqli_close($conn);
    }
}
