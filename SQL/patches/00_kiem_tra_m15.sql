-- M1.5: CHỈ ĐỌC. Không seed, không sửa schema.
SELECT DATABASE() AS database_name,VERSION() AS server_version,@@foreign_key_checks AS fk_checks;
SELECT COUNT(*) AS base_tables FROM information_schema.TABLES
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE';
SELECT maVT,tenVT,trangThai FROM VaiTro ORDER BY maVT;
-- Số dòng chính xác từng bảng, không in dữ liệu cá nhân/mật khẩu.
SELECT 'VaiTro' AS table_name,COUNT(*) AS row_count FROM `VaiTro`
UNION ALL
SELECT 'TaiKhoan' AS table_name,COUNT(*) AS row_count FROM `TaiKhoan`
UNION ALL
SELECT 'KhachHang' AS table_name,COUNT(*) AS row_count FROM `KhachHang`
UNION ALL
SELECT 'DonHang' AS table_name,COUNT(*) AS row_count FROM `DonHang`
UNION ALL
SELECT 'ChiTietDH' AS table_name,COUNT(*) AS row_count FROM `ChiTietDH`
UNION ALL
SELECT 'KeHoachSX' AS table_name,COUNT(*) AS row_count FROM `KeHoachSX`
UNION ALL
SELECT 'ChiTietKHSX' AS table_name,COUNT(*) AS row_count FROM `ChiTietKHSX`
UNION ALL
SELECT 'Xuong' AS table_name,COUNT(*) AS row_count FROM `Xuong`
UNION ALL
SELECT 'MatHang' AS table_name,COUNT(*) AS row_count FROM `MatHang`
UNION ALL
SELECT 'NguyenLieu' AS table_name,COUNT(*) AS row_count FROM `NguyenLieu`
UNION ALL
SELECT 'SanPham' AS table_name,COUNT(*) AS row_count FROM `SanPham`
UNION ALL
SELECT 'DinhMucNL' AS table_name,COUNT(*) AS row_count FROM `DinhMucNL`
UNION ALL
SELECT 'NhaCungCap' AS table_name,COUNT(*) AS row_count FROM `NhaCungCap`
UNION ALL
SELECT 'DonBoSungNL' AS table_name,COUNT(*) AS row_count FROM `DonBoSungNL`
UNION ALL
SELECT 'ChiTietBoSungNL' AS table_name,COUNT(*) AS row_count FROM `ChiTietBoSungNL`
UNION ALL
SELECT 'LoHang' AS table_name,COUNT(*) AS row_count FROM `LoHang`
UNION ALL
SELECT 'TonKho' AS table_name,COUNT(*) AS row_count FROM `TonKho`
UNION ALL
SELECT 'Kho' AS table_name,COUNT(*) AS row_count FROM `Kho`
UNION ALL
SELECT 'ViTriKho' AS table_name,COUNT(*) AS row_count FROM `ViTriKho`
UNION ALL
SELECT 'PhieuYCNhapKho' AS table_name,COUNT(*) AS row_count FROM `PhieuYCNhapKho`
UNION ALL
SELECT 'ChiTietYCNhap' AS table_name,COUNT(*) AS row_count FROM `ChiTietYCNhap`
UNION ALL
SELECT 'PhieuNhapKho' AS table_name,COUNT(*) AS row_count FROM `PhieuNhapKho`
UNION ALL
SELECT 'ChiTietPhieuNhap' AS table_name,COUNT(*) AS row_count FROM `ChiTietPhieuNhap`
UNION ALL
SELECT 'PhieuYCXuatKho' AS table_name,COUNT(*) AS row_count FROM `PhieuYCXuatKho`
UNION ALL
SELECT 'ChiTietYCXuat' AS table_name,COUNT(*) AS row_count FROM `ChiTietYCXuat`
UNION ALL
SELECT 'PhieuXuatKho' AS table_name,COUNT(*) AS row_count FROM `PhieuXuatKho`
UNION ALL
SELECT 'ChiTietPhieuXuat' AS table_name,COUNT(*) AS row_count FROM `ChiTietPhieuXuat`
UNION ALL
SELECT 'HangLoi' AS table_name,COUNT(*) AS row_count FROM `HangLoi`
UNION ALL
SELECT 'PhieuXuLyHangLoi' AS table_name,COUNT(*) AS row_count FROM `PhieuXuLyHangLoi`
UNION ALL
SELECT 'DotKiemKe' AS table_name,COUNT(*) AS row_count FROM `DotKiemKe`
UNION ALL
SELECT 'PhieuKiemKe' AS table_name,COUNT(*) AS row_count FROM `PhieuKiemKe`
UNION ALL
SELECT 'ChiTietKiemKe' AS table_name,COUNT(*) AS row_count FROM `ChiTietKiemKe`
UNION ALL
SELECT 'PhieuDieuChinhTon' AS table_name,COUNT(*) AS row_count FROM `PhieuDieuChinhTon`
UNION ALL
SELECT 'PhanCongKho' AS table_name,COUNT(*) AS row_count FROM `PhanCongKho`
UNION ALL
SELECT 'PhanCongXuong' AS table_name,COUNT(*) AS row_count FROM `PhanCongXuong`
UNION ALL
SELECT 'XuongSanPham' AS table_name,COUNT(*) AS row_count FROM `XuongSanPham`
UNION ALL
SELECT 'CungCapNguyenLieu' AS table_name,COUNT(*) AS row_count FROM `CungCapNguyenLieu`
UNION ALL
SELECT 'KhoMatHang' AS table_name,COUNT(*) AS row_count FROM `KhoMatHang`
UNION ALL
SELECT 'PhanBoNhapKho' AS table_name,COUNT(*) AS row_count FROM `PhanBoNhapKho`
UNION ALL
SELECT 'PhanBoXuatKho' AS table_name,COUNT(*) AS row_count FROM `PhanBoXuatKho`
UNION ALL
SELECT 'PhanCongKiemKe' AS table_name,COUNT(*) AS row_count FROM `PhanCongKiemKe`;
SELECT TABLE_NAME,COLUMN_NAME,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND
 ((LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME IN ('maPYCN','maPYCNguon')) OR
  (LOWER(TABLE_NAME)='chitietphieunhap' AND COLUMN_NAME IN ('maCTPN','maPN','maPBN')));
SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME
 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE()
 AND LOWER(TABLE_NAME) IN ('phieuycnhapkho','chitietphieunhap') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX;
SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,
 k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE
 FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
 ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
 WHERE k.CONSTRAINT_SCHEMA=DATABASE() AND (LOWER(k.TABLE_NAME) IN ('phieuycnhapkho','chitietphieunhap')
 OR LOWER(k.REFERENCED_TABLE_NAME) IN ('phieuycnhapkho','chitietphieunhap'))
 ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION;
-- Phải trả 0 nhóm trùng trước khi đổi sang PK đơn. Không tự gộp/xóa/đổi mã.
SELECT maPYCN,COUNT(*) AS duplicate_count FROM PhieuYCNhapKho GROUP BY maPYCN HAVING COUNT(*)>1;
SELECT maCTPN,COUNT(*) AS duplicate_count FROM ChiTietPhieuNhap GROUP BY maCTPN HAVING COUNT(*)>1;
-- Từng FK liên quan phải có orphan_count = 0.
SELECT 'fk_ChiTietPhieuNhap_maHL' AS fk,COUNT(*) AS orphan_count FROM `chitietphieunhap` c LEFT JOIN `hangloi` p ON c.`maHL`=p.`maHL` WHERE c.`maHL` IS NOT NULL AND p.`maHL` IS NULL
UNION ALL
SELECT 'fk_ChiTietPhieuNhap_maLo' AS fk,COUNT(*) AS orphan_count FROM `chitietphieunhap` c LEFT JOIN `lohang` p ON c.`maLo`=p.`maLo` WHERE c.`maLo` IS NOT NULL AND p.`maLo` IS NULL
UNION ALL
SELECT 'fk_ChiTietPhieuNhap_maPBN' AS fk,COUNT(*) AS orphan_count FROM `chitietphieunhap` c LEFT JOIN `phanbonhapkho` p ON c.`maPBN`=p.`maPBN` WHERE c.`maPBN` IS NOT NULL AND p.`maPBN` IS NULL
UNION ALL
SELECT 'fk_ChiTietPhieuNhap_maPN' AS fk,COUNT(*) AS orphan_count FROM `chitietphieunhap` c LEFT JOIN `phieunhapkho` p ON c.`maPN`=p.`maPN` WHERE c.`maPN` IS NOT NULL AND p.`maPN` IS NULL
UNION ALL
SELECT 'fk_ChiTietPhieuNhap_maVTK' AS fk,COUNT(*) AS orphan_count FROM `chitietphieunhap` c LEFT JOIN `vitrikho` p ON c.`maVTK`=p.`maVTK` WHERE c.`maVTK` IS NOT NULL AND p.`maVTK` IS NULL
UNION ALL
SELECT 'fk_ChiTietYCNhap_maPYCN' AS fk,COUNT(*) AS orphan_count FROM `chitietycnhap` c LEFT JOIN `phieuycnhapkho` p ON c.`maPYCN`=p.`maPYCN` WHERE c.`maPYCN` IS NOT NULL AND p.`maPYCN` IS NULL
UNION ALL
SELECT 'fk_PhanBoNhapKho_maPYCN' AS fk,COUNT(*) AS orphan_count FROM `phanbonhapkho` c LEFT JOIN `phieuycnhapkho` p ON c.`maPYCN`=p.`maPYCN` WHERE c.`maPYCN` IS NOT NULL AND p.`maPYCN` IS NULL
UNION ALL
SELECT 'fk_PhieuNhapKho_maPYCN' AS fk,COUNT(*) AS orphan_count FROM `phieunhapkho` c LEFT JOIN `phieuycnhapkho` p ON c.`maPYCN`=p.`maPYCN` WHERE c.`maPYCN` IS NOT NULL AND p.`maPYCN` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maCTKHSX' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `chitietkhsx` p ON c.`maCTKHSX`=p.`maCTKHSX` WHERE c.`maCTKHSX` IS NOT NULL AND p.`maCTKHSX` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maDBS' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `donbosungnl` p ON c.`maDBS`=p.`maDBS` WHERE c.`maDBS` IS NOT NULL AND p.`maDBS` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maNCC' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `nhacungcap` p ON c.`maNCC`=p.`maNCC` WHERE c.`maNCC` IS NOT NULL AND p.`maNCC` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maPYCNguon' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `phieuycnhapkho` p ON c.`maPYCNguon`=p.`maPYCN` WHERE c.`maPYCNguon` IS NOT NULL AND p.`maPYCN` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maTKLap' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `taikhoan` p ON c.`maTKLap`=p.`maTK` WHERE c.`maTKLap` IS NOT NULL AND p.`maTK` IS NULL
UNION ALL
SELECT 'fk_PhieuYCNhapKho_maTKQC' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `taikhoan` p ON c.`maTKQC`=p.`maTK` WHERE c.`maTKQC` IS NOT NULL AND p.`maTK` IS NULL;
