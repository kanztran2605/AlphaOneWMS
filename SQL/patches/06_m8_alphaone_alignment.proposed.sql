-- M8: ĐỀ XUẤT cho alphaone, CHƯA được duyệt/CHƯA chạy.
-- Không SOURCE trực tiếp patch 04/05 vì chúng chỉ cho DEV. Patch 03 đã có, bỏ qua.
-- Trước khi chạy: phê duyệt phương án, dừng mọi ghi, backup mới, audit lại dữ liệu/FK.
-- Chỉ áp dụng cho trạng thái đã kiểm tra: ba bảng đích rỗng. Không INSERT/UPDATE/DELETE.
-- MariaDB DDL implicit COMMIT: chạy tuần tự KHÔNG --force, dừng ngay nếu có lỗi.
-- Không đặt sẵn cờ duyệt trong file. Chỉ người vận hành sau chấp thuận mới đặt
-- @M8_MAIN_APPROVED='ALPHAONE_M8_SCHEMA_V1' trên cùng session có DATABASE()='alphaone'.

SET @m8_gate = DATABASE()='alphaone'
 AND COALESCE(@M8_MAIN_APPROVED,'')='ALPHAONE_M8_SCHEMA_V1'
 AND @@foreign_key_checks=1 AND @@check_constraint_checks=1
 AND (SELECT COUNT(*) FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE')=41
 AND (SELECT COUNT(*) FROM PhieuYCNhapKho)=0
 AND (SELECT COUNT(*) FROM ChiTietPhieuNhap)=0
 AND (SELECT COUNT(*) FROM LoHang)=0;

SET @m8_pycn_old = (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN,maPYCNguon';
SET @m8_ctpn_old = (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN,maPN,maPBN';
SET @m8_lo_cols = (SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lohang' AND COLUMN_NAME IN ('ngayKhaiBao','slDuKien','maKhoDuKien'));
SET @m8_qc_cols = (SELECT COUNT(*) FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND COLUMN_NAME IN ('qcDuLieu','qcPhienBan'));
-- Trạng thái thêm cột dở dang phải dừng audit/repair riêng, không tự đoán.
SET @m8_pycn_new = (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND INDEX_NAME='PRIMARY')='maPYCN'
 AND EXISTS(SELECT 1 FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND COLUMN_NAME='maPYCNguon' AND IS_NULLABLE='YES');
SET @m8_ctpn_new = (SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.statistics WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chitietphieunhap' AND INDEX_NAME='PRIMARY')='maCTPN'
 AND EXISTS(SELECT 1 FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='chitietphieunhap' AND COLUMN_NAME='maPBN' AND IS_NULLABLE='YES');
SET @m8_gate = @m8_gate AND @m8_lo_cols IN (0,3) AND @m8_qc_cols IN (0,2)
 AND (@m8_pycn_old OR @m8_pycn_new) AND (@m8_ctpn_old OR @m8_ctpn_new)
 AND EXISTS(SELECT 1 FROM information_schema.referential_constraints WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND CONSTRAINT_NAME='fk_PhieuYCNhapKho_maPYCNguon' AND UPDATE_RULE='CASCADE' AND DELETE_RULE='RESTRICT')
 AND EXISTS(SELECT 1 FROM information_schema.referential_constraints WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='chitietphieunhap' AND CONSTRAINT_NAME='fk_ChiTietPhieuNhap_maPBN' AND UPDATE_RULE='CASCADE' AND DELETE_RULE='RESTRICT');
SELECT @m8_gate AS duoc_phep, @m8_pycn_old AS doi_PK_phieu, @m8_ctpn_old AS doi_PK_chi_tiet;

-- A. Tương đương patch 05: tách DROP/ADD FK cho MariaDB 10.4, giữ nguyên quy tắc FK.
SET @m8_sql=IF(@m8_gate AND @m8_pycn_old,
 'ALTER TABLE PhieuYCNhapKho DROP FOREIGN KEY fk_PhieuYCNhapKho_maPYCNguon',
 'SELECT ''SKIP: không đổi self-FK'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_pycn_old,
 'ALTER TABLE PhieuYCNhapKho DROP PRIMARY KEY, ADD PRIMARY KEY(maPYCN), MODIFY maPYCNguon VARCHAR(20) NULL DEFAULT NULL',
 'SELECT ''SKIP: không đổi PK phiếu'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_pycn_old,
 'ALTER TABLE PhieuYCNhapKho ADD CONSTRAINT fk_PhieuYCNhapKho_maPYCNguon FOREIGN KEY(maPYCNguon) REFERENCES PhieuYCNhapKho(maPYCN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''SKIP: self-FK giữ nguyên'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_ctpn_old,
 'ALTER TABLE ChiTietPhieuNhap DROP FOREIGN KEY fk_ChiTietPhieuNhap_maPBN',
 'SELECT ''SKIP: không đổi FK maPBN'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_ctpn_old,
 'ALTER TABLE ChiTietPhieuNhap DROP PRIMARY KEY, ADD PRIMARY KEY(maCTPN), MODIFY maPBN VARCHAR(20) NULL DEFAULT NULL',
 'SELECT ''SKIP: không đổi PK chi tiết'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_ctpn_old,
 'ALTER TABLE ChiTietPhieuNhap ADD CONSTRAINT fk_ChiTietPhieuNhap_maPBN FOREIGN KEY(maPBN) REFERENCES PhanBoNhapKho(maPBN) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''SKIP: FK maPBN giữ nguyên'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;

-- B. Tương đương patch 04: metadata khai báo lô, không phải số dư tồn hay nhập thực tế.
SET @m8_sql=IF(@m8_gate AND @m8_lo_cols=0,
 'ALTER TABLE LoHang ADD COLUMN ngayKhaiBao DATE NULL, ADD COLUMN slDuKien DECIMAL(18,3) NULL, ADD COLUMN maKhoDuKien VARCHAR(20) NULL,
 ADD CONSTRAINT ck_LoHang_slDuKien CHECK(slDuKien IS NULL OR slDuKien>0),
 ADD CONSTRAINT fk_LoHang_maKhoDuKien FOREIGN KEY(maKhoDuKien) REFERENCES Kho(maKho) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''SKIP: không thêm metadata lô'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;
SET @m8_sql=IF(@m8_gate AND @m8_qc_cols=0,
 'ALTER TABLE PhieuYCNhapKho ADD COLUMN qcDuLieu LONGTEXT NULL, ADD COLUMN qcPhienBan INT NOT NULL DEFAULT 0,
 ADD CONSTRAINT ck_PYCN_qcJson CHECK(qcDuLieu IS NULL OR JSON_VALID(qcDuLieu)), ADD CONSTRAINT ck_PYCN_qcVersion CHECK(qcPhienBan>=0)',
 'SELECT ''SKIP: không thêm cột QC'' AS ketQua');
PREPARE m8_stmt FROM @m8_sql; EXECUTE m8_stmt; DEALLOCATE PREPARE m8_stmt;

-- Sau chạy phải audit lại: 41 bảng, 92 FK không orphan; giữ nguyên dữ liệu/hash 38 bảng khác.
-- Không thêm index uq_m15_pycn_maPYCN dư thừa của DEV: PK(maPYCN) đã bảo đảm UNIQUE.
-- Không chuyển BOM, tiêu chí QC, phân công/vị trí giả định, chứng từ hoặc tồn DEV sang chính.
