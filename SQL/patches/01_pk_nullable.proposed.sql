-- ĐỀ XUẤT M1.5, CHƯA ĐƯỢC PHÉP ÁP DỤNG.
-- Chạy backup + 00_kiem_tra_m15.sql, dừng ứng dụng/ghi đồng thời, thử trên bản DEV sau duyệt.
-- Không dùng --force. Không SET FOREIGN_KEY_CHECKS=0, không UPDATE/DELETE dữ liệu.
-- Cần người dùng duyệt trước khi đặt trong CÙNG connection:
-- SET @ALPHAONE_M15_APPROVED='PK_NULLABLE_V1';
-- Bản copy DEV: SET @ALPHAONE_M15_TARGET_DB='alphaone_dev_m15';
-- Không có biến này: mọi nhánh DDL đều được thay bằng SELECT.
-- DDL có implicit commit; ROLLBACK không khôi phục được ALTER TABLE.
SET @m15_allowed = COALESCE(@ALPHAONE_M15_APPROVED,'')='PK_NULLABLE_V1'
 AND DATABASE()=COALESCE(@ALPHAONE_M15_TARGET_DB,'alphaone') AND @@foreign_key_checks=1 AND @@check_constraint_checks=1;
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
SET @m15_safe = @m15_allowed AND @m15_duplicates=0 AND @m15_orphans=0 AND @m15_fk_count=14 AND @m15_fk_match=14;
SELECT @m15_allowed AS approved,@m15_duplicates AS duplicate_groups,@m15_orphans AS orphan_rows,
 @m15_fk_count AS fk_related,@m15_fk_match AS fk_matching;

-- Bước 1: index duy nhất trung gian giữ đích tham chiếu của các FK vào maPYCN.

SET @m15_ddl = IF(@m15_safe AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN,maPYCNguon' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon')='NO' AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='uq_m15_pycn_maPYCN')=0,
 'ALTER TABLE PhieuYCNhapKho ADD UNIQUE KEY uq_m15_pycn_maPYCN (maPYCN)',
 'SELECT ''KHONG_THUC_HIEN: index trung gian (chua duyet, da dung hoac preflight khong dat)'' AS ket_qua');
PREPARE m15_stmt FROM @m15_ddl;
EXECUTE m15_stmt;
DEALLOCATE PREPARE m15_stmt;

-- Bước 2: đổi PK và nullability trong cùng một ALTER, tái tạo self-FK cùng quy tắc.

SET @m15_ddl = IF(@m15_safe AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN,maPYCNguon' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon')='NO' AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='uq_m15_pycn_maPYCN' AND COLUMN_NAME='maPYCN' AND NON_UNIQUE=0 AND SEQ_IN_INDEX=1)=1 AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='uq_m15_pycn_maPYCN')=1,
 'ALTER TABLE PhieuYCNhapKho
 DROP FOREIGN KEY fk_PhieuYCNhapKho_maPYCNguon,
 DROP PRIMARY KEY,
 ADD PRIMARY KEY (maPYCN),
 MODIFY COLUMN maPYCNguon VARCHAR(20) NULL DEFAULT NULL,
 ADD CONSTRAINT fk_PhieuYCNhapKho_maPYCNguon FOREIGN KEY (maPYCNguon)
 REFERENCES PhieuYCNhapKho(maPYCN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''KHONG_THUC_HIEN: PK PhieuYCNhapKho (chua duyet, da dung hoac preflight khong dat)'' AS ket_qua');
PREPARE m15_stmt FROM @m15_ddl;
EXECUTE m15_stmt;
DEALLOCATE PREPARE m15_stmt;

-- Bước 3: chỉ tiếp tục nếu bảng phiếu nguồn đã đúng. Không thay FK maPN/maLo/maVTK/maHL.

SET @m15_ddl = IF(@m15_safe AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon')='YES' AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN,maPN,maPBN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND COLUMN_NAME='maPBN')='NO',
 'ALTER TABLE ChiTietPhieuNhap
 DROP FOREIGN KEY fk_ChiTietPhieuNhap_maPBN,
 DROP PRIMARY KEY,
 ADD PRIMARY KEY (maCTPN),
 MODIFY COLUMN maPBN VARCHAR(20) NULL DEFAULT NULL,
 ADD CONSTRAINT fk_ChiTietPhieuNhap_maPBN FOREIGN KEY (maPBN)
 REFERENCES PhanBoNhapKho(maPBN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''KHONG_THUC_HIEN: PK ChiTietPhieuNhap (chua duyet, da dung hoac preflight khong dat)'' AS ket_qua');
PREPARE m15_stmt FROM @m15_ddl;
EXECUTE m15_stmt;
DEALLOCATE PREPARE m15_stmt;

SELECT IF(@m15_allowed AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon')='YES' AND (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN' AND (SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='chitietphieunhap' AND COLUMN_NAME='maPBN')='YES',
 'DUNG_PK_NULLABLE: can chay lai audit va doi chieu du lieu/FK',
 'CHUA_AP_DUNG_HOAC_CHUA_HOAN_TAT: khong coi la PASS migration') AS ket_qua;
