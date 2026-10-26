<?php
// Kiểm chứng sau khi seed đã được duyệt/chạy; chỉ SELECT và login/logout HTTP localhost.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
include_once __DIR__ . '/m15_cli.php';
include_once __DIR__ . '/../../Controller/cPhanQuyen.php';

function m15Http($curl, $url, $post = null)
{
    curl_setopt_array($curl, [CURLOPT_URL=>$url,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>10]);
    if ($post === null) { curl_setopt($curl, CURLOPT_HTTPGET, true); }
    else { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = curl_exec($curl);
    if ($raw === false) { throw new RuntimeException('Không truy cập được HTTP XAMPP localhost.'); }
    $n = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $n);
    preg_match('/^Location:\s*(.+)$/mi', $headers, $match);
    return ['status'=>curl_getinfo($curl,CURLINFO_RESPONSE_CODE),'body'=>substr($raw,$n),
        'location'=>trim($match[1]??'')];
}

function m15Check($ok, $ten)
{
    if (!$ok) { throw new RuntimeException('Không đạt: ' . $ten); }
}

function m15Token($html)
{
    if (!preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html, $match)) {
        throw new RuntimeException('Không tìm thấy CSRF token hợp lệ.');
    }
    return $match[1];
}

$conn = null;
try {
    $args = getopt('', ['credentials:']);
    if (count($argv)!==2 || !isset($args['credentials'])) {
        echo "Sau khi seed được duyệt/chạy: php SQL/seeds/02_kiem_tra_tai_khoan.php --credentials=FILE_RIENG_NGOAI_HTDOCS\n";
        exit(2);
    }
    $passwords = m15DocMatKhau($args['credentials']);
    $conn = (new clsKetnoi())->moketnoi();
    $phanQuyen = new clsCPhanQuyen();
    $nav = $phanQuyen->layNavigation();
    $url = 'http://localhost/AlphaOneWMS/index.php';
    $checks = 0;
    foreach (m15TaiKhoan() as $role=>$account) {
        $ds = m15Doc($conn, 'SELECT t.maTK,t.tenDN,t.maVT,t.matKhau,t.trangThai,
            v.trangThai AS trangThaiVT FROM TaiKhoan t JOIN VaiTro v ON t.maVT=v.maVT WHERE t.maTK=?', [$account['maTK']]);
        m15Check(count($ds)===1, 'chưa có tài khoản ' . $role . '; chưa thể PASS login');
        $tk = $ds[0];
        m15Check($tk['tenDN']===$account['tenDN'] && $tk['maVT']===$role && $tk['trangThai']==='HOAT_DONG'
            && $tk['trangThaiVT']==='HOAT_DONG' && password_verify($passwords[$role],$tk['matKhau']), 'hash/trạng thái ' . $role);
        // Tài khoản được phép đăng nhập khi chưa phân công; trang nghiệp vụ vẫn phải bị chặn.
        $coPhanCong = true;
        if ($role === 'NVQLK') {
            $coPhanCong = (bool) m15Doc($conn, "SELECT p.maKho FROM PhanCongKho p JOIN Kho k ON p.maKho=k.maKho
                WHERE p.maTK=? AND k.trangThai='HOAT_DONG'", [$account['maTK']]);
        } elseif ($role === 'QUAN_DOC') {
            $coPhanCong = (bool) m15Doc($conn, "SELECT p.maX FROM PhanCongXuong p JOIN Xuong x ON p.maX=x.maX
                WHERE p.maTK=? AND x.trangThai='HOAT_DONG'", [$account['maTK']]);
        }
        $curl = curl_init();
        try {
            $login = m15Http($curl,$url.'?page=login');
            m15Check($login['status']===200,'form login ' . $role);
            $cookiesBefore = curl_getinfo($curl,CURLINFO_COOKIELIST);
            $login = m15Http($curl,$url.'?page=login',['csrf'=>m15Token($login['body']),
                'tenDN'=>$account['tenDN'],'matKhau'=>$passwords[$role]]);
            $macDinh = $phanQuyen->trangMacDinh($role);
            m15Check($login['status']===303 && $login['location']==='index.php?page='.$macDinh,'điều hướng ' . $role);
            m15Check(curl_getinfo($curl,CURLINFO_COOKIELIST)!==$cookiesBefore,'session ID sau login ' . $role);
            $home = m15Http($curl,$url.'?page='.$macDinh);
            m15Check($home['status']===200,'trang mặc định ' . $role);
            m15Check(substr_count($home['body'],'class="menu-link ')===count(array_filter($nav,function($item)use($role){
                return in_array($role,$item['quyen'],true);
            })),'menu ' . $role);
            foreach ($nav as $page=>$item) {
                $res = m15Http($curl,$url.'?page='.$page.'&action=view');
                $expected = in_array($role,$item['quyen'],true) && $coPhanCong ? 200 : 403;
                m15Check($res['status']===$expected, 'URL '.$role.'/'.$page); $checks++;
            }
            if ($role==='NVQLK' || $role==='QUAN_DOC') {
                $query = $role==='NVQLK' ? 'lap_phieu_nhap&maKho=NGOAI_PHAN_CONG' : 'xem_ke_hoach&maX=NGOAI_PHAN_CONG';
                m15Check(m15Http($curl,$url.'?page='.$query)['status']===403,'sửa mã kho/xưởng ' . $role);
            }
            $res = m15Http($curl,$url.'?page=logout',['csrf'=>m15Token($home['body'])]);
            m15Check($res['status']===303,'logout ' . $role);
            $res = m15Http($curl,$url.'?page='.$macDinh);
            m15Check($res['status']===302 && $res['location']==='index.php?page=login','phiên đã hủy ' . $role);
        } finally { curl_close($curl); }
        echo 'PASS: ' . $account['tenDN'] . ' / ' . $role . ' — hash, login/logout, menu và quyền URL.'
            . (!$coPhanCong ? ' Chưa phân công: trang nghiệp vụ trả 403 đúng ràng buộc.' : '') . "\n";
    }
    echo "PASS sáu vai trò; $checks cặp URL được kiểm. Không ghi tài khoản/nghiệp vụ.\n";
} catch (Throwable $e) {
    $msg = $e instanceof mysqli_sql_exception ? 'Không truy vấn được DB; không in SQL/hash.' : $e->getMessage();
    fwrite(STDERR, 'CHƯA PASS: ' . $msg . "\n"); exit(1);
} finally { if ($conn) { mysqli_close($conn); } }
