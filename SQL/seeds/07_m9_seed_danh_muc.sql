-- M9: danh mục xác nhận từ Kho - Xưởng.docx, không có BOM/tồn/tiêu chí QC/vị trí giả định.

-- CHỈ chạy qua 07_m9_seed_danh_muc.php; runner kiểm tra schema/xung đột và transaction.

-- Đích DEV cố định. Không bao giờ ghi alphaone kể cả khi bật cờ. Không UPDATE/DELETE/DDL.

-- Bản ghi mới tạm NGUNG_KINH_DOANH; trạng thái/ghi chú bản ghi cũ giữ nguyên.

-- Nguồn SHA256: 5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869

-- JSON SHA256: 6149915c336bcc7fd26dc227f1bdbe0c587a84c7ac79da5b9cbf25ce1aaa023e

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP01','Bút thân tròn trơn nhựa – Đầu bi tiêu chuẩn – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP01');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP02','Bút thân tròn trơn kim loại – Đầu bi tiêu chuẩn – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP02');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP03','Bút thân có gờ cao su nhựa – Đầu bi kim – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP03');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP04','Thân trong suốt nhựa – Đầu bi tiêu chuẩn – Gel','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP04');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP05','Bút thân tròn trơn kim loại – Đầu roller – Nước','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP05');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP06','Bút thân có gờ cao su kim loại – Đầu roller – Nước','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP06');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP07','Bút thân lục giác nhựa – Đầu bi tiêu chuẩn – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP07');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP08','Thân gân dọc nhựa – Đầu bi kim – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP08');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP09','Bút thân lục giác kim loại – Đầu bi tiêu chuẩn – Gel','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP09');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP10','Bút thân côn/thon kim loại – Đầu bi kim – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP10');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP11','Bút thân nhiều đoạn/2 tầng kim loại – Đầu bi tiêu chuẩn – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP11');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP12','Bút thân gân dọc/vân sọc kim loại – Đầu roller – Nước','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP12');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP13','Thân lục giác nhựa trong suốt – Đầu bi kim – Gel','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP13');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP14','Bút thân côn/thon kim loại – Đầu roller – Nước','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP14');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'SP15','Bút thân tròn trơn kim loại – Đầu bi kim – Dầu','Bút','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='SP15');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL001','Vỏ thân tròn trơn nhựa','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL001');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL002','Vỏ thân có gờ cao su nhựa','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL002');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL003','Vỏ thân trong suốt nhựa','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL003');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL004','Vỏ thân lục giác nhựa','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL004');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL005','Vỏ thân gân dọc nhựa','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL005');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL006','Vỏ thân lục giác nhựa trong suốt','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL006');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL007','Vỏ thân tròn trơn kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL007');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL008','Vỏ thân có gờ cao su kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL008');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL009','Vỏ thân lục giác kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL009');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL010','Vỏ thân côn/thon kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL010');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL011','Vỏ thân nhiều đoạn/2 tầng kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL011');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL012','Vỏ thân gân dọc/vân sọc kim loại','Vỏ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL012');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL013','Đầu bi tiêu chuẩn','Cái','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL013');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL014','Đầu bi kim','Cái','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL014');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL015','Đầu roller','Cái','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL015');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL016','Cơ chế bấm lò xo','Bộ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL016');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL017','Cơ chế xoay','Bộ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL017');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL018','Cơ chế trượt','Bộ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL018');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL019','Cơ chế nắp đậy','Bộ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL019');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL020','Cơ chế Bolt Action','Bộ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL020');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL021','Mực dầu – Tím','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL021');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL022','Mực dầu – Xanh','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL022');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL023','Mực dầu – Đen','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL023');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL024','Mực dầu – Đỏ','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL024');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL025','Mực gel – Tím','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL025');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL026','Mực gel – Xanh','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL026');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL027','Mực gel – Đen','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL027');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL028','Mực gel – Đỏ','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL028');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL029','Mực nước – Tím','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL029');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL030','Mực nước – Xanh','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL030');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL031','Mực nước – Đen','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL031');

INSERT INTO `MatHang` (`maMH`,`tenMH`,`dvt`,`moTa`,`trangThai`)
SELECT 'NL032','Mực nước – Đỏ','Chai/lọ','M9 danh mục theo Kho - Xưởng.docx. Tạm ngừng để chờ duyệt kích hoạt. Ngưỡng tồn tối thiểu dùng mặc định schema 0, chưa xác nhận chính sách.','NGUNG_KINH_DOANH'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `MatHang` WHERE `maMH`='NL032');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP01','Thân tròn trơn nhựa','Đầu bi tiêu chuẩn','Dầu','Bấm lò xo','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP01');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP02','Thân tròn trơn kim loại','Đầu bi tiêu chuẩn','Dầu','Xoay','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP02');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP03','Thân có gờ cao su nhựa','Đầu bi kim','Dầu','Bấm lò xo','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP03');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP04','Thân trong suốt nhựa','Đầu bi tiêu chuẩn','Gel','Trượt','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP04');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP05','Thân tròn trơn kim loại','Đầu roller','Nước','Nắp đậy','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP05');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP06','Thân có gờ cao su kim loại','Đầu roller','Nước','Nắp đậy','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP06');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP07','Thân lục giác nhựa','Đầu bi tiêu chuẩn','Dầu','Bấm lò xo','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP07');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP08','Thân gân dọc nhựa','Đầu bi kim','Dầu','Trượt','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP08');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP09','Thân lục giác kim loại','Đầu bi tiêu chuẩn','Gel','Xoay','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP09');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP10','Thân côn/thon kim loại','Đầu bi kim','Dầu','Bolt Action','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP10');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP11','Thân nhiều đoạn/2 tầng kim loại','Đầu bi tiêu chuẩn','Dầu','Bolt Action','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP11');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP12','Thân gân dọc/vân sọc kim loại','Đầu roller','Nước','Xoay','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP12');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP13','Thân lục giác nhựa trong suốt','Đầu bi kim','Gel','Nắp đậy','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP13');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP14','Thân côn/thon kim loại','Đầu roller','Nước','Nắp đậy','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP14');

