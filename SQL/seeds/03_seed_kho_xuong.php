<?php
// M1.6: kiểm tra schema/backup rồi mới chạy seed kho, xưởng và hai phân công.
// Mặc định chỉ đọc. Không dùng file này qua HTTP, không UPDATE/DELETE/DDL.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
include_once __DIR__ . '/m15_cli.php';

function m16ThamSo($argv)
{
    $ds = [];
    foreach (array_slice($argv, 1) as $arg) {
        $tach = explode('=', $arg, 2);
        if (!in_array($tach[0], ['--help','--dry-run','--apply','--database','--backup'], true)
            || isset($ds[$tach[0]])) { throw new RuntimeException('Tham số không hợp lệ hoặc bị lặp.'); }
        $khongGiaTri = in_array($tach[0], ['--help','--dry-run','--apply'], true);
        if ($khongGiaTri !== (count($tach) === 1)) { throw new RuntimeException('Sai cú pháp tham số.'); }
        $ds[$tach[0]] = $tach[1] ?? true;
    }
    if (isset($ds['--apply'], $ds['--dry-run'])) { throw new RuntimeException('Không dùng --apply cùng --dry-run.'); }
    return $ds;
}

function m16DuLieuChinhThuc()
{
    $file = __DIR__ . '/data/03_m16_catalog.json';
    $data = json_decode(file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
    if (($data['format'] ?? '') !== 'alphaone-m16-catalog-v1'
        || count($data['warehouses'] ?? []) !== 11 || count($data['workshops'] ?? []) !== 5
        || count($data['products'] ?? []) !== 15) {
        throw new RuntimeException('Gói dữ liệu chính thức M1.6 không hợp lệ.');
    }
    $materials = [];
    foreach ($data['materialsByWarehouse'] ?? [] as $items) { $materials += $items; }
    if (count($materials) !== 32 || count(array_unique(array_column($data['warehouses'], 'maKho'))) !== 11
        || count(array_unique(array_column($data['workshops'], 'maX'))) !== 5) {
        throw new RuntimeException('Gói M1.6 không đủ 11 kho, 5 xưởng, 15 sản phẩm, 32 nguyên liệu.');
    }
    $files = glob(__DIR__ . '/../../docs/reference/Kho - *.docx');
    if (count($files) !== 1 || !hash_equals($data['source']['sha256'], hash_file('sha256', $files[0]))) {
        throw new RuntimeException('Tài liệu Kho - Xưởng đã khác bản được đối chiếu; dừng để đọc lại.');
    }
    return $data;
}

function m16KiemTraCot($conn, $table, $expected)
{
    $rows = m15Doc($conn, 'SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_KEY
        FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$table]);
    $actual = [];
    foreach ($rows as $row) {
        $actual[] = [$row['COLUMN_NAME'], strtolower($row['COLUMN_TYPE']), $row['IS_NULLABLE'], $row['COLUMN_KEY']];
    }
    if ($actual !== $expected) { throw new RuntimeException('Cấu trúc cột bảng ' . $table . ' khác thiết kế đã duyệt.'); }
}

