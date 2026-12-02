<?php
defined('ALPHAONE') || exit;
include_once __DIR__ . '/mDungChungKho.php';
class clsMKiemKe
{
    private function layTon($conn, $kho)
    {
        $sql = 'SELECT t.maTon,t.maLo,t.maVTK,t.slTon,t.ngayCN,l.maMH,m.tenMH,m.dvt,v.khuVuc,v.sucChua FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo JOIN MatHang m ON m.maMH=l.maMH JOIN ViTriKho v ON v.maVTK=t.maVTK WHERE v.maKho=? ORDER BY t.maTon FOR UPDATE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $kho);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan1 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan1[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        return $duLieuTruyVan1;
    }

    private function dauVanTay($rows)
    {
        $ds = [];
        foreach ($rows as $r) {
            $ds[] = [
                $r['maTon'],
                $r['maLo'],
                $r['maVTK'],
                $r['slTon'],
                $r['ngayCN']
            ];
        }
        return hash('sha256', json_encode($ds));
    }

    private function kiemTraDot($conn, $taiKhoan, $maDot)
    {
        $sql = "SELECT * FROM DotKiemKe WHERE maDot=? AND trangThai='DANG_THUC_HIEN' AND ngayBD<=CURRENT_DATE AND (ngayKT IS NULL OR ngayKT>=CURRENT_DATE) FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $maDot);
        mysqli_stmt_execute($stmt);
        $kq = mysqli_stmt_get_result($stmt);
        $duLieuTruyVan2 = [];
        while ($row = mysqli_fetch_assoc($kq)) {
            $duLieuTruyVan2[] = $row;
        }
        mysqli_free_result($kq);
        mysqli_stmt_close($stmt);
        $ds = $duLieuTruyVan2;
        if (!$ds) {
            throw new InvalidArgumentException('Đợt kiểm kê không còn hiệu lực.');
        }
        $duLieuTruyVan3 = [];
        if ($taiKhoan['maVT'] !== 'ADMIN') {
            $sql = 'SELECT maDot FROM PhanCongKiemKe WHERE maDot=? AND maTK=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $maDot, $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan3 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan3[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
        }
        if ($taiKhoan['maVT'] !== 'ADMIN' && !$duLieuTruyVan3) {
            throw new DomainException('Bạn chưa được phân công đợt kiểm kê này.');
        }
    }

