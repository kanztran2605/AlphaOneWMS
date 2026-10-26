-- =============================================================
-- ALPHA ONE - HE THONG QUAN LY KHO NHA MAY SAN XUAT BUT BI
-- Database schema: MySQL 8.0.16+ / MariaDB 10.4+ (XAMPP)
-- Nguon: 8_AlphaOne_ThietKeCSDL.docx, 41 bang, 7 views, 4 functions.
-- Kieu SQL Server DATETIME2/NVARCHAR duoc chuyen sang DATETIME/VARCHAR utf8mb4.
-- LOI CAN NHO: Chi tao CSDL khong co nghia da lap trinh cac nghiep vu.
-- 6 stored procedures nghiep vu CHUA co lenh CREATE: se can bo sung o giai doan lap trinh.
-- Xuat tu dong: 2026-10-25, giu nguyen ten cot va mien gia tri trong tai lieu.
-- =============================================================
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `alphaone` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `alphaone`;

-- Khong DROP bang: import lai khong tu dong xoa du lieu dang co.
-- Neu can khoi tao lai CSDL trong moi truong THU NGHIEM, xoa database thu cong truoc khi import.

-- -------------------------------------------------------------
-- Bang 01: VaiTro
CREATE TABLE IF NOT EXISTS `VaiTro` (
  `maVT` VARCHAR(20) NOT NULL,
  `tenVT` VARCHAR(100) NOT NULL,
  `moTa` VARCHAR(500) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`maVT`),
  CONSTRAINT `ck_VaiTro_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG')),
  UNIQUE KEY `uq_VaiTro_tenVT` (`tenVT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 02: TaiKhoan
CREATE TABLE IF NOT EXISTS `TaiKhoan` (
  `maTK` VARCHAR(20) NOT NULL,
  `tenDN` VARCHAR(80) NOT NULL,
  `matKhau` VARCHAR(255) NOT NULL,
  `email` VARCHAR(150) NULL,
  `sdt` VARCHAR(20) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ngayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ngayCN` DATETIME NULL,
  `maVT` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maTK`),
  CONSTRAINT `ck_TaiKhoan_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'KHOA')),
  UNIQUE KEY `uq_TaiKhoan_tenDN` (`tenDN`),
  UNIQUE KEY `uq_TaiKhoan_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 03: KhachHang
