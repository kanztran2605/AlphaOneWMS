-- ĐẢO CẤU TRÚC CÓ ĐIỀU KIỆN; không dùng nếu đã có NULL hợp lệ sau migration.
-- Chỉ cân nhắc trên DEV sau duyệt và backup mới. Không UPDATE NULL thành mã rỗng/mã giả.
-- Cần SET @ALPHAONE_M15_APPROVED='PK_NULLABLE_V1_ROLLBACK' trong cùng connection.
-- Không có biến duyệt hoặc có NULL: chỉ SELECT, không ALTER.
SET @m15_duplicates = (SELECT COUNT(*) FROM
 (SELECT maPYCN FROM PhieuYCNhapKho GROUP BY maPYCN HAVING COUNT(*)>1) a)
 + (SELECT COUNT(*) FROM
 (SELECT maCTPN FROM ChiTietPhieuNhap GROUP BY maCTPN HAVING COUNT(*)>1) b);
SET @m15_orphans = (SELECT COALESCE(SUM(orphan_count),0) FROM (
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
SELECT 'fk_PhieuYCNhapKho_maTKQC' AS fk,COUNT(*) AS orphan_count FROM `phieuycnhapkho` c LEFT JOIN `taikhoan` p ON c.`maTKQC`=p.`maTK` WHERE c.`maTKQC` IS NOT NULL AND p.`maTK` IS NULL
) o);
SET @m15_fk_count = (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA=DATABASE() AND (LOWER(TABLE_NAME) IN ('phieuycnhapkho','chitietphieunhap')
 OR LOWER(REFERENCED_TABLE_NAME) IN ('phieuycnhapkho','chitietphieunhap')));
SET @m15_fk_match = (SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE k
 JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA
 AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME
 WHERE k.CONSTRAINT_SCHEMA=DATABASE() AND (
(LOWER(k.TABLE_NAME)='chitietphieunhap' AND k.CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maHL' AND k.COLUMN_NAME='maHL' AND LOWER(k.REFERENCED_TABLE_NAME)='hangloi' AND k.REFERENCED_COLUMN_NAME='maHL' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='chitietphieunhap' AND k.CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maLo' AND k.COLUMN_NAME='maLo' AND LOWER(k.REFERENCED_TABLE_NAME)='lohang' AND k.REFERENCED_COLUMN_NAME='maLo' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='chitietphieunhap' AND k.CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maPBN' AND k.COLUMN_NAME='maPBN' AND LOWER(k.REFERENCED_TABLE_NAME)='phanbonhapkho' AND k.REFERENCED_COLUMN_NAME='maPBN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='chitietphieunhap' AND k.CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maPN' AND k.COLUMN_NAME='maPN' AND LOWER(k.REFERENCED_TABLE_NAME)='phieunhapkho' AND k.REFERENCED_COLUMN_NAME='maPN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='chitietphieunhap' AND k.CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maVTK' AND k.COLUMN_NAME='maVTK' AND LOWER(k.REFERENCED_TABLE_NAME)='vitrikho' AND k.REFERENCED_COLUMN_NAME='maVTK' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='chitietycnhap' AND k.CONSTRAINT_NAME='fk_ChiTietYCNhap_maPYCN' AND k.COLUMN_NAME='maPYCN' AND LOWER(k.REFERENCED_TABLE_NAME)='phieuycnhapkho' AND k.REFERENCED_COLUMN_NAME='maPYCN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phanbonhapkho' AND k.CONSTRAINT_NAME='fk_PhanBoNhapKho_maPYCN' AND k.COLUMN_NAME='maPYCN' AND LOWER(k.REFERENCED_TABLE_NAME)='phieuycnhapkho' AND k.REFERENCED_COLUMN_NAME='maPYCN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieunhapkho' AND k.CONSTRAINT_NAME='fk_PhieuNhapKho_maPYCN' AND k.COLUMN_NAME='maPYCN' AND LOWER(k.REFERENCED_TABLE_NAME)='phieuycnhapkho' AND k.REFERENCED_COLUMN_NAME='maPYCN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maCTKHSX' AND k.COLUMN_NAME='maCTKHSX' AND LOWER(k.REFERENCED_TABLE_NAME)='chitietkhsx' AND k.REFERENCED_COLUMN_NAME='maCTKHSX' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maDBS' AND k.COLUMN_NAME='maDBS' AND LOWER(k.REFERENCED_TABLE_NAME)='donbosungnl' AND k.REFERENCED_COLUMN_NAME='maDBS' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maNCC' AND k.COLUMN_NAME='maNCC' AND LOWER(k.REFERENCED_TABLE_NAME)='nhacungcap' AND k.REFERENCED_COLUMN_NAME='maNCC' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maPYCNguon' AND k.COLUMN_NAME='maPYCNguon' AND LOWER(k.REFERENCED_TABLE_NAME)='phieuycnhapkho' AND k.REFERENCED_COLUMN_NAME='maPYCN' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maTKLap' AND k.COLUMN_NAME='maTKLap' AND LOWER(k.REFERENCED_TABLE_NAME)='taikhoan' AND k.REFERENCED_COLUMN_NAME='maTK' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')
 OR (LOWER(k.TABLE_NAME)='phieuycnhapkho' AND k.CONSTRAINT_NAME='fk_PhieuYCNhapKho_maTKQC' AND k.COLUMN_NAME='maTKQC' AND LOWER(k.REFERENCED_TABLE_NAME)='taikhoan' AND k.REFERENCED_COLUMN_NAME='maTK' AND r.UPDATE_RULE='CASCADE' AND r.DELETE_RULE='RESTRICT')));
