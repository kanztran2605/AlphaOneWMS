# M2 Duyệt kế hoạch sản xuất

> Ghi chép của lượt triển khai trước. Kết quả nghiệm thu mới nhất tại `docs/M2_NGHIEM_THU.md`: patch đã áp dụng, Apache đã nhận zip/gd, từ chối đã ghi thật; còn BLOCKED định mức và tồn/chứng từ hợp lệ.

Ngày thực hiện: 25/10/2026. Trạng thái: **BLOCKED nghiệm thu nghiệp vụ**, code đã được triển khai nhưng chưa đủ điều kiện kiểm thử lưu/duyệt thành công.

## Đặc tả đã đối chiếu

Chỉ đọc mục “Duyệt kế hoạch sản xuất – Giám đốc” trong bản thực tế `docs/reference/7_ClassModel_AlphaOne.docx` (repository không có bản tên `(1)`). Các nhánh được đối chiếu:

- Basic 1–14: danh sách ưu tiên chờ duyệt; chi tiết đơn hàng/khách hàng/sản phẩm/xưởng/định mức; tính lại nguyên liệu; cập nhật kết quả, người và thời gian; thông báo kết quả trong ứng dụng.
- Alternative 2.1: nhập Excel; 3.1: kế hoạch ngoài CHO_DUYET chỉ xem; 7.1: từ chối bắt buộc lý do, không đọc tồn/tạo đơn bổ sung; 10.1: thiếu nguyên liệu tạo đơn và các chi tiết trong cùng transaction.
- Exception 2.1.1–2.1.4: định dạng/cột/dòng sai và mã trùng; 4.1: trạng thái thay đổi; 9.1: không truy xuất được tồn; 12.1: rollback nếu không lưu được một phần kết quả.

## File thay đổi

- `Controller/cKeHoachSX.php`: điều phối M2; kiểm tra quyền GD/ADMIN, phương thức, CSRF; template/download/upload; thông báo lỗi; redirect sau POST thành công.
- `Model/mKeHoachSX.php`: danh sách/chi tiết, validator Excel, import transaction, duyệt/từ chối transaction, thông báo nội bộ.
- `View/keHoach/duyetKeHoachSX.php`: giao diện danh sách/chi tiết/import/duyệt/từ chối.
- `View/keHoach/xemKeHoachSX.php`: kết quả đã xử lý cho NVDPK/Quản đốc; lọc Quản đốc tại server bằng PhanCongXuong.
- `index.php`: nối route M2 vào Controller, giữ whitelist/menu hiện có.
- `style/style.css`: màu và responsive cho form M2.
- `composer.json`, `composer.lock`: PhpSpreadsheet 5.10.0 và 5 phụ thuộc bắt buộc; không có framework/ORM.
- `.gitignore`, `vendor/.htaccess`: không đưa dependencies vào Git, chặn HTTP vào vendor.
- `SQL/patches/03_m2_kehoachsx_nguoi_xu_ly.sql`: đề xuất riêng, mặc định không ALTER.
- `SQL/patches/03_rollback_m2_kehoachsx_nguoi_xu_ly.proposed.sql`: rollback chỉ ở dạng comment, không tự thực thi.
- `tests/m2_kiem_thu.php`, `tests/.htaccess`: kiểm thử riêng M2 qua CLI.
- Tài liệu này và `README.txt`.

Ngoài repository: đã backup rồi bật `extension=zip`, `extension=gd` trong `C:\xampp\php\php.ini`. CLI đã nhận; Apache chưa nạp lại.

## Quy tắc Excel và giao dịch

Mẫu được tạo bằng PhpSpreadsheet tại `index.php?page=duyet_ke_hoach&action=template`.

- File `.xlsx`, tối đa 5 MB, sheet `KHSX`, tối đa 1000 dòng dữ liệu và 9 cột.
- Bắt buộc: `maKHSX`, `maDH`, `ngayBD`, `ngayHT`, `maMH`, `maX`, `slSX`.
- Tùy chọn: `ghiChuKHSX`, `ghiChuChiTiet`.
- Ngày: `yyyy-mm-dd`, `dd/mm/yyyy` hoặc cell ngày Excel hợp lệ. Không dùng công thức.
- Mã: 1–20 ký tự chữ/số/gạch dưới/gạch ngang, chuẩn hóa chữ hoa. Nhiều dòng cùng maKHSX phải có thông tin đầu kế hoạch thống nhất. Cặp sản phẩm/xưởng không được lặp.
- Số lượng dương, tối đa 3 chữ số thập phân, không vượt DECIMAL(18,3); tổng số lượng kế hoạch chưa từ chối không vượt số lượng đơn hàng.
- Kiểm tra lại đơn hàng/sản phẩm/xưởng/XuongSanPham/định mức ở trong transaction SERIALIZABLE trước khi ghi. File có một dòng sai thì không ghi dòng nào.
- Duyệt khóa kế hoạch FOR UPDATE, kiểm lại nguồn hiện tại và trạng thái CHO_DUYET; kiểm tra quyền/trạng thái người xử lý trong transaction.
- Nhu cầu nguyên liệu dùng DECIMAL trong SQL; cộng nhu cầu toàn kế hoạch rồi làm tròn lên tới 0,001 để không đánh giá thiếu nhu cầu. So sánh/trừ bằng BCMath.
- Tồn khả dụng lấy TonKho của lô còn lưu kho, chưa quá hạn, vị trí/kho nguyên liệu hoạt động; trừ lượng PhanBoXuatKho còn chờ xuất. Không UPDATE TonKho lúc duyệt/từ chối.
- Thiếu: ghi DonBoSungNL CHO_NHAP_NL và từng ChiTietBoSungNL, sau đó CHO_BO_SUNG_NL, người xử lý và NOW() trong một transaction.
- Đủ: SAN_SANG_SX, người xử lý và NOW(). Từ chối: TU_CHOI, lý do, người xử lý và NOW(); không truy vấn tồn hay tạo đơn bổ sung.
- Kế hoạch đã xử lý không cho duyệt/từ chối lại. Thông báo nội bộ được NVDPK/Quản đốc đọc từ kết quả đã commit tại trang xem kế hoạch; không có email/push hoặc bảng thông báo mới.

