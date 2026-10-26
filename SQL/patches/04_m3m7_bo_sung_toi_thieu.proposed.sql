-- ĐỀ XUẤT cần duyệt, chỉ dành DB DEV M3–M7. Không đổi số lượng 41 bảng.
-- LoHang lưu khai báo/dự kiến, không phải giao dịch nhập hay tồn kho thực tế.
-- QC lưu JSON bền vững gồm nhóm lỗi, tiêu chí, người/thời gian; version chống ghi đè nháp.
SET @tp_allowed = DATABASE()='alphaone_dev_m3m7_20261025' AND COALESCE(@TP_APPROVED,0)=1;
SET @tp_sql=IF(@tp_allowed AND NOT EXISTS(SELECT 1 FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lohang' AND COLUMN_NAME='ngayKhaiBao'),
 'ALTER TABLE LoHang ADD COLUMN ngayKhaiBao DATE NULL, ADD COLUMN slDuKien DECIMAL(18,3) NULL, ADD COLUMN maKhoDuKien VARCHAR(20) NULL,
 ADD CONSTRAINT ck_LoHang_slDuKien CHECK(slDuKien IS NULL OR slDuKien>0),
 ADD CONSTRAINT fk_LoHang_maKhoDuKien FOREIGN KEY(maKhoDuKien) REFERENCES Kho(maKho) ON UPDATE CASCADE ON DELETE RESTRICT',
 'SELECT ''Không thay đổi LoHang'' AS ketQua');
PREPARE tp_stmt FROM @tp_sql; EXECUTE tp_stmt; DEALLOCATE PREPARE tp_stmt;
SET @tp_sql=IF(@tp_allowed AND NOT EXISTS(SELECT 1 FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='phieuycnhapkho' AND COLUMN_NAME='qcDuLieu'),
 'ALTER TABLE PhieuYCNhapKho ADD COLUMN qcDuLieu LONGTEXT NULL, ADD COLUMN qcPhienBan INT NOT NULL DEFAULT 0,
 ADD CONSTRAINT ck_PYCN_qcJson CHECK(qcDuLieu IS NULL OR JSON_VALID(qcDuLieu)), ADD CONSTRAINT ck_PYCN_qcVersion CHECK(qcPhienBan>=0)',
 'SELECT ''Không thay đổi dữ liệu QC'' AS ketQua');
PREPARE tp_stmt FROM @tp_sql; EXECUTE tp_stmt; DEALLOCATE PREPARE tp_stmt;
