-- CHỈ LÀ PHƯƠNG ÁN ROLLBACK, KHÔNG TỰ CHẠY.
-- Chỉ dùng sau khi đã xác nhận không cần dữ liệu người xử lý M2.
-- ALTER TABLE `KeHoachSX` DROP FOREIGN KEY `fk_KeHoachSX_maTKXL`;
-- ALTER TABLE `KeHoachSX` DROP COLUMN `maTKXL`;
SELECT 'Chỉ là đề xuất; cần duyệt và sao lưu dữ liệu người xử lý trước rollback.' AS ketQua;