## Backup và schema

Đã backup database hiện tại trước các request kiểm thử:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m2-20261025\alphaone-before-m2-tests.sql`

- Kích thước 76.729 byte.
- SHA-256 `55CAA46C89B5296F5EDB7942EA37A8C95B226A1FCCAC45B64FCFD76272F06511`.
- **Chưa chạy ALTER/patch/seed M2 trên alphaone.**
- `KeHoachSX` có `tgXL`, `lyDoTC` nhưng chưa có cột người xử lý. Patch đề xuất thêm `maTKXL VARCHAR(20) NULL` + FK tới `TaiKhoan.maTK`; giữ 41 bảng. Cần duyệt thay đổi cấu trúc trước khi áp dụng, backup mới ngay trước khi chạy.
- Code đọc được schema cũ và thông báo rõ; duyệt/từ chối chặn trước ghi nếu thiếu cột. Không nhét người xử lý vào ghiChu.
- `SQL/alphaone.sql` không đổi, SHA-256 `656A8BB36DA577DCD09DC1AFC1873B1F7433B3F9D2772C5E98ED8998E1016433`.
- Không chạm các patch PK/FK của phiếu nhập ở M1.5.

## Kiểm thử đã chạy

```powershell
C:\xampp\php\php.exe -l index.php
C:\xampp\php\php.exe -l Controller/cKeHoachSX.php
C:\xampp\php\php.exe -l Model/mKeHoachSX.php
C:\xampp\php\php.exe -l View/keHoach/duyetKeHoachSX.php
C:\xampp\php\php.exe -l View/keHoach/xemKeHoachSX.php
C:\xampp\php\php.exe -l tests/m2_kiem_thu.php
C:\xampp\php\php.exe tests/m2_kiem_thu.php --db --credentials=FILE_BI_MAT_NGOAI_HTDOCS --output=THU_MUC_TEST_NGOAI_HTDOCS
```

PASS 40 kiểm tra đã thực thi:

- Parser `.xlsx` thật và cột bắt buộc, không dùng CSV thay thế.
- Mã rỗng/quá dài/injection, dòng trùng và khác hoa/thường; ngày đảo/ngày không tồn tại/serial sai định dạng; ngày Excel và dd/mm/yyyy hợp lệ.
- Số 0/âm/sai kiểu/vượt miền/4 số lẻ; công thức và ghi chú quá dài.
- Từ chối thiếu/quá dài lý do.
- Nguồn đơn hàng không tồn tại: không INSERT kế hoạch/chi tiết.
- Thiếu cột người xử lý: các lần duyệt/từ chối được rollback; năm bảng nghiệp vụ ghi vẫn không đổi.
- Danh sách đọc được trước patch.
- HTTP thật: GD/Admin mở được trang M2, GET approve trả 405, POST thiếu CSRF trả 403; QC không vào được M2.
- Website báo thiếu extension zip với HTTP 422 đúng nguyên nhân.
- Composer check-platform-reqs đạt trên PHP CLI sau khi bật zip/gd.

CHƯA XÁC MINH / BLOCKED:

- Apache đang giữ cấu hình trước khi bật zip/gd. Cần Stop/Start Apache trong XAMPP Control Panel. Công cụ điều khiển desktop bị giới hạn vì XAMPP chạy với Windows integrity cao hơn. Template/upload qua Apache chưa được chứng minh hoạt động; parser CLI đã được kiểm.
- Không có DonHang/ChiTietDH/MatHang/SanPham/NguyenLieu/XuongSanPham/DinhMucNL/TonKho cho nghiệp vụ M2. Không tự tạo định mức hoặc tồn giả để nghiệm thu.
- Chưa thử import lưu thành công/nhiều kế hoạch, mã trùng với bản ghi thật, duyệt đủ/thiếu, từ chối lưu thành công, request đồng thời và rollback sau lỗi INSERT chi tiết. Không coi rollback sớm vì thiếu schema là bằng chứng cho rollback giữa các INSERT.
- Chưa kiểm trực quan màn hình có dữ liệu thật; chưa nghiệm thu thông báo kết quả có dữ liệu cho NVDPK/Quản đốc.
- UC có trạng thái Đang sản xuất/Hoàn thành nhưng CHECK gốc chỉ có bốn trạng thái; không tự mở rộng CHECK. KHSX CHO_BO_SUNG_NL không được duyệt lại bằng M2; chuyển sẵn sàng sau nhập nguyên liệu thuộc workflow tiếp theo.

## Điều kiện để nghiệm thu

1. Duyệt patch người xử lý, backup mới rồi áp dụng script riêng bằng cờ @M2_APPLY_SCHEMA=1.
2. Nạp lại Apache và kiểm template/upload `.xlsx`.
3. Cung cấp/duyệt dữ liệu đơn hàng, mặt hàng chính thức, liên kết xưởng, định mức định lượng và chứng từ/tồn hợp lệ. Dùng danh mục M1.6; không tự suy ra định mức từ mô tả kho/xưởng.
4. Chạy các nhánh thành công, lỗi giữa transaction và đồng thời trên dữ liệu DEV được duyệt trước khi chốt PASS.

URL cần mở: `http://localhost/AlphaOneWMS/index.php?page=duyet_ke_hoach` bằng `giamdoc` hoặc `admin`. Chưa triển khai M3.
