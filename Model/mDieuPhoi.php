<?php
defined('ALPHAONE') || exit;
include_once __DIR__.'/mTPDungChung.php';
class clsMDieuPhoi {

    public function layDuLieu($taiKhoan, $ma = '') {
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        try {
            $phieu = $ma !== ''?layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan):null;
            $kho = [];
            if($phieu) {
                foreach(truyVanThanhPham($conn, "SELECT maKho,tenKho,diaChi FROM Kho WHERE loaiKho='THANH_PHAM' AND trangThai='HOAT_DONG' ORDER BY maKho") as $k) {
                    try {
                        $kho[] = $k+tinhSucChuaKho($conn, $k['maKho'], $phieu['maMH']);
                    }
                    catch(InvalidArgumentException $e) {
                        $kho[] = $k+['loi' => $e->getMessage()];
                    }
                }
            }
            return ['phieu' => $phieu, 'dsKho' => $kho, 'dsPhieu' => truyVanThanhPham($conn, "SELECT p.maPYCN,p.ngayLap,p.ngayKD,p.trangThai,k.maKHSX,t.tenDN AS nguoiLap
                FROM PhieuYCNhapKho p JOIN ChiTietKHSX ct ON ct.maCTKHSX=p.maCTKHSX JOIN KeHoachSX k ON k.maKHSX=ct.maKHSX
                JOIN TaiKhoan t ON t.maTK=p.maTKLap WHERE p.loaiNhap='NHAP_THANH_PHAM'
                ORDER BY CASE p.trangThai WHEN 'CHO_DIEU_PHOI' THEN 0 ELSE 1 END,p.ngayLap DESC,p.maPYCN"),
            'dsPhanBo' => $phieu?truyVanThanhPham($conn, 'SELECT * FROM PhanBoNhapKho WHERE maPYCN=? ORDER BY maKho,maPBN', [$ma]):[]];
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }

    public function xemTruoc($taiKhoan, $phieu) {
        return $this->phanBoNhapKho($taiKhoan, $phieu, false);
    }

    public function dieuPhoi($taiKhoan, $phieu) {
        return $this->phanBoNhapKho($taiKhoan, $phieu, true);
    }

    private function phanBoNhapKho($taiKhoan, $duLieuNhap, $luuPhanBo) {
        $ma = kiemTraMaChungTu($duLieuNhap['id'] ?? '');
        $danhSachDong = $duLieuNhap['phanBo'] ?? [];
        if(!is_array($danhSachDong) || count($danhSachDong)>100) {
            throw new InvalidArgumentException('Bảng phân bổ không hợp lệ.');
        }
        $ketNoi = new clsKetnoi();
        $conn = $ketNoi->moketnoi();
        $daBatDau = false;
        try {
            // Kiểm tra chính sách môi trường trước khi bắt đầu ghi.
            kiemTraGhiNghiepVu($conn);
            // Khóa và kiểm tra lại dữ liệu nguồn trong cùng một giao dịch.
            mysqli_begin_transaction($conn);
            $daBatDau = true;
            $taiKhoan = kiemTraQuyenThanhPham($conn, $taiKhoan, ['NVDPK']);
            $phieu = layPhieuYeuCauThanhPham($conn, $ma, $taiKhoan, true);
            if($phieu['trangThai'] !== 'CHO_DIEU_PHOI') {
                throw new InvalidArgumentException('Phiếu không còn chờ điều phối.');
            }
            kiemTraNguonKiemDinh($phieu);
            $chiTietTheoMa = [];
            $tongTheoChiTiet = [];
            $tongDat = 0;
            $dongHopLe = [];
            $tongTheoKho = [];
            foreach($phieu['chiTiet'] as $chiTiet) {
                $chiTietTheoMa[$chiTiet['maCTYN']] = $chiTiet;
                $tongTheoChiTiet[$chiTiet['maCTYN']] = 0;
                $tongDat += kiemTraSoLuongBut($chiTiet['slDat'], true);
            }
            foreach($danhSachDong as $dong) {
                if(!is_array($dong)) {
                    throw new InvalidArgumentException('Dòng phân bổ sai cấu trúc.');
                }
                if(($dong['sl'] ?? '') === '' || ($dong['sl'] ?? '') === '0') {
                    continue;
                }
                $chiTiet = kiemTraMaChungTu($dong['ct'] ?? '');
                $kho = kiemTraMaChungTu($dong['kho'] ?? '');
                $soLuong = kiemTraSoLuongBut($dong['sl'] ?? '');
                if(!isset($chiTietTheoMa[$chiTiet])) {
                    throw new InvalidArgumentException('Chi tiết không thuộc phiếu.');
                }
                $tongTheoChiTiet[$chiTiet] += $soLuong;
                $tongTheoKho[$kho] = ($tongTheoKho[$kho] ?? 0)+$soLuong;
                $key = $chiTiet.'|'.$kho;
                if(!isset($dongHopLe[$key])) {
                    $dongHopLe[$key] = ['ct' => $chiTiet, 'kho' => $kho, 'sl' => 0];
                }
                $dongHopLe[$key]['sl'] += $soLuong;
            }
            if($tongDat === 0) {
                if($dongHopLe) {
                    throw new InvalidArgumentException('Phiếu toàn lỗi không được phân bổ thành phẩm.');
                }
                if(!$luuPhanBo) {
                    mysqli_commit($conn);
                    $daBatDau = false;
                    return ['preview' => ['id' => $ma, 'phanBo' => []]];
                }
                doiChieuHangLoi($conn, $phieu);
                truyVanThanhPham($conn, "UPDATE PhieuYCNhapKho SET trangThai='KHONG_CO_HANG_DAT',tgDP=NOW() WHERE maPYCN=?", [$ma]);
                mysqli_commit($conn);
                $daBatDau = false;
                return $ma;
            }
            foreach($chiTietTheoMa as $chiTiet) {
                if($tongTheoChiTiet[$chiTiet['maCTYN']] !== kiemTraSoLuongBut($chiTiet['slDat'], true)) {
                    throw new InvalidArgumentException('Tổng phân bổ từng dòng phải bằng chính xác lượng QC đạt.');
                }
            }
            ksort($tongTheoKho);
            foreach($tongTheoKho as $kho => $soLuong) {
                $cauSQL = 'SELECT maKho FROM Kho WHERE maKho=? FOR UPDATE';
                truyVanThanhPham($conn, $cauSQL, [$kho]);
                $cap = tinhSucChuaKho($conn, $kho, $phieu['maMH']);
                if(!$cap['viTri'] || bccomp($cap['khaDung'], (string)$soLuong, 3)<0) {
                    throw new InvalidArgumentException('Kho thiếu vị trí/sức chứa (đã tính lượng dành chỗ).');
                }
            }
            if(!$luuPhanBo) {
                mysqli_commit($conn);
                $daBatDau = false;
                return ['preview' => ['id' => $ma, 'phanBo' => array_values($dongHopLe)]];
            }
            if(truyVanThanhPham($conn, 'SELECT maPBN FROM PhanBoNhapKho WHERE maPYCN=?', [$ma])) {
                throw new InvalidArgumentException('Phiếu đã có phân bổ; không tạo lại.');
            }
            doiChieuHangLoi($conn, $phieu);
            $cacNhom = [];
            foreach(array_keys($tongTheoKho) as $kho) {
                $cacNhom[$kho] = taoMaChungTu('DP');
            }
            foreach($dongHopLe as $dong) {
                truyVanThanhPham($conn, "INSERT INTO PhanBoNhapKho(maPBN,maPYCN,maCTYN,maKho,maTKDP,maNhomDP,slDieuPhoi,slDaNhap,trangThai)
                VALUES(?,?,?,?,?,?,?,0,'DA_DIEU_PHOI')", [taoMaChungTu('PB'), $ma, $dong['ct'], $dong['kho'], $taiKhoan['maTK'], $cacNhom[$dong['kho']], (string)$dong['sl']]);
            }
            $cauSQL = "UPDATE PhieuYCNhapKho SET trangThai='DA_DIEU_PHOI',tgDP=NOW() WHERE maPYCN=? AND trangThai='CHO_DIEU_PHOI'";
            truyVanThanhPham($conn, $cauSQL, [$ma]);
            mysqli_commit($conn);
            $daBatDau = false;
            return $ma;
        }
        catch (Throwable $loi) {
            if ($daBatDau) {
                mysqli_rollback($conn);
            }
            throw $loi;
        }
        finally {
            $ketNoi->dongketnoi($conn);
        }
    }
}