function m16KiemTraSchema($conn)
{
    $tables = m15Doc($conn, "SELECT TABLE_NAME,ENGINE FROM information_schema.tables
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
    preg_match_all('/CREATE TABLE IF NOT EXISTS `([^`]+)`/', file_get_contents(__DIR__ . '/../alphaone.sql'), $match);
    $source = array_map('strtolower', $match[1]);
    $actual = array_map('strtolower', array_column($tables, 'TABLE_NAME'));
    sort($source); sort($actual);
    if (count($tables) !== 41 || $source !== $actual) { throw new RuntimeException('CSDL không đúng đủ 41 bảng nguồn.'); }
    foreach ($tables as $table) {
        if ($table['ENGINE'] !== 'InnoDB') { throw new RuntimeException('Bảng ' . $table['TABLE_NAME'] . ' không dùng InnoDB.'); }
    }
    $flags = m15Doc($conn, 'SELECT @@foreign_key_checks AS fk,@@check_constraint_checks AS ck')[0];
    if ((int) $flags['fk'] !== 1 || (int) $flags['ck'] !== 1) {
        throw new RuntimeException('FK/CHECK phải được bật trong phiên seed.');
    }
    m16KiemTraCot($conn, 'Kho', [
        ['maKho','varchar(20)','NO','PRI'],['tenKho','varchar(150)','NO',''],['loaiKho','varchar(30)','NO',''],
        ['diaChi','varchar(500)','YES',''],['dienTich','decimal(12,2)','YES',''],['trangThai','varchar(30)','NO','']]);
    m16KiemTraCot($conn, 'Xuong', [
        ['maX','varchar(20)','NO','PRI'],['tenX','varchar(150)','NO',''],['dienTich','decimal(12,2)','YES',''],
        ['congSuat','decimal(18,3)','YES',''],['trangThai','varchar(30)','NO',''],['ghiChu','varchar(500)','YES','']]);
    m16KiemTraCot($conn, 'PhanCongKho', [
        ['maTK','varchar(20)','NO','PRI'],['maKho','varchar(20)','NO','PRI']]);
    m16KiemTraCot($conn, 'PhanCongXuong', [
        ['maTK','varchar(20)','NO','PRI'],['maX','varchar(20)','NO','PRI']]);

    $fk = m15Doc($conn, "SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
        FROM information_schema.key_column_usage WHERE TABLE_SCHEMA=DATABASE()
          AND TABLE_NAME IN ('PhanCongKho','PhanCongXuong') AND REFERENCED_TABLE_NAME IS NOT NULL");
    $got = [];
    foreach ($fk as $row) {
        // MariaDB trên Windows trả tên bảng chữ thường khi lower_case_table_names=1.
        $got[] = strtolower(implode('.', [$row['TABLE_NAME'],$row['COLUMN_NAME'],$row['REFERENCED_TABLE_NAME'],$row['REFERENCED_COLUMN_NAME']]));
    }
    sort($got);
    $want = ['phancongkho.makho.kho.makho','phancongkho.matk.taikhoan.matk',
        'phancongxuong.matk.taikhoan.matk','phancongxuong.max.xuong.max'];
    sort($want);
    if ($got !== $want) { throw new RuntimeException('FK phân công kho/xưởng khác thiết kế nguồn.'); }

    foreach (['Kho'=>['NGUYEN_LIEU','THANH_PHAM','HANG_LOI','HOAT_DONG','NGUNG_SU_DUNG'],
        'Xuong'=>['HOAT_DONG','NGUNG_SU_DUNG']] as $table=>$values) {
        $create = m15Doc($conn, 'SHOW CREATE TABLE `' . $table . '`')[0]['Create Table'];
        foreach ($values as $value) {
            if (!str_contains($create, "'$value'")) { throw new RuntimeException('CHECK bảng ' . $table . ' thiếu ' . $value . '.'); }
        }
    }
}

function m16KiemTraBackup($path)
{
    $file = m15DuongDanRieng($path);
    if (filesize($file) < 1024) { throw new RuntimeException('Backup quá nhỏ hoặc trống.'); }
    if (filemtime($file) < time() - 7200) { throw new RuntimeException('Backup phải được tạo mới trong vòng 2 giờ trước seed.'); }
    $head = file_get_contents($file, false, null, 0, 65536);
    if (!preg_match('/(?:Database:\s*alphaone|Current Database:\s*`alphaone`)/i', $head)) {
        throw new RuntimeException('Không xác nhận được backup thuộc database alphaone.');
    }
    return $file;
}

function m16TaiKhoan($conn, $username, $role)
{
    $rows = m15Doc($conn, 'SELECT t.maTK,t.tenDN,t.maVT,t.trangThai,v.trangThai AS trangThaiVT
        FROM TaiKhoan t JOIN VaiTro v ON v.maVT=t.maVT WHERE t.tenDN=?', [$username]);
    if (count($rows) !== 1 || $rows[0]['maVT'] !== $role || $rows[0]['trangThai'] !== 'HOAT_DONG'
        || $rows[0]['trangThaiVT'] !== 'HOAT_DONG') {
        throw new RuntimeException('Tài khoản ' . $username . ' / ' . $role . ' chưa hợp lệ hoặc chưa hoạt động.');
    }
    return $rows[0]['maTK'];
}

function m16GhiChuXuong()
{
    return [
        'XG01'=>'DEV chọn trong khoảng tài liệu; sản xuất bút nhựa dùng cơ chế bấm lò xo, sản lượng lớn.',
        'XG02'=>'DEV chọn trong khoảng tài liệu; sản xuất bút nhựa có kiểu dáng, loại mực và cơ chế đặc biệt.',
        'XG03'=>'DEV chọn trong khoảng tài liệu; cần khu vực và dụng cụ phù hợp với linh kiện kim loại.',
        'XG04'=>'DEV chọn trong khoảng tài liệu; kiểm soát ngoại quan và tránh trầy xước.',
        'XG05'=>'DEV chọn trong khoảng tài liệu; kiểm tra chuyển động và độ hoàn thiện cơ chế Bolt Action.',
    ];
}

function m16KiemTraXungDot($conn, $data, $maNVQLK, $maQuanDoc)
{
    foreach ($data['warehouses'] as $item) {
        $rows = m15Doc($conn, 'SELECT maKho,tenKho,loaiKho,diaChi,dienTich,trangThai FROM Kho WHERE maKho=?', [$item['maKho']]);
        if ($rows) {
            $row = $rows[0];
            if ($row['tenKho'] !== $item['tenKho'] || $row['loaiKho'] !== $item['loaiKho'] || $row['diaChi'] !== null
                || (float)$row['dienTich'] !== (float)$item['dienTichDev'] || $row['trangThai'] !== 'HOAT_DONG') {
                throw new RuntimeException('Kho ' . $item['maKho'] . ' đã tồn tại nhưng khác dữ liệu M1.6; không ghi đè.');
            }
        }
    }
    $notes = m16GhiChuXuong();
    foreach ($data['workshops'] as $item) {
        $rows = m15Doc($conn, 'SELECT maX,tenX,dienTich,congSuat,trangThai,ghiChu FROM Xuong WHERE maX=?', [$item['maX']]);
        if ($rows) {
            $row = $rows[0];
            if ($row['tenX'] !== $item['tenX'] || (float)$row['dienTich'] !== (float)$item['dienTichDev']
                || (float)$row['congSuat'] !== (float)$item['congSuatDev'] || $row['trangThai'] !== 'HOAT_DONG'
                || $row['ghiChu'] !== $notes[$item['maX']]) {
                throw new RuntimeException('Xưởng ' . $item['maX'] . ' đã tồn tại nhưng khác dữ liệu M1.6; không ghi đè.');
            }
        }
    }
    foreach (m15Doc($conn, 'SELECT maKho FROM PhanCongKho WHERE maTK=?', [$maNVQLK]) as $row) {
        if ($row['maKho'] !== 'TP01') { throw new RuntimeException('quanlykho đã được phân công kho khác; không tự mở rộng phạm vi.'); }
    }
    foreach (m15Doc($conn, 'SELECT maX FROM PhanCongXuong WHERE maTK=?', [$maQuanDoc]) as $row) {
        if ($row['maX'] !== 'XG01') { throw new RuntimeException('quandoc đã được phân công xưởng khác; không tự mở rộng phạm vi.'); }
    }
}

function m16ChaySql($conn)
{
    $file = __DIR__ . '/03_m16_kho_xuong.sql';
    $sql = file_get_contents($file);
    if (preg_match('/\b(?:UPDATE|DELETE|ALTER|CREATE|DROP|TRUNCATE|REPLACE)\b/i', preg_replace('/--.*$/m', '', $sql))) {
        throw new RuntimeException('SQL M1.6 chứa thao tác ngoài INSERT được phép.');
    }
    preg_match_all('/INSERT\s+INTO\s+`?([A-Za-z0-9_]+)`?/i', $sql, $tables);
    $allowed = ['Kho','Xuong','PhanCongKho','PhanCongXuong'];
    foreach ($tables[1] as $table) {
        if (!in_array($table, $allowed, true)) { throw new RuntimeException('SQL M1.6 chạm bảng ngoài phạm vi: ' . $table); }
    }
    mysqli_query($conn, 'SET @ALPHAONE_M16_APPLY = 1');
    mysqli_multi_query($conn, $sql);
    $affected = 0;
    do {
        $affected += max(0, mysqli_affected_rows($conn));
        if ($result = mysqli_store_result($conn)) { mysqli_free_result($result); }
    } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    if (mysqli_errno($conn)) { throw new mysqli_sql_exception('Seed M1.6 thất bại.'); }
    mysqli_query($conn, 'SET @ALPHAONE_M16_APPLY = 0');
    return $affected;
}

function m16KiemTraKetQua($conn, $data, $maNVQLK, $maQuanDoc)
{
    m16KiemTraXungDot($conn, $data, $maNVQLK, $maQuanDoc);
    $warehouseCodes = array_column($data['warehouses'], 'maKho');
    $workshopCodes = array_column($data['workshops'], 'maX');
    $marksKho = implode(',', array_fill(0, count($warehouseCodes), '?'));
    $marksXuong = implode(',', array_fill(0, count($workshopCodes), '?'));
    $nKho = (int)m15Doc($conn, "SELECT COUNT(*) n FROM Kho WHERE maKho IN ($marksKho)", $warehouseCodes)[0]['n'];
    $nXuong = (int)m15Doc($conn, "SELECT COUNT(*) n FROM Xuong WHERE maX IN ($marksXuong)", $workshopCodes)[0]['n'];
    $pcKho = (int)m15Doc($conn, 'SELECT COUNT(*) n FROM PhanCongKho WHERE maTK=? AND maKho=?', [$maNVQLK,'TP01'])[0]['n'];
    $pcXuong = (int)m15Doc($conn, 'SELECT COUNT(*) n FROM PhanCongXuong WHERE maTK=? AND maX=?', [$maQuanDoc,'XG01'])[0]['n'];
    if ($nKho !== 11 || $nXuong !== 5 || $pcKho !== 1 || $pcXuong !== 1) {
        throw new RuntimeException('Hậu kiểm chưa đủ 11 kho, 5 xưởng và hai phân công.');
    }
    return [$nKho,$nXuong];
}

$conn = null; $locked = false; $transaction = false;
try {
    $args = m16ThamSo($argv);
    if (isset($args['--help'])) {
        echo "Mặc định --dry-run: chỉ kiểm tra schema, tài liệu, tài khoản và xung đột.\n";
        echo "Ghi thật: php SQL/seeds/03_seed_kho_xuong.php --apply --database=alphaone --backup=FILE_SQL_MOI_NGOAI_HTDOCS\n";
        exit(0);
    }
    $apply = isset($args['--apply']);
    $database = $args['--database'] ?? 'alphaone';
    if ($database !== 'alphaone') { throw new RuntimeException('M1.6 chỉ cho phép database alphaone đã được yêu cầu.'); }
    if ($apply) { m16KiemTraBackup($args['--backup'] ?? ''); }
    $data = m16DuLieuChinhThuc();
    $conn = (new clsKetnoi())->moketnoi();
    mysqli_select_db($conn, $database);
    if (m15Doc($conn, 'SELECT DATABASE() AS db')[0]['db'] !== 'alphaone') { throw new RuntimeException('Sai database đích.'); }
    m16KiemTraSchema($conn);
    foreach (m15TaiKhoan() as $role=>$account) { m16TaiKhoan($conn, $account['tenDN'], $role); }
    $maNVQLK = m16TaiKhoan($conn, 'quanlykho', 'NVQLK');
    $maQuanDoc = m16TaiKhoan($conn, 'quandoc', 'QUAN_DOC');
    m16KiemTraXungDot($conn, $data, $maNVQLK, $maQuanDoc);
    if (!$apply) {
        echo "DRY-RUN PASS: schema 41 bảng, tài liệu chính thức, 6 tài khoản và xung đột danh mục.\n";
        echo "Kế hoạch: 11 kho + 5 xưởng; quanlykho -> TP01; quandoc -> XG01; dieuphoi không được gán kho.\n";
        echo "Chưa ghi DB; chưa tạo sản phẩm, nguyên liệu, vị trí, liên kết, chứng từ hoặc tồn kho.\n";
        exit(0);
    }
    $locked = (int)m15Doc($conn, "SELECT GET_LOCK('alphaone_m16_catalog',5) AS ok")[0]['ok'] === 1;
    if (!$locked) { throw new RuntimeException('Một seed M1.6 khác đang chạy.'); }
    mysqli_begin_transaction($conn); $transaction = true;
    // Kiểm tra lại sau khi có advisory lock để tránh thay đổi giữa preflight và INSERT.
    m16KiemTraXungDot($conn, $data, $maNVQLK, $maQuanDoc);
    $affected = m16ChaySql($conn);
    [$nKho,$nXuong] = m16KiemTraKetQua($conn, $data, $maNVQLK, $maQuanDoc);
    mysqli_commit($conn); $transaction = false;
    echo "COMMIT M1.6: thêm $affected dòng; hậu kiểm $nKho/11 kho, $nXuong/5 xưởng.\n";
    echo "Phân công: quanlykho -> TP01; quandoc -> XG01; dieuphoi không phân công kho.\n";
    echo "Không tạo sản phẩm, nguyên liệu, vị trí, KhoMatHang, XuongSanPham, chứng từ hoặc tồn kho.\n";
} catch (Throwable $e) {
    if ($transaction && $conn) { mysqli_rollback($conn); }
    $message = $e instanceof mysqli_sql_exception
        ? 'Truy vấn DB thất bại; đã rollback nếu transaction đã mở.' : $e->getMessage();
    fwrite(STDERR, 'DỪNG: ' . $message . "\n"); exit(1);
} finally {
    if ($conn) {
        @mysqli_query($conn, 'SET @ALPHAONE_M16_APPLY = 0');
        if ($locked) { m15Doc($conn, "SELECT RELEASE_LOCK('alphaone_m16_catalog')"); }
        mysqli_close($conn);
    }
}

