-- M2: KeHoachSX cần lưu người duyệt/người từ chối theo UC chính thức.
-- Giữ nguyên 41 bảng; không sửa SQL/alphaone.sql; chạy lại không tạo trùng.
-- Phải backup alphaone và kiểm tra schema thật trước khi chạy.
-- Đã được duyệt và chạy trên localhost 25/10/2026; vẫn cần SET @M2_APPLY_SCHEMA=1 khi áp dụng.

SET @m2_has_column = (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'kehoachsx' AND column_name = 'maTKXL'
);
SET @m2_sql = IF(
    COALESCE(@M2_APPLY_SCHEMA,0)=1 AND DATABASE()='alphaone' AND @m2_has_column = 0,
    'ALTER TABLE `KeHoachSX` ADD COLUMN `maTKXL` VARCHAR(20) NULL AFTER `maDH`',
    'SELECT ''M2: không thay cột (chưa bật cờ hoặc đã tồn tại)'' AS ketQua'
);
PREPARE m2_stmt FROM @m2_sql;
EXECUTE m2_stmt;
DEALLOCATE PREPARE m2_stmt;

SET @m2_has_fk = (
    SELECT COUNT(*) FROM information_schema.key_column_usage
    WHERE table_schema = DATABASE() AND table_name = 'kehoachsx'
      AND column_name = 'maTKXL' AND referenced_table_name = 'taikhoan'
      AND referenced_column_name = 'maTK'
);
SET @m2_sql = IF(
    COALESCE(@M2_APPLY_SCHEMA,0)=1 AND DATABASE()='alphaone' AND @m2_has_fk = 0,
    'ALTER TABLE `KeHoachSX` ADD CONSTRAINT `fk_KeHoachSX_maTKXL` FOREIGN KEY (`maTKXL`) REFERENCES `TaiKhoan` (`maTK`) ON UPDATE CASCADE ON DELETE RESTRICT',
    'SELECT ''M2: không thay FK (chưa bật cờ hoặc đã tồn tại)'' AS ketQua'
);
PREPARE m2_stmt FROM @m2_sql;
EXECUTE m2_stmt;
DEALLOCATE PREPARE m2_stmt;

SELECT column_name, column_type, is_nullable, column_key
FROM information_schema.columns
WHERE table_schema = DATABASE() AND table_name = 'kehoachsx' AND column_name = 'maTKXL';