INSERT INTO `SanPham` (`maMH`,`kieuVo`,`loaiDau`,`loaiMuc`,`coChe`,`loaiRuot`,`mau`)
SELECT 'SP15','Thân tròn trơn kim loại','Đầu bi kim','Dầu','Bolt Action','Ruột rời thay được','Tím/Xanh/Đen/Đỏ'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `SanPham` WHERE `maMH`='SP15');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL001'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL001');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL002'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL002');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL003'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL003');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL004'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL004');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL005'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL005');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL006'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL006');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL007'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL007');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL008'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL008');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL009'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL009');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL010'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL010');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL011'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL011');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL012'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL012');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL013'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL013');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL014'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL014');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL015'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL015');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL016'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL016');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL017'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL017');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL018'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL018');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL019'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL019');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL020'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL020');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL021'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL021');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL022'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL022');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL023'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL023');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL024'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL024');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL025'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL025');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL026'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL026');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL027'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL027');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL028'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL028');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL029'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL029');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL030'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL030');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL031'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL031');

INSERT INTO `NguyenLieu` (`maMH`)
SELECT 'NL032'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `NguyenLieu` WHERE `maMH`='NL032');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL001'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL001');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL002'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL002');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL003'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL003');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL004'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL004');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL005'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL005');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL01','NL006'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL01' AND `maMH`='NL006');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL007'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL007');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL008'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL008');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL009'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL009');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL010'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL010');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL011'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL011');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL02','NL012'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL02' AND `maMH`='NL012');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL03','NL013'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL03' AND `maMH`='NL013');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL03','NL014'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL03' AND `maMH`='NL014');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL03','NL015'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL03' AND `maMH`='NL015');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL04','NL016'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL04' AND `maMH`='NL016');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL04','NL017'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL04' AND `maMH`='NL017');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL04','NL018'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL04' AND `maMH`='NL018');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL04','NL019'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL04' AND `maMH`='NL019');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL04','NL020'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL04' AND `maMH`='NL020');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL021'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL021');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL022'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL022');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL023'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL023');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL024'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL024');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL025'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL025');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL026'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL026');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL027'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL027');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL028'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL028');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL029'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL029');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL030'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL030');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL031'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL031');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'NL05','NL032'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='NL05' AND `maMH`='NL032');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP01','SP01'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP01' AND `maMH`='SP01');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP01','SP03'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP01' AND `maMH`='SP03');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP01','SP07'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP01' AND `maMH`='SP07');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP02','SP04'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP02' AND `maMH`='SP04');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP02','SP08'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP02' AND `maMH`='SP08');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP02','SP13'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP02' AND `maMH`='SP13');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP03','SP02'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP03' AND `maMH`='SP02');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP03','SP05'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP03' AND `maMH`='SP05');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP03','SP06'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP03' AND `maMH`='SP06');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP04','SP09'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP04' AND `maMH`='SP09');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP04','SP12'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP04' AND `maMH`='SP12');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP04','SP14'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP04' AND `maMH`='SP14');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP05','SP10'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP05' AND `maMH`='SP10');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP05','SP11'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP05' AND `maMH`='SP11');

INSERT INTO `KhoMatHang` (`maKho`,`maMH`)
SELECT 'TP05','SP15'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `KhoMatHang` WHERE `maKho`='TP05' AND `maMH`='SP15');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG01','SP01'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG01' AND `maMH`='SP01');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG01','SP03'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG01' AND `maMH`='SP03');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG01','SP07'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG01' AND `maMH`='SP07');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG02','SP04'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG02' AND `maMH`='SP04');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG02','SP08'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG02' AND `maMH`='SP08');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG02','SP13'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG02' AND `maMH`='SP13');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG03','SP02'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG03' AND `maMH`='SP02');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG03','SP05'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG03' AND `maMH`='SP05');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG03','SP06'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG03' AND `maMH`='SP06');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG04','SP09'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG04' AND `maMH`='SP09');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG04','SP12'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG04' AND `maMH`='SP12');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG04','SP14'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG04' AND `maMH`='SP14');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG05','SP10'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG05' AND `maMH`='SP10');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG05','SP11'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG05' AND `maMH`='SP11');

INSERT INTO `XuongSanPham` (`maX`,`maMH`)
SELECT 'XG05','SP15'
WHERE DATABASE()='alphaone_dev_m9_catalog_20261025' AND COALESCE(@M9_SEED_ALLOWED,0)=1
 AND NOT EXISTS(SELECT 1 FROM `XuongSanPham` WHERE `maX`='XG05' AND `maMH`='SP15');
