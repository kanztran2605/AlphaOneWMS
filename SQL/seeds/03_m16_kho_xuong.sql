-- M1.6: danh mục kho/xưởng chính thức từ docs/reference/Kho - Xưởng.docx.
-- Mặc định script KHÔNG ghi. Runner PHP chỉ đặt @ALPHAONE_M16_APPLY = 1
-- sau khi đã kiểm tra schema thật, tài khoản và file backup.
-- Không UPDATE/DELETE/DDL; chạy lại không tạo bản ghi trùng.

INSERT INTO Kho (maKho, tenKho, loaiKho, diaChi, dienTich, trangThai)
SELECT 'NL01', 'Kho vỏ nhựa', 'NGUYEN_LIEU', NULL, 60.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1
  AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'NL01');
INSERT INTO Kho SELECT 'NL02', 'Kho vỏ kim loại', 'NGUYEN_LIEU', NULL, 60.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'NL02');
INSERT INTO Kho SELECT 'NL03', 'Kho đầu bút', 'NGUYEN_LIEU', NULL, 55.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'NL03');
INSERT INTO Kho SELECT 'NL04', 'Kho linh kiện cơ chế', 'NGUYEN_LIEU', NULL, 55.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'NL04');
INSERT INTO Kho SELECT 'NL05', 'Kho ruột mực', 'NGUYEN_LIEU', NULL, 70.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'NL05');
INSERT INTO Kho SELECT 'TP01', 'Kho bút nhựa bấm', 'THANH_PHAM', NULL, 60.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'TP01');
INSERT INTO Kho SELECT 'TP02', 'Kho bút nhựa đặc biệt', 'THANH_PHAM', NULL, 55.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'TP02');
INSERT INTO Kho SELECT 'TP03', 'Kho bút kim loại tiêu chuẩn', 'THANH_PHAM', NULL, 70.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'TP03');
INSERT INTO Kho SELECT 'TP04', 'Kho bút kim loại đặc biệt', 'THANH_PHAM', NULL, 70.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'TP04');
INSERT INTO Kho SELECT 'TP05', 'Kho bút kim loại Bolt Action', 'THANH_PHAM', NULL, 100.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'TP05');
INSERT INTO Kho SELECT 'KXL01', 'Kho xử lý hàng lỗi', 'HANG_LOI', NULL, 60.00, 'HOAT_DONG'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Kho WHERE maKho = 'KXL01');

INSERT INTO Xuong (maX, tenX, dienTich, congSuat, trangThai, ghiChu)
SELECT 'XG01', 'Xưởng lắp ráp bút nhựa bấm', 125.00, 1250.000, 'HOAT_DONG',
       'DEV chọn trong khoảng tài liệu; sản xuất bút nhựa dùng cơ chế bấm lò xo, sản lượng lớn.'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1
  AND NOT EXISTS (SELECT 1 FROM Xuong WHERE maX = 'XG01');
INSERT INTO Xuong SELECT 'XG02', 'Xưởng lắp ráp bút nhựa đặc biệt', 100.00, 850.000, 'HOAT_DONG',
       'DEV chọn trong khoảng tài liệu; sản xuất bút nhựa có kiểu dáng, loại mực và cơ chế đặc biệt.'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Xuong WHERE maX = 'XG02');
INSERT INTO Xuong SELECT 'XG03', 'Xưởng lắp ráp bút kim loại tiêu chuẩn', 150.00, 1000.000, 'HOAT_DONG',
       'DEV chọn trong khoảng tài liệu; cần khu vực và dụng cụ phù hợp với linh kiện kim loại.'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Xuong WHERE maX = 'XG03');
INSERT INTO Xuong SELECT 'XG04', 'Xưởng lắp ráp bút kim loại đặc biệt', 100.00, 550.000, 'HOAT_DONG',
       'DEV chọn trong khoảng tài liệu; kiểm soát ngoại quan và tránh trầy xước.'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Xuong WHERE maX = 'XG04');
INSERT INTO Xuong SELECT 'XG05', 'Xưởng lắp ráp bút kim loại Bolt Action', 100.00, 550.000, 'HOAT_DONG',
       'DEV chọn trong khoảng tài liệu; kiểm tra chuyển động và độ hoàn thiện cơ chế Bolt Action.'
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1 AND NOT EXISTS (SELECT 1 FROM Xuong WHERE maX = 'XG05');

-- Chỉ NVQLK phụ trách TP01; không gán kho cho NVDPK vì schema/UC không bắt buộc.
INSERT INTO PhanCongKho (maTK, maKho)
SELECT t.maTK, 'TP01' FROM TaiKhoan t JOIN VaiTro v ON v.maVT = t.maVT
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1
  AND t.tenDN = 'quanlykho' AND t.maVT = 'NVQLK'
  AND t.trangThai = 'HOAT_DONG' AND v.trangThai = 'HOAT_DONG'
  AND NOT EXISTS (SELECT 1 FROM PhanCongKho p WHERE p.maTK = t.maTK AND p.maKho = 'TP01');

INSERT INTO PhanCongXuong (maTK, maX)
SELECT t.maTK, 'XG01' FROM TaiKhoan t JOIN VaiTro v ON v.maVT = t.maVT
WHERE COALESCE(@ALPHAONE_M16_APPLY, 0) = 1
  AND t.tenDN = 'quandoc' AND t.maVT = 'QUAN_DOC'
  AND t.trangThai = 'HOAT_DONG' AND v.trangThai = 'HOAT_DONG'
  AND NOT EXISTS (SELECT 1 FROM PhanCongXuong p WHERE p.maTK = t.maTK AND p.maX = 'XG01');