CREATE TABLE IF NOT EXISTS `KhachHang` (
  `maKH` VARCHAR(20) NOT NULL,
  `tenKH` VARCHAR(150) NOT NULL,
  `diaChi` VARCHAR(500) NULL,
  `sdt` VARCHAR(20) NULL,
  `email` VARCHAR(150) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`maKH`),
  CONSTRAINT `ck_KhachHang_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 04: DonHang
CREATE TABLE IF NOT EXISTS `DonHang` (
  `maDH` VARCHAR(20) NOT NULL,
  `ngayDat` DATE NOT NULL,
  `hanGiao` DATE NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maKH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maDH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 05: ChiTietDH
CREATE TABLE IF NOT EXISTS `ChiTietDH` (
  `maCTDH` VARCHAR(20) NOT NULL,
  `slDat` DECIMAL(18,3) NOT NULL,
  `donGia` DECIMAL(18,2) NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maDH` VARCHAR(20) NOT NULL,
  `maMH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maCTDH`),
  CONSTRAINT `ck_ChiTietDH_slDat` CHECK (`slDat` > 0),
  CONSTRAINT `ck_ChiTietDH_donGia` CHECK (`donGia` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 06: KeHoachSX
CREATE TABLE IF NOT EXISTS `KeHoachSX` (
  `maKHSX` VARCHAR(20) NOT NULL,
  `ngayLap` DATE NOT NULL,
  `ngayBD` DATE NULL,
  `ngayHT` DATE NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `lyDoTC` VARCHAR(500) NULL,
  `tgXL` DATETIME NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maDH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maKHSX`),
  CONSTRAINT `ck_KeHoachSX_trangThai` CHECK (`trangThai` IN ('CHO_DUYET', 'TU_CHOI', 'CHO_BO_SUNG_NL', 'SAN_SANG_SX')),
  CONSTRAINT `ck_KeHoachSX_ngay` CHECK (`ngayBD` IS NULL OR `ngayHT` IS NULL OR `ngayHT` >= `ngayBD`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 07: ChiTietKHSX
CREATE TABLE IF NOT EXISTS `ChiTietKHSX` (
  `maCTKHSX` VARCHAR(20) NOT NULL,
  `slSX` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maKHSX` VARCHAR(20) NOT NULL,
  `maMH` VARCHAR(20) NOT NULL,
  `maX` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maCTKHSX`),
  CONSTRAINT `ck_ChiTietKHSX_slSX` CHECK (`slSX` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 08: Xuong
CREATE TABLE IF NOT EXISTS `Xuong` (
  `maX` VARCHAR(20) NOT NULL,
  `tenX` VARCHAR(150) NOT NULL,
  `dienTich` DECIMAL(12,2) NULL,
  `congSuat` DECIMAL(18,3) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  PRIMARY KEY (`maX`),
  CONSTRAINT `ck_Xuong_dienTich` CHECK (`dienTich` >= 0),
  CONSTRAINT `ck_Xuong_congSuat` CHECK (`congSuat` >= 0),
  CONSTRAINT `ck_Xuong_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 09: MatHang
CREATE TABLE IF NOT EXISTS `MatHang` (
  `maMH` VARCHAR(20) NOT NULL,
  `tenMH` VARCHAR(150) NOT NULL,
  `dvt` VARCHAR(30) NOT NULL,
  `moTa` VARCHAR(500) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `slTonToiThieu` DECIMAL(18,3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`maMH`),
  CONSTRAINT `ck_MatHang_trangThai` CHECK (`trangThai` IN ('DANG_KINH_DOANH', 'NGUNG_KINH_DOANH')),
  CONSTRAINT `ck_MatHang_slTonToiThieu` CHECK (`slTonToiThieu` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 10: NguyenLieu
CREATE TABLE IF NOT EXISTS `NguyenLieu` (
  `maMH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maMH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 11: SanPham
CREATE TABLE IF NOT EXISTS `SanPham` (
  `maMH` VARCHAR(20) NOT NULL,
  `kieuVo` VARCHAR(80) NULL,
  `loaiDau` VARCHAR(80) NULL,
  `loaiMuc` VARCHAR(80) NULL,
  `coChe` VARCHAR(80) NULL,
  `loaiRuot` VARCHAR(80) NULL,
  `mau` VARCHAR(80) NULL,
  PRIMARY KEY (`maMH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 12: DinhMucNL
CREATE TABLE IF NOT EXISTS `DinhMucNL` (
  `maDM` VARCHAR(20) NOT NULL,
  `slCan` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maMHSP` VARCHAR(20) NOT NULL,
  `maMHNL` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maDM`),
  CONSTRAINT `ck_DinhMucNL_slCan` CHECK (`slCan` > 0),
  UNIQUE KEY `uq_DinhMucNL_sp_nl` (`maMHSP`, `maMHNL`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 13: NhaCungCap
CREATE TABLE IF NOT EXISTS `NhaCungCap` (
  `maNCC` VARCHAR(20) NOT NULL,
  `tenNCC` VARCHAR(150) NOT NULL,
  `diaChi` VARCHAR(500) NULL,
  `sdt` VARCHAR(20) NULL,
  `email` VARCHAR(150) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`maNCC`),
  CONSTRAINT `ck_NhaCungCap_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 14: DonBoSungNL
CREATE TABLE IF NOT EXISTS `DonBoSungNL` (
  `maDBS` VARCHAR(20) NOT NULL,
  `ngayTao` DATE NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maKHSX` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maDBS`),
  CONSTRAINT `ck_DonBoSungNL_trangThai` CHECK (`trangThai` IN ('CHO_NHAP_NL', 'DA_LAP_PHIEU_NHAP'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 15: ChiTietBoSungNL
CREATE TABLE IF NOT EXISTS `ChiTietBoSungNL` (
  `maCTBS` VARCHAR(20) NOT NULL,
  `slCan` DECIMAL(18,3) NOT NULL,
  `slTon` DECIMAL(18,3) NOT NULL,
  `slThieu` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maDBS` VARCHAR(20) NOT NULL,
  `maMHNL` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maCTBS`),
  CONSTRAINT `ck_ChiTietBoSungNL_slCan` CHECK (`slCan` >= 0),
  CONSTRAINT `ck_ChiTietBoSungNL_slTon` CHECK (`slTon` >= 0),
  CONSTRAINT `ck_ChiTietBoSungNL_slThieu` CHECK (`slThieu` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 16: LoHang
CREATE TABLE IF NOT EXISTS `LoHang` (
  `maLo` VARCHAR(20) NOT NULL,
  `ngaySX` DATE NULL,
  `hsd` DATE NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maMH` VARCHAR(20) NOT NULL,
  `maKHSX` VARCHAR(20) NULL,
  PRIMARY KEY (`maLo`),
  CONSTRAINT `ck_LoHang_trangThai` CHECK (`trangThai` IN ('DANG_LUU_KHO', 'DA_XUAT_HET'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 17: TonKho
CREATE TABLE IF NOT EXISTS `TonKho` (
  `maTon` VARCHAR(20) NOT NULL,
  `slTon` DECIMAL(18,3) NOT NULL DEFAULT 0,
  `ngayCN` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maLo` VARCHAR(20) NOT NULL,
  `maVTK` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maTon`),
  CONSTRAINT `ck_TonKho_slTon` CHECK (`slTon` >= 0),
  UNIQUE KEY `uq_TonKho_lo_vitri` (`maLo`, `maVTK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 18: Kho
CREATE TABLE IF NOT EXISTS `Kho` (
  `maKho` VARCHAR(20) NOT NULL,
  `tenKho` VARCHAR(150) NOT NULL,
  `loaiKho` VARCHAR(30) NOT NULL,
  `diaChi` VARCHAR(500) NULL,
  `dienTich` DECIMAL(12,2) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`maKho`),
  CONSTRAINT `ck_Kho_loaiKho` CHECK (`loaiKho` IN ('NGUYEN_LIEU', 'THANH_PHAM', 'HANG_LOI')),
  CONSTRAINT `ck_Kho_dienTich` CHECK (`dienTich` >= 0),
  CONSTRAINT `ck_Kho_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 19: ViTriKho
CREATE TABLE IF NOT EXISTS `ViTriKho` (
  `maVTK` VARCHAR(20) NOT NULL,
  `tenVTK` VARCHAR(100) NOT NULL,
  `khuVuc` VARCHAR(100) NULL,
  `sucChua` DECIMAL(18,3) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maVTK`),
  CONSTRAINT `ck_ViTriKho_sucChua` CHECK (`sucChua` > 0),
  CONSTRAINT `ck_ViTriKho_trangThai` CHECK (`trangThai` IN ('HOAT_DONG', 'NGUNG_SU_DUNG'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 20: PhieuYCNhapKho
CREATE TABLE IF NOT EXISTS `PhieuYCNhapKho` (
  `maPYCN` VARCHAR(20) NOT NULL,
  `ngayLap` DATE NOT NULL,
  `loaiNhap` VARCHAR(30) NOT NULL,
  `lyDo` VARCHAR(500) NULL,
  `ngayKD` DATE NULL,
  `ghiChuKD` VARCHAR(500) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `tgDP` DATETIME NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maCTKHSX` VARCHAR(20) NULL,
  `maDBS` VARCHAR(20) NULL,
  `maPYCNguon` VARCHAR(20) NULL,
  `maNCC` VARCHAR(20) NULL,
  `maTKLap` VARCHAR(20) NOT NULL,
  `maTKQC` VARCHAR(20) NULL,
  PRIMARY KEY (`maPYCN`, `maPYCNguon`),
  CONSTRAINT `ck_PhieuYCNhapKho_loaiNhap` CHECK (`loaiNhap` IN ('NHAP_NGUYEN_LIEU', 'NHAP_THANH_PHAM', 'NHAP_HANG_LOI')),
  CONSTRAINT `ck_PhieuYCNhapKho_trangThai` CHECK (`trangThai` IN ('CHO_KIEM_DINH', 'CHO_DIEU_PHOI', 'DA_DIEU_PHOI', 'KHONG_CO_HANG_DAT', 'DA_NHAP_KHO')),
  CONSTRAINT `ck_PhieuYCNhapKho_nguon` CHECK ((`loaiNhap` <> 'NHAP_THANH_PHAM' OR `maCTKHSX` IS NOT NULL) AND (`loaiNhap` <> 'NHAP_HANG_LOI' OR `maPYCNguon` IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 21: ChiTietYCNhap
CREATE TABLE IF NOT EXISTS `ChiTietYCNhap` (
  `maCTYN` VARCHAR(20) NOT NULL,
  `slYC` DECIMAL(18,3) NOT NULL,
  `slDat` DECIMAL(18,3) NULL,
  `slLoi` DECIMAL(18,3) NULL,
  `ketQuaKD` VARCHAR(80) NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPYCN` VARCHAR(20) NOT NULL,
  `maLo` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maCTYN`, `maPYCN`),
  CONSTRAINT `ck_ChiTietYCNhap_slYC` CHECK (`slYC` > 0),
  CONSTRAINT `ck_ChiTietYCNhap_slDat` CHECK (`slDat` >= 0),
  CONSTRAINT `ck_ChiTietYCNhap_slLoi` CHECK (`slLoi` >= 0),
  UNIQUE KEY `uq_ChiTietYCNhap_phieu_ct` (`maPYCN`, `maCTYN`),
  CONSTRAINT `ck_ChiTietYCNhap_ketqua` CHECK (`slDat` IS NULL OR `slLoi` IS NULL OR `slDat` + `slLoi` = `slYC`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 22: PhieuNhapKho
CREATE TABLE IF NOT EXISTS `PhieuNhapKho` (
  `maPN` VARCHAR(20) NOT NULL,
  `ngayNhap` DATETIME NULL,
  `loaiNhap` VARCHAR(30) NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPYCN` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maNCC` VARCHAR(20) NULL,
  `maTKLap` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maPN`, `maPYCN`),
  CONSTRAINT `ck_PhieuNhapKho_ngayNhap` CHECK (trangThai <> 'DA_XAC_NHAN' OR ngayNhap IS NOT NULL),
  CONSTRAINT `ck_PhieuNhapKho_loaiNhap` CHECK (`loaiNhap` IN ('NHAP_NGUYEN_LIEU', 'NHAP_THANH_PHAM', 'NHAP_HANG_LOI')),
  CONSTRAINT `ck_PhieuNhapKho_trangThai` CHECK (`trangThai` IN ('CHO_XAC_NHAN', 'DA_XAC_NHAN', 'HUY'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 23: ChiTietPhieuNhap
CREATE TABLE IF NOT EXISTS `ChiTietPhieuNhap` (
  `maCTPN` VARCHAR(20) NOT NULL,
  `slNhap` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPN` VARCHAR(20) NOT NULL,
  `maLo` VARCHAR(20) NOT NULL,
  `maVTK` VARCHAR(20) NOT NULL,
  `maHL` VARCHAR(20) NULL,
  `maPBN` VARCHAR(20) NULL,
  PRIMARY KEY (`maCTPN`, `maPN`, `maPBN`),
  CONSTRAINT `ck_ChiTietPhieuNhap_slNhap` CHECK (`slNhap` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 24: PhieuYCXuatKho
CREATE TABLE IF NOT EXISTS `PhieuYCXuatKho` (
  `maPYCX` VARCHAR(20) NOT NULL,
  `ngayLap` DATE NOT NULL,
  `loaiXuat` VARCHAR(30) NOT NULL,
  `lyDo` VARCHAR(500) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `tgDP` DATETIME NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maKHSX` VARCHAR(20) NULL,
  `maCTKHSX` VARCHAR(20) NULL,
  `maDH` VARCHAR(20) NULL,
  `maTKLap` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maPYCX`),
  CONSTRAINT `ck_PhieuYCXuatKho_loaiXuat` CHECK (`loaiXuat` IN ('XUAT_NGUYEN_LIEU', 'XUAT_THANH_PHAM')),
  CONSTRAINT `ck_PhieuYCXuatKho_trangThai` CHECK (`trangThai` IN ('CHO_DIEU_PHOI', 'DA_DIEU_PHOI', 'DA_XUAT_KHO')),
  CONSTRAINT `ck_PhieuYCXuatKho_nguon` CHECK ((`loaiXuat` <> 'XUAT_NGUYEN_LIEU' OR `maKHSX` IS NOT NULL) AND (`loaiXuat` <> 'XUAT_THANH_PHAM' OR `maDH` IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 25: ChiTietYCXuat
CREATE TABLE IF NOT EXISTS `ChiTietYCXuat` (
  `maCTYX` VARCHAR(20) NOT NULL,
  `slYC` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPYCX` VARCHAR(20) NOT NULL,
  `maMH` VARCHAR(20) NOT NULL,
  `maKHSX` VARCHAR(20) NULL,
  PRIMARY KEY (`maCTYX`),
  CONSTRAINT `ck_ChiTietYCXuat_slYC` CHECK (`slYC` > 0),
  UNIQUE KEY `uq_ChiTietYCXuat_phieu_ct` (`maPYCX`, `maCTYX`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 26: PhieuXuatKho
CREATE TABLE IF NOT EXISTS `PhieuXuatKho` (
  `maPX` VARCHAR(20) NOT NULL,
  `ngayXuat` DATETIME NULL,
  `loaiXuat` VARCHAR(30) NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPYCX` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maDH` VARCHAR(20) NULL,
  `maTKLap` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maPX`),
  CONSTRAINT `ck_PhieuXuatKho_ngayXuat` CHECK (trangThai <> 'DA_XAC_NHAN' OR ngayXuat IS NOT NULL),
  CONSTRAINT `ck_PhieuXuatKho_loaiXuat` CHECK (`loaiXuat` IN ('XUAT_NGUYEN_LIEU', 'XUAT_THANH_PHAM')),
  CONSTRAINT `ck_PhieuXuatKho_trangThai` CHECK (`trangThai` IN ('CHO_XAC_NHAN', 'DA_XAC_NHAN', 'HUY'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 27: ChiTietPhieuXuat
CREATE TABLE IF NOT EXISTS `ChiTietPhieuXuat` (
  `maCTPX` VARCHAR(20) NOT NULL,
  `slXuat` DECIMAL(18,3) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPX` VARCHAR(20) NOT NULL,
  `maLo` VARCHAR(20) NOT NULL,
  `maVTK` VARCHAR(20) NOT NULL,
  `maPBX` VARCHAR(20) NULL,
  PRIMARY KEY (`maCTPX`),
  CONSTRAINT `ck_ChiTietPhieuXuat_slXuat` CHECK (`slXuat` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 28: HangLoi
CREATE TABLE IF NOT EXISTS `HangLoi` (
  `maHL` VARCHAR(20) NOT NULL,
  `slLoi` DECIMAL(18,3) NOT NULL,
  `loaiLoi` VARCHAR(100) NOT NULL,
  `moTaLoi` VARCHAR(500) NULL,
  `ngayPH` DATE NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `maCTYN` VARCHAR(20) NOT NULL,
  `maLo` VARCHAR(20) NULL,
  PRIMARY KEY (`maHL`),
  CONSTRAINT `ck_HangLoi_slLoi` CHECK (`slLoi` > 0),
  CONSTRAINT `ck_HangLoi_trangThai` CHECK (`trangThai` IN ('CHO_XU_LY', 'CHO_SUA_CHUA_TAI_XU_LY', 'CHO_QC_KIEM_TRA_LAI', 'CHO_TRA_NCC', 'CHO_LOAI_BO'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 29: PhieuXuLyHangLoi
CREATE TABLE IF NOT EXISTS `PhieuXuLyHangLoi` (
  `maPXL` VARCHAR(20) NOT NULL,
  `ngayLap` DATE NOT NULL,
  `lyDo` VARCHAR(500) NULL,
  `phuongAnDX` VARCHAR(100) NOT NULL,
  `phuongAnDuyet` VARCHAR(100) NULL,
  `lyDoTC` VARCHAR(500) NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `tgXL` DATETIME NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maHL` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maTKLap` VARCHAR(20) NOT NULL,
  `maTKDuyet` VARCHAR(20) NULL,
  PRIMARY KEY (`maPXL`),
  CONSTRAINT `ck_PhieuXuLyHangLoi_trangThai` CHECK (`trangThai` IN ('BAN_NHAP', 'CHO_DUYET', 'DA_DUYET', 'TU_CHOI'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 30: DotKiemKe
CREATE TABLE IF NOT EXISTS `DotKiemKe` (
  `maDot` VARCHAR(20) NOT NULL,
  `tenDot` VARCHAR(150) NOT NULL,
  `ngayBD` DATE NOT NULL,
  `ngayKT` DATE NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  PRIMARY KEY (`maDot`),
  CONSTRAINT `ck_DotKiemKe_trangThai` CHECK (`trangThai` IN ('MOI_TAO', 'DANG_THUC_HIEN', 'HOAN_TAT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 31: PhieuKiemKe
CREATE TABLE IF NOT EXISTS `PhieuKiemKe` (
  `maPKK` VARCHAR(20) NOT NULL,
  `ngayKK` DATETIME NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maDot` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maTKKiemKe` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maPKK`),
  CONSTRAINT `ck_PhieuKiemKe_trangThai` CHECK (`trangThai` IN ('CHO_GIAI_TRINH', 'CHO_GD_XU_LY', 'HOAN_TAT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 32: ChiTietKiemKe
CREATE TABLE IF NOT EXISTS `ChiTietKiemKe` (
  `maCTKK` VARCHAR(20) NOT NULL,
  `slHT` DECIMAL(18,3) NOT NULL,
  `slTT` DECIMAL(18,3) NOT NULL,
  `slLech` DECIMAL(18,3) GENERATED ALWAYS AS (`slTT` - `slHT`) STORED,
  `ghiChu` VARCHAR(500) NULL,
  `maPKK` VARCHAR(20) NOT NULL,
  `maLo` VARCHAR(20) NOT NULL,
  `maVTK` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maCTKK`, `maPKK`),
  CONSTRAINT `ck_ChiTietKiemKe_slHT` CHECK (`slHT` >= 0),
  CONSTRAINT `ck_ChiTietKiemKe_slTT` CHECK (`slTT` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 33: PhieuDieuChinhTon
CREATE TABLE IF NOT EXISTS `PhieuDieuChinhTon` (
  `maPDC` VARCHAR(20) NOT NULL,
  `ngayLap` DATE NOT NULL,
  `lyDo` VARCHAR(500) NULL,
  `noiDungGT` VARCHAR(500) NOT NULL,
  `trangThai` VARCHAR(30) NOT NULL,
  `lyDoTC` VARCHAR(500) NULL,
  `tgXL` DATETIME NULL,
  `ghiChu` VARCHAR(500) NULL,
  `maPKK` VARCHAR(20) NOT NULL,
  `maTKGiaiTrinh` VARCHAR(20) NOT NULL,
  `maTKDuyet` VARCHAR(20) NULL,
  PRIMARY KEY (`maPDC`, `maPKK`),
  CONSTRAINT `ck_PhieuDieuChinhTon_trangThai` CHECK (`trangThai` IN ('CHO_PHE_DUYET', 'DA_PHE_DUYET', 'TU_CHOI')),
  UNIQUE KEY `uq_PhieuDieuChinhTon_maPKK` (`maPKK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 34: PhanCongKho
CREATE TABLE IF NOT EXISTS `PhanCongKho` (
  `maTK` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maTK`, `maKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 35: PhanCongXuong
CREATE TABLE IF NOT EXISTS `PhanCongXuong` (
  `maTK` VARCHAR(20) NOT NULL,
  `maX` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maTK`, `maX`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 36: XuongSanPham
CREATE TABLE IF NOT EXISTS `XuongSanPham` (
  `maX` VARCHAR(20) NOT NULL,
  `maMH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maX`, `maMH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 37: CungCapNguyenLieu
CREATE TABLE IF NOT EXISTS `CungCapNguyenLieu` (
  `maNCC` VARCHAR(20) NOT NULL,
  `maMHNL` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maNCC`, `maMHNL`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 38: KhoMatHang
CREATE TABLE IF NOT EXISTS `KhoMatHang` (
  `maKho` VARCHAR(20) NOT NULL,
  `maMH` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maKho`, `maMH`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 39: PhanBoNhapKho
CREATE TABLE IF NOT EXISTS `PhanBoNhapKho` (
  `maPBN` VARCHAR(20) NOT NULL,
  `maPYCN` VARCHAR(20) NOT NULL,
  `maCTYN` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maTKDP` VARCHAR(20) NOT NULL,
  `maNhomDP` VARCHAR(20) NOT NULL,
  `slDieuPhoi` DECIMAL(18,3) NOT NULL,
  `slDaNhap` DECIMAL(18,3) NOT NULL DEFAULT 0,
  `trangThai` VARCHAR(30) NOT NULL,
  `ngayDP` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`maPBN`, `maPYCN`),
  CONSTRAINT `ck_PhanBoNhapKho_slDieuPhoi` CHECK (`slDieuPhoi` > 0),
  CONSTRAINT `ck_PhanBoNhapKho_slDaNhap` CHECK (`slDaNhap` >= 0 AND `slDaNhap` <= `slDieuPhoi`),
  CONSTRAINT `ck_PhanBoNhapKho_trangThai` CHECK (`trangThai` IN ('DA_DIEU_PHOI', 'DA_NHAP_KHO'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 40: PhanBoXuatKho
CREATE TABLE IF NOT EXISTS `PhanBoXuatKho` (
  `maPBX` VARCHAR(20) NOT NULL,
  `maPYCX` VARCHAR(20) NOT NULL,
  `maCTYX` VARCHAR(20) NOT NULL,
  `maKho` VARCHAR(20) NOT NULL,
  `maTKDP` VARCHAR(20) NOT NULL,
  `maNhomDP` VARCHAR(20) NOT NULL,
  `maKHSX` VARCHAR(20) NULL,
  `slDieuPhoi` DECIMAL(18,3) NOT NULL,
  `slDaXuat` DECIMAL(18,3) NOT NULL DEFAULT 0,
  `trangThai` VARCHAR(30) NOT NULL,
  `ngayDP` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`maPBX`),
  CONSTRAINT `ck_PhanBoXuatKho_slDieuPhoi` CHECK (`slDieuPhoi` > 0),
  CONSTRAINT `ck_PhanBoXuatKho_slDaXuat` CHECK (`slDaXuat` >= 0 AND `slDaXuat` <= `slDieuPhoi`),
  CONSTRAINT `ck_PhanBoXuatKho_trangThai` CHECK (`trangThai` IN ('DA_DIEU_PHOI', 'DA_XUAT_KHO')),
  CONSTRAINT `ck_PhanBoXuatKho_motlan` CHECK (`slDaXuat` = 0 OR `slDaXuat` = `slDieuPhoi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Bang 41: PhanCongKiemKe
CREATE TABLE IF NOT EXISTS `PhanCongKiemKe` (
  `maDot` VARCHAR(20) NOT NULL,
  `maTK` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`maDot`, `maTK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- KHOA NGOAI: ALTER TABLE SAU KHI TAO DAY DU 41 BANG
-- =============================================================
ALTER TABLE `TaiKhoan` ADD CONSTRAINT `fk_TaiKhoan_maVT` FOREIGN KEY (`maVT`) REFERENCES `VaiTro` (`maVT`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `DonHang` ADD CONSTRAINT `fk_DonHang_maKH` FOREIGN KEY (`maKH`) REFERENCES `KhachHang` (`maKH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietDH` ADD CONSTRAINT `fk_ChiTietDH_maDH` FOREIGN KEY (`maDH`) REFERENCES `DonHang` (`maDH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietDH` ADD CONSTRAINT `fk_ChiTietDH_maMH` FOREIGN KEY (`maMH`) REFERENCES `SanPham` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `KeHoachSX` ADD CONSTRAINT `fk_KeHoachSX_maDH` FOREIGN KEY (`maDH`) REFERENCES `DonHang` (`maDH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKHSX` ADD CONSTRAINT `fk_ChiTietKHSX_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKHSX` ADD CONSTRAINT `fk_ChiTietKHSX_maMH` FOREIGN KEY (`maMH`) REFERENCES `SanPham` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKHSX` ADD CONSTRAINT `fk_ChiTietKHSX_maX` FOREIGN KEY (`maX`) REFERENCES `Xuong` (`maX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `NguyenLieu` ADD CONSTRAINT `fk_NguyenLieu_maMH` FOREIGN KEY (`maMH`) REFERENCES `MatHang` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `SanPham` ADD CONSTRAINT `fk_SanPham_maMH` FOREIGN KEY (`maMH`) REFERENCES `MatHang` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `DinhMucNL` ADD CONSTRAINT `fk_DinhMucNL_maMHSP` FOREIGN KEY (`maMHSP`) REFERENCES `SanPham` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `DinhMucNL` ADD CONSTRAINT `fk_DinhMucNL_maMHNL` FOREIGN KEY (`maMHNL`) REFERENCES `NguyenLieu` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `DonBoSungNL` ADD CONSTRAINT `fk_DonBoSungNL_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietBoSungNL` ADD CONSTRAINT `fk_ChiTietBoSungNL_maDBS` FOREIGN KEY (`maDBS`) REFERENCES `DonBoSungNL` (`maDBS`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietBoSungNL` ADD CONSTRAINT `fk_ChiTietBoSungNL_maMHNL` FOREIGN KEY (`maMHNL`) REFERENCES `NguyenLieu` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `LoHang` ADD CONSTRAINT `fk_LoHang_maMH` FOREIGN KEY (`maMH`) REFERENCES `MatHang` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `LoHang` ADD CONSTRAINT `fk_LoHang_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `TonKho` ADD CONSTRAINT `fk_TonKho_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `TonKho` ADD CONSTRAINT `fk_TonKho_maVTK` FOREIGN KEY (`maVTK`) REFERENCES `ViTriKho` (`maVTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ViTriKho` ADD CONSTRAINT `fk_ViTriKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maCTKHSX` FOREIGN KEY (`maCTKHSX`) REFERENCES `ChiTietKHSX` (`maCTKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maDBS` FOREIGN KEY (`maDBS`) REFERENCES `DonBoSungNL` (`maDBS`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maPYCNguon` FOREIGN KEY (`maPYCNguon`) REFERENCES `PhieuYCNhapKho` (`maPYCN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maNCC` FOREIGN KEY (`maNCC`) REFERENCES `NhaCungCap` (`maNCC`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maTKLap` FOREIGN KEY (`maTKLap`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCNhapKho` ADD CONSTRAINT `fk_PhieuYCNhapKho_maTKQC` FOREIGN KEY (`maTKQC`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietYCNhap` ADD CONSTRAINT `fk_ChiTietYCNhap_maPYCN` FOREIGN KEY (`maPYCN`) REFERENCES `PhieuYCNhapKho` (`maPYCN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietYCNhap` ADD CONSTRAINT `fk_ChiTietYCNhap_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuNhapKho` ADD CONSTRAINT `fk_PhieuNhapKho_maPYCN` FOREIGN KEY (`maPYCN`) REFERENCES `PhieuYCNhapKho` (`maPYCN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuNhapKho` ADD CONSTRAINT `fk_PhieuNhapKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuNhapKho` ADD CONSTRAINT `fk_PhieuNhapKho_maNCC` FOREIGN KEY (`maNCC`) REFERENCES `NhaCungCap` (`maNCC`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuNhapKho` ADD CONSTRAINT `fk_PhieuNhapKho_maTKLap` FOREIGN KEY (`maTKLap`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuNhap` ADD CONSTRAINT `fk_ChiTietPhieuNhap_maPN` FOREIGN KEY (`maPN`) REFERENCES `PhieuNhapKho` (`maPN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuNhap` ADD CONSTRAINT `fk_ChiTietPhieuNhap_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuNhap` ADD CONSTRAINT `fk_ChiTietPhieuNhap_maVTK` FOREIGN KEY (`maVTK`) REFERENCES `ViTriKho` (`maVTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuNhap` ADD CONSTRAINT `fk_ChiTietPhieuNhap_maHL` FOREIGN KEY (`maHL`) REFERENCES `HangLoi` (`maHL`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuNhap` ADD CONSTRAINT `fk_ChiTietPhieuNhap_maPBN` FOREIGN KEY (`maPBN`) REFERENCES `PhanBoNhapKho` (`maPBN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCXuatKho` ADD CONSTRAINT `fk_PhieuYCXuatKho_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCXuatKho` ADD CONSTRAINT `fk_PhieuYCXuatKho_maCTKHSX` FOREIGN KEY (`maCTKHSX`) REFERENCES `ChiTietKHSX` (`maCTKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCXuatKho` ADD CONSTRAINT `fk_PhieuYCXuatKho_maDH` FOREIGN KEY (`maDH`) REFERENCES `DonHang` (`maDH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuYCXuatKho` ADD CONSTRAINT `fk_PhieuYCXuatKho_maTKLap` FOREIGN KEY (`maTKLap`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietYCXuat` ADD CONSTRAINT `fk_ChiTietYCXuat_maPYCX` FOREIGN KEY (`maPYCX`) REFERENCES `PhieuYCXuatKho` (`maPYCX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietYCXuat` ADD CONSTRAINT `fk_ChiTietYCXuat_maMH` FOREIGN KEY (`maMH`) REFERENCES `MatHang` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietYCXuat` ADD CONSTRAINT `fk_ChiTietYCXuat_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuatKho` ADD CONSTRAINT `fk_PhieuXuatKho_maPYCX` FOREIGN KEY (`maPYCX`) REFERENCES `PhieuYCXuatKho` (`maPYCX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuatKho` ADD CONSTRAINT `fk_PhieuXuatKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuatKho` ADD CONSTRAINT `fk_PhieuXuatKho_maDH` FOREIGN KEY (`maDH`) REFERENCES `DonHang` (`maDH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuatKho` ADD CONSTRAINT `fk_PhieuXuatKho_maTKLap` FOREIGN KEY (`maTKLap`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuXuat` ADD CONSTRAINT `fk_ChiTietPhieuXuat_maPX` FOREIGN KEY (`maPX`) REFERENCES `PhieuXuatKho` (`maPX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuXuat` ADD CONSTRAINT `fk_ChiTietPhieuXuat_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuXuat` ADD CONSTRAINT `fk_ChiTietPhieuXuat_maVTK` FOREIGN KEY (`maVTK`) REFERENCES `ViTriKho` (`maVTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietPhieuXuat` ADD CONSTRAINT `fk_ChiTietPhieuXuat_maPBX` FOREIGN KEY (`maPBX`) REFERENCES `PhanBoXuatKho` (`maPBX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `HangLoi` ADD CONSTRAINT `fk_HangLoi_maCTYN` FOREIGN KEY (`maCTYN`) REFERENCES `ChiTietYCNhap` (`maCTYN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `HangLoi` ADD CONSTRAINT `fk_HangLoi_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuLyHangLoi` ADD CONSTRAINT `fk_PhieuXuLyHangLoi_maHL` FOREIGN KEY (`maHL`) REFERENCES `HangLoi` (`maHL`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuLyHangLoi` ADD CONSTRAINT `fk_PhieuXuLyHangLoi_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuLyHangLoi` ADD CONSTRAINT `fk_PhieuXuLyHangLoi_maTKLap` FOREIGN KEY (`maTKLap`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuXuLyHangLoi` ADD CONSTRAINT `fk_PhieuXuLyHangLoi_maTKDuyet` FOREIGN KEY (`maTKDuyet`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuKiemKe` ADD CONSTRAINT `fk_PhieuKiemKe_maDot` FOREIGN KEY (`maDot`) REFERENCES `DotKiemKe` (`maDot`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuKiemKe` ADD CONSTRAINT `fk_PhieuKiemKe_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuKiemKe` ADD CONSTRAINT `fk_PhieuKiemKe_maTKKiemKe` FOREIGN KEY (`maTKKiemKe`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKiemKe` ADD CONSTRAINT `fk_ChiTietKiemKe_maPKK` FOREIGN KEY (`maPKK`) REFERENCES `PhieuKiemKe` (`maPKK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKiemKe` ADD CONSTRAINT `fk_ChiTietKiemKe_maLo` FOREIGN KEY (`maLo`) REFERENCES `LoHang` (`maLo`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `ChiTietKiemKe` ADD CONSTRAINT `fk_ChiTietKiemKe_maVTK` FOREIGN KEY (`maVTK`) REFERENCES `ViTriKho` (`maVTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuDieuChinhTon` ADD CONSTRAINT `fk_PhieuDieuChinhTon_maPKK` FOREIGN KEY (`maPKK`) REFERENCES `PhieuKiemKe` (`maPKK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuDieuChinhTon` ADD CONSTRAINT `fk_PhieuDieuChinhTon_maTKGiaiTrinh` FOREIGN KEY (`maTKGiaiTrinh`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhieuDieuChinhTon` ADD CONSTRAINT `fk_PhieuDieuChinhTon_maTKDuyet` FOREIGN KEY (`maTKDuyet`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongKho` ADD CONSTRAINT `fk_PhanCongKho_maTK` FOREIGN KEY (`maTK`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongKho` ADD CONSTRAINT `fk_PhanCongKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongXuong` ADD CONSTRAINT `fk_PhanCongXuong_maTK` FOREIGN KEY (`maTK`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongXuong` ADD CONSTRAINT `fk_PhanCongXuong_maX` FOREIGN KEY (`maX`) REFERENCES `Xuong` (`maX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `XuongSanPham` ADD CONSTRAINT `fk_XuongSanPham_maX` FOREIGN KEY (`maX`) REFERENCES `Xuong` (`maX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `XuongSanPham` ADD CONSTRAINT `fk_XuongSanPham_maMH` FOREIGN KEY (`maMH`) REFERENCES `SanPham` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `CungCapNguyenLieu` ADD CONSTRAINT `fk_CungCapNguyenLieu_maNCC` FOREIGN KEY (`maNCC`) REFERENCES `NhaCungCap` (`maNCC`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `CungCapNguyenLieu` ADD CONSTRAINT `fk_CungCapNguyenLieu_maMHNL` FOREIGN KEY (`maMHNL`) REFERENCES `NguyenLieu` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `KhoMatHang` ADD CONSTRAINT `fk_KhoMatHang_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `KhoMatHang` ADD CONSTRAINT `fk_KhoMatHang_maMH` FOREIGN KEY (`maMH`) REFERENCES `MatHang` (`maMH`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoNhapKho` ADD CONSTRAINT `fk_PhanBoNhapKho_maPYCN` FOREIGN KEY (`maPYCN`) REFERENCES `PhieuYCNhapKho` (`maPYCN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoNhapKho` ADD CONSTRAINT `fk_PhanBoNhapKho_maCTYN` FOREIGN KEY (`maCTYN`) REFERENCES `ChiTietYCNhap` (`maCTYN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoNhapKho` ADD CONSTRAINT `fk_PhanBoNhapKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoNhapKho` ADD CONSTRAINT `fk_PhanBoNhapKho_maTKDP` FOREIGN KEY (`maTKDP`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PhanBoXuatKho_maPYCX` FOREIGN KEY (`maPYCX`) REFERENCES `PhieuYCXuatKho` (`maPYCX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PhanBoXuatKho_maCTYX` FOREIGN KEY (`maCTYX`) REFERENCES `ChiTietYCXuat` (`maCTYX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PhanBoXuatKho_maKho` FOREIGN KEY (`maKho`) REFERENCES `Kho` (`maKho`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PhanBoXuatKho_maTKDP` FOREIGN KEY (`maTKDP`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PhanBoXuatKho_maKHSX` FOREIGN KEY (`maKHSX`) REFERENCES `KeHoachSX` (`maKHSX`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongKiemKe` ADD CONSTRAINT `fk_PhanCongKiemKe_maDot` FOREIGN KEY (`maDot`) REFERENCES `DotKiemKe` (`maDot`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanCongKiemKe` ADD CONSTRAINT `fk_PhanCongKiemKe_maTK` FOREIGN KEY (`maTK`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT;

-- RANG BUOC LIEN BANG: Chi tiet phai thuoc dung phieu yeu cau nguon.
ALTER TABLE `PhanBoNhapKho` ADD CONSTRAINT `fk_PBN_phieu_dong` FOREIGN KEY (`maPYCN`, `maCTYN`) REFERENCES `ChiTietYCNhap` (`maPYCN`, `maCTYN`) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE `PhanBoXuatKho` ADD CONSTRAINT `fk_PBX_phieu_dong` FOREIGN KEY (`maPYCX`, `maCTYX`) REFERENCES `ChiTietYCXuat` (`maPYCX`, `maCTYX`) ON UPDATE CASCADE ON DELETE RESTRICT;

-- Index theo truy van, phan bo va lich su giao dich.
CREATE INDEX `idx_PhieuNhapKho_lookup` ON `PhieuNhapKho` (`ngayNhap`, `trangThai`);
CREATE INDEX `idx_PhieuXuatKho_lookup` ON `PhieuXuatKho` (`ngayXuat`, `trangThai`);
CREATE INDEX `idx_PhieuYCNhapKho_lookup` ON `PhieuYCNhapKho` (`loaiNhap`, `trangThai`);
CREATE INDEX `idx_PhieuYCXuatKho_lookup` ON `PhieuYCXuatKho` (`loaiXuat`, `trangThai`);
CREATE INDEX `idx_LoHang_lookup` ON `LoHang` (`maMH`, `hsd`);
CREATE INDEX `idx_PhanBoNhapKho_lookup` ON `PhanBoNhapKho` (`maKho`, `trangThai`);
CREATE INDEX `idx_PhanBoXuatKho_lookup` ON `PhanBoXuatKho` (`maKho`, `trangThai`);
CREATE INDEX `idx_ChiTietKHSX_lookup` ON `ChiTietKHSX` (`maX`, `maKHSX`);

-- 6 roles (thanh vien demo co the doi ten hiển thi qua giao dien).
INSERT IGNORE INTO `VaiTro` (`maVT`,`tenVT`,`moTa`,`trangThai`) VALUES
 ('GD', 'Giám đốc', 'Vai trò Giám đốc', 'HOAT_DONG'),
 ('NVDPK', 'Nhân viên điều phối kho', 'Vai trò Nhân viên điều phối kho', 'HOAT_DONG'),
 ('NVQLK', 'Nhân viên quản lý kho', 'Vai trò Nhân viên quản lý kho', 'HOAT_DONG'),
 ('QC', 'Nhân viên kiểm định chất lượng', 'Vai trò Nhân viên kiểm định chất lượng', 'HOAT_DONG'),
 ('QUAN_DOC', 'Quản đốc xưởng sản xuất', 'Vai trò Quản đốc xưởng sản xuất', 'HOAT_DONG'),
 ('ADMIN', 'Quản trị hệ thống', 'Vai trò Quản trị hệ thống', 'HOAT_DONG');


-- =============================================================
-- 7 VIEWS THEO TAI LIEU THIET KE
-- =============================================================
CREATE OR REPLACE VIEW `vw_TonKhoHienTai` AS
SELECT vt.maKho, t.maVTK, t.maLo, l.maMH, t.slTon, l.hsd
FROM TonKho t JOIN ViTriKho vt ON vt.maVTK=t.maVTK
 JOIN LoHang l ON l.maLo=t.maLo;

CREATE OR REPLACE VIEW `vw_LichSuNhapKho` AS
SELECT p.maPN, p.ngayNhap, p.maKho, l.maMH, c.maLo, c.slNhap,
       c.maVTK, p.loaiNhap, p.trangThai, p.maTKLap, p.maNCC
FROM ChiTietPhieuNhap c JOIN PhieuNhapKho p ON p.maPN=c.maPN
 JOIN LoHang l ON l.maLo=c.maLo
WHERE p.trangThai='DA_XAC_NHAN';

CREATE OR REPLACE VIEW `vw_LichSuXuatKho` AS
SELECT p.maPX, p.ngayXuat, p.maKho, l.maMH, c.maLo, c.slXuat,
       c.maVTK, p.loaiXuat, p.trangThai, p.maTKLap, p.maDH
FROM ChiTietPhieuXuat c JOIN PhieuXuatKho p ON p.maPX=c.maPX
 JOIN LoHang l ON l.maLo=c.maLo
WHERE p.trangThai='DA_XAC_NHAN';

CREATE OR REPLACE VIEW `vw_BienDongNhapXuatTon` AS
SELECT p.ngayNhap AS ngayPhatSinh, p.maKho AS maKho, l.maMH, c.maLo, c.maVTK,
       'NHAP' AS loaiBienDong, c.slNhap AS slBienDong
FROM PhieuNhapKho p JOIN ChiTietPhieuNhap c ON c.maPN=p.maPN
 JOIN LoHang l ON l.maLo=c.maLo WHERE p.trangThai='DA_XAC_NHAN'
UNION ALL
SELECT p.ngayXuat, p.maKho, l.maMH, c.maLo, c.maVTK,
       'XUAT', -c.slXuat
FROM PhieuXuatKho p JOIN ChiTietPhieuXuat c ON c.maPX=p.maPX
 JOIN LoHang l ON l.maLo=c.maLo WHERE p.trangThai='DA_XAC_NHAN'
UNION ALL
SELECT dc.tgXL, kk.maKho, l.maMH, c.maLo, c.maVTK,
       'DIEU_CHINH', c.slLech
FROM PhieuDieuChinhTon dc JOIN PhieuKiemKe kk ON kk.maPKK=dc.maPKK
 JOIN ChiTietKiemKe c ON c.maPKK=kk.maPKK
 JOIN LoHang l ON l.maLo=c.maLo
WHERE dc.trangThai='DA_PHE_DUYET' AND dc.tgXL IS NOT NULL AND c.slLech<>0;

CREATE OR REPLACE VIEW `vw_TienDoSanXuatGhiNhan` AS
SELECT k.maKHSX, c.maCTKHSX, c.maX, c.maMH, c.slSX,
       COALESCE(q.slDaHT,0) AS slDaHT,
       c.slSX-COALESCE(q.slDaHT,0) AS slConLai,
       CASE WHEN c.slSX>0 AND COALESCE(q.slDaHT,0)<=c.slSX
            THEN ROUND(COALESCE(q.slDaHT,0)/c.slSX*100,2)
            ELSE NULL END AS tienDo
FROM ChiTietKHSX c JOIN KeHoachSX k ON k.maKHSX=c.maKHSX
LEFT JOIN (
 SELECT p.maCTKHSX, SUM(y.slYC) AS slDaHT
 FROM PhieuYCNhapKho p JOIN ChiTietYCNhap y ON y.maPYCN=p.maPYCN
 WHERE p.loaiNhap='NHAP_THANH_PHAM'
  AND p.trangThai IN ('CHO_KIEM_DINH','CHO_DIEU_PHOI','DA_DIEU_PHOI','KHONG_CO_HANG_DAT','DA_NHAP_KHO')
 GROUP BY p.maCTKHSX
) q ON q.maCTKHSX=c.maCTKHSX;

CREATE OR REPLACE VIEW `vw_CanhBaoTonThap` AS
SELECT km.maKho, km.maMH,
       (COALESCE(t.slTonVatLy,0)-COALESCE(p.slChoXuat,0)) AS slTonKhaDung,
       m.slTonToiThieu, 'TON_THAP' AS trangThaiCanhBao
FROM KhoMatHang km JOIN MatHang m ON m.maMH=km.maMH
 LEFT JOIN (
   SELECT vt.maKho, l.maMH, SUM(t.slTon) slTonVatLy
   FROM TonKho t JOIN ViTriKho vt ON vt.maVTK=t.maVTK
      JOIN LoHang l ON l.maLo=t.maLo
   GROUP BY vt.maKho, l.maMH
 ) t ON t.maKho=km.maKho AND t.maMH=km.maMH
 LEFT JOIN (
   SELECT pb.maKho, y.maMH, SUM(pb.slDieuPhoi-pb.slDaXuat) AS slChoXuat
   FROM PhanBoXuatKho pb JOIN ChiTietYCXuat y ON y.maCTYX=pb.maCTYX
   WHERE pb.trangThai='DA_DIEU_PHOI'
   GROUP BY pb.maKho, y.maMH
 ) p ON p.maKho=km.maKho AND p.maMH=km.maMH
WHERE m.slTonToiThieu>0
  AND (COALESCE(t.slTonVatLy,0)-COALESCE(p.slChoXuat,0))<m.slTonToiThieu;

-- Moc canh bao 30 ngay la gia tri DEMO de mac dinh (UC chua quy dinh so ngay).
-- Co the doi 30 thanh nguong do nhom quyet dinh khi code giao dien.
CREATE OR REPLACE VIEW `vw_LoSapHetHan` AS
SELECT vt.maKho, t.maLo, l.maMH, l.hsd,
       DATEDIFF(l.hsd,CURRENT_DATE) AS soNgayConHan,
       SUM(t.slTon) AS slTon
FROM TonKho t JOIN ViTriKho vt ON vt.maVTK=t.maVTK
 JOIN LoHang l ON l.maLo=t.maLo
WHERE l.hsd IS NOT NULL AND l.hsd BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE,INTERVAL 30 DAY)
GROUP BY vt.maKho, t.maLo, l.maMH, l.hsd
HAVING SUM(t.slTon)>0;


-- =============================================================
-- 4 FUNCTIONS: PHUC VU TINH TOAN, KHONG THAY THE KIEM TRA NGHIEP VU
-- =============================================================
DELIMITER $$

DROP FUNCTION IF EXISTS `fn_TonKhaDung`$$
CREATE FUNCTION `fn_TonKhaDung`(p_maKho VARCHAR(20), p_maMH VARCHAR(20), p_maKHSX VARCHAR(20))
RETURNS DECIMAL(18,3)
READS SQL DATA
BEGIN
    DECLARE v_ton DECIMAL(18,3) DEFAULT 0;
    DECLARE v_choXuat DECIMAL(18,3) DEFAULT 0;
    SELECT COALESCE(SUM(t.slTon),0) INTO v_ton
    FROM TonKho t JOIN ViTriKho vt ON vt.maVTK=t.maVTK
         JOIN LoHang l ON l.maLo=t.maLo
    WHERE vt.maKho=p_maKho AND l.maMH=p_maMH
      AND (p_maKHSX IS NULL OR l.maKHSX=p_maKHSX);
    SELECT COALESCE(SUM(pb.slDieuPhoi-pb.slDaXuat),0) INTO v_choXuat
    FROM PhanBoXuatKho pb JOIN ChiTietYCXuat c ON c.maCTYX=pb.maCTYX
    WHERE pb.maKho=p_maKho AND c.maMH=p_maMH
      AND pb.trangThai='DA_DIEU_PHOI'
      AND (p_maKHSX IS NULL OR pb.maKHSX=p_maKHSX);
    RETURN v_ton-v_choXuat;
END$$

DROP FUNCTION IF EXISTS `fn_TonTaiThoiDiem`$$
CREATE FUNCTION `fn_TonTaiThoiDiem`(p_maKho VARCHAR(20), p_maMH VARCHAR(20), p_thoiDiem DATETIME)
RETURNS DECIMAL(18,3)
READS SQL DATA
BEGIN
    DECLARE v_hienTai DECIMAL(18,3) DEFAULT 0;
    DECLARE v_bienDongSau DECIMAL(18,3) DEFAULT 0;
    IF p_thoiDiem > CURRENT_TIMESTAMP THEN RETURN NULL; END IF;
    SELECT COALESCE(SUM(t.slTon),0) INTO v_hienTai
    FROM TonKho t JOIN LoHang l ON l.maLo=t.maLo
         JOIN ViTriKho vt ON vt.maVTK=t.maVTK
    WHERE vt.maKho=p_maKho AND l.maMH=p_maMH;
    SELECT COALESCE(SUM(b.slBienDong),0) INTO v_bienDongSau
    FROM vw_BienDongNhapXuatTon b
    WHERE b.maKho=p_maKho AND b.maMH=p_maMH
      AND b.ngayPhatSinh>p_thoiDiem;
    -- Chi dung gia tri nay khi lich su va so du mo dau duoc ghi nhan day du.
    RETURN v_hienTai-v_bienDongSau;
END$$

DROP FUNCTION IF EXISTS `fn_TyLeTienDoSX`$$
CREATE FUNCTION `fn_TyLeTienDoSX`(p_maCTKHSX VARCHAR(20))
RETURNS DECIMAL(5,2)
READS SQL DATA
BEGIN
    DECLARE v_slSX DECIMAL(18,3) DEFAULT NULL;
    DECLARE v_slHT DECIMAL(18,3) DEFAULT 0;
    SELECT slSX INTO v_slSX FROM ChiTietKHSX WHERE maCTKHSX=p_maCTKHSX LIMIT 1;
    IF v_slSX IS NULL OR v_slSX<=0 THEN RETURN NULL; END IF;
    SELECT COALESCE(SUM(c.slYC),0) INTO v_slHT
    FROM ChiTietYCNhap c JOIN PhieuYCNhapKho p ON p.maPYCN=c.maPYCN
    WHERE p.maCTKHSX=p_maCTKHSX AND p.loaiNhap='NHAP_THANH_PHAM'
      AND p.trangThai IN ('CHO_KIEM_DINH','CHO_DIEU_PHOI','DA_DIEU_PHOI','KHONG_CO_HANG_DAT','DA_NHAP_KHO');
    IF v_slHT > v_slSX THEN RETURN NULL; END IF;
    RETURN ROUND(v_slHT/v_slSX*100,2);
END$$

DROP FUNCTION IF EXISTS `fn_SoNgayConHan`$$
CREATE FUNCTION `fn_SoNgayConHan`(p_maLo VARCHAR(20), p_ngayXem DATE)
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_hsd DATE DEFAULT NULL;
    SELECT hsd INTO v_hsd FROM LoHang WHERE maLo=p_maLo LIMIT 1;
    IF v_hsd IS NULL THEN RETURN NULL; END IF;
    RETURN DATEDIFF(v_hsd,COALESCE(p_ngayXem,CURRENT_DATE));
END$$
DELIMITER ;


-- =============================================================
-- 6 PROCEDURES PHAT SINH GHI SO TON (CHUA IMPLEMENT)
-- =============================================================
-- sp_PhanBoNhapKho
-- sp_PhanBoXuatKho
-- sp_XacNhanNhapKho
-- sp_XacNhanXuatKho
-- sp_PheDuyetDieuChinhTon
-- sp_GhiNhanQCThanhPham
--
-- CANH BAO: 6 procedure chua duoc tao. Day la chu dinh co y de
-- tranh nhap/xuat/dieu chinh TonKho sai nghiep vu hoac khong nguyen tu.
-- Khi lap trinh PHP phai cai dat transaction, lock dong ton kho,
-- doi soat phan bo, phan quyen kho/xuong va xu ly rollback cho tung procedure.
-- KHONG cap nhat TonKho trong code PHP bang nhung cau UPDATE don le.
--
-- Thu nghiem sau import:
-- SELECT COUNT(*) FROM information_schema.tables
--  WHERE table_schema='alphaone' AND table_type='BASE TABLE';
-- SELECT COUNT(*) FROM information_schema.views WHERE table_schema='alphaone';
-- SELECT * FROM VaiTro;
-- SELECT * FROM vw_TonKhoHienTai LIMIT 10;
-- SELECT * FROM vw_TienDoSanXuatGhiNhan LIMIT 10;