    public function layDuLieu($taiKhoan, $page, $id = '')
    {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            if ($page === 'lap_phieu_kiem_ke') {
                $roles = ['QC'];
            } else {
                if ($page === 'giai_trinh_kiem_ke') {
                    $roles = ['NVDPK'];
                } else {
                    $roles = ['GD'];
                }
            }
            kiemTraQuyenThanhPham($conn, $taiKhoan, $roles);
            $sql = "SELECT d.* FROM DotKiemKe d WHERE d.trangThai='DANG_THUC_HIEN' AND d.ngayBD<=CURRENT_DATE AND (d.ngayKT IS NULL OR d.ngayKT>=CURRENT_DATE) AND (?='ADMIN' OR EXISTS(SELECT 1 FROM PhanCongKiemKe pc WHERE pc.maDot=d.maDot AND pc.maTK=?)) ORDER BY d.ngayBD DESC";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $taiKhoan['maVT'], $taiKhoan['maTK']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan4 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan4[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $dot = $duLieuTruyVan4;
            // Hai đợt cũ dùng khởi tạo số dư, không phải kết quả nhân viên đi kiểm đếm.
            // Giữ nguyên chứng từ để báo cáo và lịch sử tồn vẫn đối chiếu được.
            $where = " WHERE p.maDot NOT IN ('OP20261029','DEV1028')";
            if ($taiKhoan['maVT'] === 'QC') {
                $where .= ' AND EXISTS(SELECT 1 FROM PhanCongKiemKe pc WHERE pc.maDot=p.maDot AND pc.maTK=?)';
            }
            $sql = 'SELECT p.*,k.tenKho,d.tenDot,dc.maPDC,dc.noiDungGT,dc.lyDo,dc.trangThai trangThaiDC,dc.lyDoTC,dc.tgXL,dc.maTKDuyet,dc.maTKGiaiTrinh,dc.ngayLap ngayLapDC FROM PhieuKiemKe p JOIN Kho k ON k.maKho=p.maKho JOIN DotKiemKe d ON d.maDot=p.maDot LEFT JOIN PhieuDieuChinhTon dc ON dc.maPKK=p.maPKK' . $where . ' ORDER BY (dc.trangThai=\'CHO_PHE_DUYET\') DESC,(p.trangThai=\'CHO_GIAI_TRINH\') DESC,p.ngayKK DESC,p.maPKK';
            if ($taiKhoan['maVT'] === 'QC') {
                $thamSoTruyVan5 = [$taiKhoan['maTK']];
            } else {
                $thamSoTruyVan5 = [];
            }
            $stmt = mysqli_prepare($conn, $sql);
            // Bộ lọc có số tham số thay đổi; vẫn bind tất cả giá trị, không ghép vào SQL.
            if (!empty($thamSoTruyVan5)) {
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($thamSoTruyVan5)), ... $thamSoTruyVan5);
            }
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan5 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan5[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ds = $duLieuTruyVan5;
            $p = null;
            $ct = [];
            foreach ($ds as $row) {
                if ($row['maPKK'] === $id) {
                    $p = $row;
                }
            }
            if ($id !== '' && !$p) {
                throw new DomainException('Phiếu không tồn tại hoặc ngoài phạm vi.');
            }
            if ($p) {
                $sql = 'SELECT ct.*,l.maMH,m.tenMH,m.dvt,v.khuVuc FROM ChiTietKiemKe ct JOIN LoHang l ON l.maLo=ct.maLo JOIN MatHang m ON m.maMH=l.maMH JOIN ViTriKho v ON v.maVTK=ct.maVTK WHERE ct.maPKK=? ORDER BY ct.maVTK,ct.maLo';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan6 = [];
                while ($dongSQL = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan6[] = $dongSQL;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $ct = $duLieuTruyVan6;
            }
            $sql = "SELECT maKho,tenKho FROM Kho WHERE trangThai='HOAT_DONG' ORDER BY maKho";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan7 = [];
            while ($dongSQL = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan7[] = $dongSQL;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $duLieuTruyVan8 = [];
            if ($taiKhoan['maVT'] === 'ADMIN') {
                $sql = "SELECT maTK,tenDN FROM TaiKhoan WHERE maVT='QC' AND trangThai='HOAT_DONG'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan8 = [];
                while ($dongSQL = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan8[] = $dongSQL;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            return [
                'dsDot' => $dot,
                'dsKho' => $duLieuTruyVan7,
                'dsPhieu' => $ds,
                'phieu' => $p,
                'chiTiet' => $ct,
                'dsQC' => $taiKhoan['maVT'] === 'ADMIN' ? $duLieuTruyVan8 : []
            ];
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function taoDot($taiKhoan, $data)
    {
        $ma = kiemTraMaChungTu($data['maDot'] ?? '');
        $ten = kiemTraVanBan($data['tenDot'] ?? '', 150);
        $qc = kiemTraMaChungTu($data['maTKQC'] ?? '');
        $bd = kiemTraVanBan($data['ngayBD'] ?? '', 10);
        $kt = kiemTraVanBan($data['ngayKT'] ?? '', 10);
        foreach ([$bd, $kt] as $duLieu) {
            $ngay = DateTime::createFromFormat('!Y-m-d', $duLieu);
            if (!$ngay || $ngay->format('Y-m-d') !== $duLieu) {
                throw new InvalidArgumentException('Ngày đợt kiểm kê không hợp lệ.');
            }
        }
        if ($ten === '' || $kt < $bd) {
            throw new InvalidArgumentException('Tên hoặc thời gian đợt không hợp lệ.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, []);
            $sql = 'SELECT maDot FROM DotKiemKe WHERE maDot=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $ma);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan9 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan9[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan9) {
                throw new InvalidArgumentException('Mã đợt kiểm kê đã tồn tại. Vui lòng chọn mã khác.');
            }
            $sql = "SELECT maTK FROM TaiKhoan WHERE maTK=? AND maVT='QC' AND trangThai='HOAT_DONG'";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $qc);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan10 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan10[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan10) {
                throw new InvalidArgumentException('Chọn QC đang hoạt động.');
            }
            $sql = "INSERT INTO DotKiemKe(maDot,tenDot,ngayBD,ngayKT,trangThai) VALUES(?,?,?,?,'DANG_THUC_HIEN')";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $ma, $ten, $bd, $kt);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sql = 'INSERT INTO PhanCongKiemKe(maDot,maTK) VALUES(?,?)';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $ma, $qc);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $ma;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function chotSoLieu($taiKhoan, $data)
    {
        $dot = kiemTraMaChungTu($data['maDot'] ?? '');
        $kho = kiemTraMaChungTu($data['maKho'] ?? '');
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['QC']);
            $this->kiemTraDot($conn, $taiKhoan, $dot);
            $sql = "SELECT maKho FROM Kho WHERE maKho=? AND trangThai='HOAT_DONG' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $kho);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan13 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan13[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan13) {
                throw new InvalidArgumentException('Kho không hợp lệ.');
            }
            $rows = $this->layTon($conn, $kho);
            if (!$rows) {
                throw new InvalidArgumentException('Kho được chọn không có dữ liệu hàng hóa để kiểm kê.');
            }
            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
        $ticket = bin2hex(random_bytes(16));
        $v = [
            'owner' => $taiKhoan['maTK'],
            'maDot' => $dot,
            'maKho' => $kho,
            'rows' => $rows,
            'hash' => $this->dauVanTay($rows)
        ];
        $_SESSION['kiem_ke'][$ticket] = $v;
        if (count($_SESSION['kiem_ke']) > 20) {
            array_shift($_SESSION['kiem_ke']);
        }
        return $v + [
            'ticket' => $ticket
        ];
    }

    public function xemTruoc($taiKhoan, $data)
    {
        $ticket = $data['ticket'] ?? '';
        if (!is_string($ticket) || ($_SESSION['kiem_ke'][$ticket]['owner'] ?? '') !== $taiKhoan['maTK']) {
            throw new DomainException('Số liệu chốt đã hết phiên.');
        }
        $v = $_SESSION['kiem_ke'][$ticket];
        $nhap = $data['thucTe'] ?? [];
        $note = kiemTraVanBan($data['ghiChu'] ?? '', 300);
        if (!is_array($nhap) || count($nhap) !== count($v['rows'])) {
            throw new InvalidArgumentException('Cần nhập số thực tế cho tất cả dòng.');
        }
        $le = false;
        foreach ($v['rows'] as & $r) {
            $sl = $nhap[$r['maTon']] ?? null;
            if (!is_string($sl) || !preg_match('/^\d{1,12}(?:\.\d{1,3})?$/D', $sl)) {
                throw new InvalidArgumentException('Số thực tế không hợp lệ ở lô ' . $r['maLo'] . ' / vị trí ' . $r['maVTK']);
            }
            try {
                kiemTraSoLuongTheoDonVi($sl, $r['dvt']);
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException($e->getMessage() . ' Lô ' . $r['maLo'] . ' / vị trí ' . $r['maVTK']);
            }
            $r['slTT'] = bcadd($sl, '0', 3);
            $r['slLech'] = bcsub($r['slTT'], $r['slTon'], 3);
            if (bccomp($r['slLech'], '0', 3) !== 0) {
                $le = true;
            }
        }
        unset($r);
        return $v + [
            'ticket' => $ticket,
            'ghiChu' => $note,
            'coLech' => $le
        ];
    }

    public function lapPhieu($taiKhoan, $data)
    {
        $v = $this->xemTruoc($taiKhoan, $data);
        if (isset($v['maPKK'])) {
            return $v['maPKK'];
        }
        $ticket = $v['ticket'];
        $note = $v['ghiChu'];
        $le = $v['coLech'];
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['QC']);
            $this->kiemTraDot($conn, $taiKhoan, $v['maDot']);
            $sql = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $v['maKho']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan14 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan14[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = 'SELECT maPKK FROM PhieuKiemKe WHERE maDot=? AND maKho=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ss', $v['maDot'], $v['maKho']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan15 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan15[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if ($duLieuTruyVan15) {
                throw new InvalidArgumentException('Kho đã có phiếu trong đợt này.');
            }
            if ($this->dauVanTay($this->layTon($conn, $v['maKho'])) !== $v['hash']) {
                throw new InvalidArgumentException('Tồn đã thay đổi sau khi chốt. Hãy tải/chốt lại số liệu để đếm lại.');
            }
            $sql = 'SELECT loaiKho FROM Kho WHERE maKho=?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $v['maKho']);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan16 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan16[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $kho = $duLieuTruyVan16[0];
            $tienTo = [
                'NGUYEN_LIEU' => 'PKKNL',
                'THANH_PHAM' => 'PKKTP',
                'HANG_LOI' => 'PKKHL'
            ];
            if (!isset($tienTo[$kho['loaiKho']])) {
                throw new InvalidArgumentException('Loại kho chưa hỗ trợ kiểm kê.');
            }
            $id = taoMaTuanTu($conn, 'PhieuKiemKe', 'maPKK', 'PKK');
            $ghiChu = json_encode([
                'hash' => $v['hash'],
                'ghiChu' => $note
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $sql = 'INSERT INTO PhieuKiemKe(maPKK,ngayKK,trangThai,ghiChu,maDot,maKho,maTKKiemKe) VALUES(?,NOW(),?,?,?,?,?)';
            $thamSoTruyVan17 = [
                $id,
                $le ? 'CHO_GIAI_TRINH' : 'HOAN_TAT',
                $ghiChu,
                $v['maDot'],
                $v['maKho'],
                $taiKhoan['maTK']
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan17[0], $thamSoTruyVan17[1], $thamSoTruyVan17[2],
            $thamSoTruyVan17[3], $thamSoTruyVan17[4], $thamSoTruyVan17[5]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            foreach ($v['rows'] as $r) {
                $sql = 'INSERT INTO ChiTietKiemKe(maCTKK,slHT,slTT,maPKK,maLo,maVTK) VALUES(?,?,?,?,?,?)';
                $thamSoTruyVan18 = [
                    taoMaChungTu('CK'),
                    $r['slTon'],
                    $r['slTT'],
                    $id,
                    $r['maLo'],
                    $r['maVTK']
                ];
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 'ssssss', $thamSoTruyVan18[0], $thamSoTruyVan18[1], $thamSoTruyVan18[2],
                $thamSoTruyVan18[3], $thamSoTruyVan18[4], $thamSoTruyVan18[5]);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_commit($conn);
            $_SESSION['kiem_ke'][$ticket]['maPKK'] = $id;
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function giaiTrinh($taiKhoan, $data)
    {
        $id = kiemTraMaChungTu($data['id'] ?? '');
        $lyDo = kiemTraVanBan($data['lyDo'] ?? '');
        $gt = kiemTraVanBan($data['noiDungGT'] ?? '');
        if ($lyDo === '' || $gt === '') {
            throw new InvalidArgumentException('Vui lòng nhập đầy đủ lý do và nội dung giải trình.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $sql = "SELECT * FROM PhieuKiemKe WHERE maPKK=? AND trangThai='CHO_GIAI_TRINH' FOR UPDATE";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan19 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan19[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $p = $duLieuTruyVan19;
            $duLieuTruyVan20 = [];
            if ($p) {
                $sql = 'SELECT maPDC FROM PhieuDieuChinhTon WHERE maPKK=? FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan20 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan20[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
            }
            if (!$p || $duLieuTruyVan20) {
                throw new InvalidArgumentException('Phiếu không còn đủ điều kiện giải trình.');
            }
            $sql = 'SELECT maCTKK FROM ChiTietKiemKe WHERE maPKK=? AND slLech<>0';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan21 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan21[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            if (!$duLieuTruyVan21) {
                throw new InvalidArgumentException('Phiếu không có chênh lệch.');
            }
            $sql = "INSERT INTO PhieuDieuChinhTon(maPDC,ngayLap,lyDo,noiDungGT,trangThai,maPKK,maTKGiaiTrinh) VALUES(?,CURRENT_DATE,?,?,'CHO_PHE_DUYET',?,?)";
            $thamSoTruyVan22 = [
                taoMaTuanTu($conn, 'PhieuDieuChinhTon', 'maPDC', 'PDC'),
                $lyDo,
                $gt,
                $id,
                $taiKhoan['maTK']
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssss', $thamSoTruyVan22[0], $thamSoTruyVan22[1], $thamSoTruyVan22[2],
            $thamSoTruyVan22[3], $thamSoTruyVan22[4]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sql = "UPDATE PhieuKiemKe SET trangThai='CHO_GD_XU_LY' WHERE maPKK=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function xuLy($taiKhoan, $data, $duyet)
    {
        $id = kiemTraMaChungTu($data['id'] ?? '');
        $lyDo = kiemTraVanBan($data['lyDoTC'] ?? '');
        if (!$duyet && $lyDo === '') {
            throw new InvalidArgumentException('Bắt buộc nhập lý do từ chối.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            kiemTraGhiNghiepVu($conn);
            mysqli_begin_transaction($conn);
            kiemTraQuyenThanhPham($conn, $taiKhoan, ['GD']);
            // Khóa kho trước khi cập nhật tồn, thống nhất với luồng điều phối/xuất.
            $sql = 'SELECT maKho FROM Kho ORDER BY maKho FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan24 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan24[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $sql = 'SELECT p.*,dc.maPDC,dc.trangThai ttDC FROM PhieuKiemKe p JOIN PhieuDieuChinhTon dc ON dc.maPKK=p.maPKK WHERE p.maPKK=? FOR UPDATE';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $kq = mysqli_stmt_get_result($stmt);
            $duLieuTruyVan25 = [];
            while ($row = mysqli_fetch_assoc($kq)) {
                $duLieuTruyVan25[] = $row;
            }
            mysqli_free_result($kq);
            mysqli_stmt_close($stmt);
            $ds = $duLieuTruyVan25;
            if (!$ds || $ds[0]['trangThai'] !== 'CHO_GD_XU_LY' || $ds[0]['ttDC'] !== 'CHO_PHE_DUYET') {
                throw new InvalidArgumentException('Phiếu đã được xử lý hoặc chưa được giải trình.');
            }
            $p = $ds[0];
            if ($duyet) {
                $meta = json_decode($p['ghiChu'] ?? '', true);
                if (!is_array($meta) || !isset($meta['hash'])) {
                    throw new InvalidArgumentException('Phiếu cũ chưa có số liệu chốt được xác thực. Cần lập đợt kiểm kê mới trước khi điều chỉnh tồn.');
                }
                if (($meta['hash'] ?? '') !== $this->dauVanTay($this->layTon($conn, $p['maKho']))) {
                    throw new InvalidArgumentException('Tồn đã biến động sau kiểm kê. Cần kiểm kê lại trước khi phê duyệt.');
                }
                $sql = 'SELECT * FROM ChiTietKiemKe WHERE maPKK=? ORDER BY maVTK,maLo FOR UPDATE';
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan26 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan26[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $ct = $duLieuTruyVan26;
                $tongVT = [];
                foreach ($ct as $duLieu) {
                    $tongVT[$duLieu['maVTK']] = bcadd($tongVT[$duLieu['maVTK']] ?? '0', $duLieu['slTT'], 3);
                }
                foreach ($tongVT as $vt => $sl) {
                    $sql = 'SELECT sucChua FROM ViTriKho WHERE maVTK=? AND maKho=? AND trangThai=\'HOAT_DONG\' FOR UPDATE';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ss', $vt, $p['maKho']);
                    mysqli_stmt_execute($stmt);
                    $kq = mysqli_stmt_get_result($stmt);
                    $duLieuTruyVan27 = [];
                    while ($row = mysqli_fetch_assoc($kq)) {
                        $duLieuTruyVan27[] = $row;
                    }
                    mysqli_free_result($kq);
                    mysqli_stmt_close($stmt);
                    $v = $duLieuTruyVan27;
                    if (!$v || $v[0]['sucChua'] === null || bccomp($sl, $v[0]['sucChua'], 3) > 0) {
                        throw new InvalidArgumentException('Số kiểm kê vượt sức chứa hoặc vị trí không hợp lệ.');
                    }
                }
                foreach ($ct as $duLieu) {
                    if (bccomp($duLieu['slLech'], '0', 3) === 0) {
                        continue;
                    }
                    $sql = 'UPDATE TonKho SET slTon=?,ngayCN=NOW() WHERE maLo=? AND maVTK=? AND slTon=?';
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssss', $duLieu['slTT'], $duLieu['maLo'], $duLieu['maVTK'], $duLieu['slHT']);
                    mysqli_stmt_execute($stmt);
                    $duLieuTruyVan28 = mysqli_stmt_affected_rows($stmt);
                    mysqli_stmt_close($stmt);
                    if ($duLieuTruyVan28 !== 1) {
                        throw new RuntimeException('Dòng tồn đã thay đổi, hoàn tác toàn bộ.');
                    }
                }
                // Kiểm tra các khoản giữ xuất sau điều chỉnh; không làm âm tồn khả dụng.
                include_once __DIR__ . '/mXuatKho.php';
                $x = new clsMXuatKho();
                $sql = "SELECT DISTINCT ct.maMH,b.maKHSX,p.loaiXuat FROM PhanBoXuatKho b JOIN ChiTietYCXuat ct ON ct.maCTYX=b.maCTYX JOIN PhieuYCXuatKho p ON p.maPYCX=b.maPYCX WHERE b.maKho=? AND b.trangThai='DA_DIEU_PHOI'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $p['maKho']);
                mysqli_stmt_execute($stmt);
                $kq = mysqli_stmt_get_result($stmt);
                $duLieuTruyVan29 = [];
                while ($row = mysqli_fetch_assoc($kq)) {
                    $duLieuTruyVan29[] = $row;
                }
                mysqli_free_result($kq);
                mysqli_stmt_close($stmt);
                $giu = $duLieuTruyVan29;
                foreach ($giu as $g) {
                    $kd = $x->khaDung($conn, $g['loaiXuat'], $g['maMH'], $g['maKHSX']);
                    if (bccomp($kd['kho'][$p['maKho']] ?? '0', '0', 3) < 0) {
                        throw new InvalidArgumentException('Điều chỉnh làm thiếu lượng đã điều phối chờ xuất. Cần xử lý phần điều phối trước.');
                    }
                }
            }
            $sql = 'UPDATE PhieuDieuChinhTon SET trangThai=?,lyDoTC=?,maTKDuyet=?,tgXL=NOW() WHERE maPKK=?';
            $thamSoTruyVan30 = [
                $duyet ? 'DA_PHE_DUYET' : 'TU_CHOI',
                $duyet ? null : $lyDo,
                $taiKhoan['maTK'],
                $id
            ];
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssss', $thamSoTruyVan30[0], $thamSoTruyVan30[1], $thamSoTruyVan30[2],
            $thamSoTruyVan30[3]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sql = "UPDATE PhieuKiemKe SET trangThai='HOAN_TAT' WHERE maPKK=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            return $id;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            throw $e;
        } finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
