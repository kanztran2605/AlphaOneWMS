# Nghiệm thu M2 ngày 25/10/2026

**BLOCKED dữ liệu**, không còn bị chặn bởi patch hoặc PHP zip/gd.

- Backup trước patch/fixture: `C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m2-nghiem-thu-20261025\alphaone-before-m2-acceptance.sql`, 76.729 byte; SHA-256 `82FC16C0C3DD890140B9B4190192D007A3F4067894C82BC4367A5732C51AF8C4`.
- Đã chạy `SQL/patches/03_m2_kehoachsx_nguoi_xu_ly.sql` với cờ `@M2_APPLY_SCHEMA=1`: chỉ schema KeHoachSX thay đổi; thêm maTKXL nullable, FK TaiKhoan.maTK, UPDATE CASCADE/DELETE RESTRICT. Giữ 41 bảng.
- Đã chạy `SQL/seeds/04_seed_m2_doc_fixture.php --apply --backup=FILE`: 32 dòng mới; lần hai 0 dòng. INSERT prepared statements; không UPDATE/DELETE dữ liệu có sẵn.
- Dữ liệu tạo: 8 MatHang (SP01 + NL001/NL013/NL016/NL021–NL024), 1 SanPham, 7 NguyenLieu, 1 XuongSanPham XG01–SP01, 1 khách DEV, 3 đơn/3 chi tiết, 4 KHSX/4 chi tiết.
- Tên/thuộc tính mặt hàng và xưởng từ Kho - Xưởng.docx (SHA-256 nguồn `5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869`). Số lượng/ngày đơn và KHSX chỉ là fixture DEV. Tài liệu không cung cấp hệ số slCan; không suy ra định mức từ mô tả linh kiện.
- Các KHSX fixture được seed có nhãn thiếu định mức để kiểm thử từ chối/chặn duyệt; không phải bằng chứng import Excel hợp lệ đã thành công.

## Kết quả XAMPP

- Sửa lỗi mKeHoachSX: phải lấy mysqli_stmt_affected_rows trước khi đóng statement; đọc affected_rows từ connection sau đóng trả -1 và từng gây rollback nhầm.
- Đã kiểm tra COMMIT thật hai lần từ chối: DEV_M2_TC_GD → TU_CHOI, người giamdoc lúc 17:03:14; DEV_M2_TC_ADMIN → TU_CHOI, người admin lúc 17:03:16 (25/10/2026). Có lý do, maTKXL, tgXL trong MySQL.
- Bộ `tests/m2_nghiem_thu.php` chạy cuối đạt 62 kiểm tra: GD/Admin vào trang; bốn vai trò còn lại bị chặn GET/POST; CSRF; tải mẫu .xlsx thật; upload sai định dạng/cột/ngày/số lượng/đơn/sản phẩm/xưởng; mã KHSX trùng có link mở bản cũ; không lưu một phần file lỗi; chống xử lý lại; chặn thiếu định mức và rollback validation; hiển thị kết quả cho NVDPK/Quản đốc.
- Trong toàn bộ test, hash dữ liệu TonKho, DinhMucNL, DonBoSungNL, ChiTietBoSungNL không đổi (đều 0 dòng). Kế hoạch DEV_M2_NODM và DEV_M2_TC_USER vẫn CHO_DUYET, chưa có người/thời gian xử lý.
- Đã quan sát rollback sau UPDATE trong lần phát hiện lỗi affected_rows; sau sửa, hai COMMIT thật đã thành công. Chưa chứng minh rollback sau INSERT chi tiết nhập Excel/đơn bổ sung vì thiếu định mức hợp lệ để đi tới nhánh đó.
- PHP lint đạt các file thay đổi: Model/mKeHoachSX.php, SQL/seeds/04_seed_m2_doc_fixture.php, tests/m2_nghiem_thu.php.

## Dữ liệu còn thiếu và cách thử

Cần bảng định mức được xác nhận gồm maMHSP, maMHNL, slCan và đơn vị/quy đổi, nhất là mực. Cần nguồn nhập/tồn hợp lệ; không bơm TonKho trực tiếp. Chưa nghiệm thu import lưu thành công, duyệt đủ/thiếu, tạo đơn bổ sung, rollback sau INSERT hoặc request đồng thời. Không áp dụng patch phiếu nhập hay triển khai M3–M7.

Đăng nhập giamdoc tại `http://localhost/AlphaOneWMS/index.php?page=duyet_ke_hoach`:

1. Bấm Tải mẫu Excel; nhập SP01/XG01/DEV_M2_DH_XLSX, một mã KHSX mới, ngày hợp lệ và slSX=10: cấu trúc hợp lệ nhưng hiện phải báo thiếu định mức, chưa lưu.
2. Mở DEV_M2_TC_USER, nhập lý do và Từ chối để thử lưu thật. Đây là fixture để người dùng tự thử; sau khi từ chối không được xử lý lại.
3. Mở DEV_M2_TC_GD để xem người/thời gian/lý do đã lưu; mở DEV_M2_NODM để thấy cảnh báo thiếu định mức và Duyệt bị vô hiệu hóa.