SET @m15_safe = COALESCE(@ALPHAONE_M15_APPROVED,'')='PK_NULLABLE_V1_ROLLBACK'
 AND DATABASE()=COALESCE(@ALPHAONE_M15_TARGET_DB,'alphaone') AND @@foreign_key_checks=1 AND @@check_constraint_checks=1
 AND @m15_duplicates=0 AND @m15_orphans=0 AND @m15_fk_count=14 AND @m15_fk_match=14
 AND (SELECT COUNT(*) FROM PhieuYCNhapKho WHERE maPYCNguon IS NULL)=0
 AND (SELECT COUNT(*) FROM ChiTietPhieuNhap WHERE maPBN IS NULL)=0;

SET @m15_ddl = IF(@m15_safe AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN' AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND COLUMN_NAME='maPBN')='YES',
 'ALTER TABLE ChiTietPhieuNhap
 DROP FOREIGN KEY fk_ChiTietPhieuNhap_maPBN,
 DROP PRIMARY KEY, ADD PRIMARY KEY (maCTPN,maPN,maPBN),
 MODIFY COLUMN maPBN VARCHAR(20) NOT NULL,
 ADD CONSTRAINT fk_ChiTietPhieuNhap_maPBN FOREIGN KEY (maPBN)
 REFERENCES PhanBoNhapKho(maPBN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''KHONG_THUC_HIEN: dao PK ChiTietPhieuNhap (chua duyet, da dung hoac preflight khong dat)'' AS ket_qua');
PREPARE m15_stmt FROM @m15_ddl;
EXECUTE m15_stmt;
DEALLOCATE PREPARE m15_stmt;

SET @m15_ddl = IF(@m15_safe AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon')='YES' AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN,maPN,maPBN' AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='uq_m15_pycn_maPYCN' AND COLUMN_NAME='maPYCN' AND NON_UNIQUE=0 AND SEQ_IN_INDEX=1)=1 AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='uq_m15_pycn_maPYCN')=1,
 'ALTER TABLE PhieuYCNhapKho
 DROP FOREIGN KEY fk_PhieuYCNhapKho_maPYCNguon,
 DROP PRIMARY KEY, ADD PRIMARY KEY (maPYCN,maPYCNguon),
 MODIFY COLUMN maPYCNguon VARCHAR(20) NOT NULL,
 ADD CONSTRAINT fk_PhieuYCNhapKho_maPYCNguon FOREIGN KEY (maPYCNguon)
 REFERENCES PhieuYCNhapKho(maPYCN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''KHONG_THUC_HIEN: dao PK PhieuYCNhapKho (chua duyet, da dung hoac preflight khong dat)'' AS ket_qua');
PREPARE m15_stmt FROM @m15_ddl;
EXECUTE m15_stmt;
DEALLOCATE PREPARE m15_stmt;

-- Giữ index uq_m15_pycn_maPYCN để không mất đích tham chiếu FK.
-- Vì vậy đây không phải khôi phục schema byte-for-byte. Cách khôi phục chuẩn là restore backup vào DB copy rỗng được duyệt.
SELECT 'Phai doi chieu lai PK/nullability/FK va backup; khong tu dong coi rollback thanh cong' AS ket_qua;
