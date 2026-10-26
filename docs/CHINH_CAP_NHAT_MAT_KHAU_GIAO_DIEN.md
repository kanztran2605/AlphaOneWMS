# Cập nhật website chính — 26/10/2026

Phạm vi được người dùng duyệt: đổi mật khẩu sáu tài khoản trên `alphaone` sang giá trị người dùng đã chọn; chỉnh bố cục các nút trên website chính như DEMO. Không ghi mật khẩu rõ trong tài liệu/source/SQL.

## Kết quả

- `admin`, `giamdoc`, `dieuphoi`, `quanlykho`, `qc`, `quandoc`: đổi bằng `password_hash()`, xác minh hash và login/logout thật **6/6 PASS**. Tên, vai trò, trạng thái, phân công và các cột khác giữ nguyên.
- Trước UPDATE đã tạo SQL backup đầy đủ bằng mysqldump, kiểm tra SHA256 và đối chiếu dữ liệu không đổi trong cửa sổ backup. UPDATE sáu hash trong transaction; đối chiếu toàn bộ bảng trước COMMIT.
- Kiểm tra 22 trang theo từng vai trò: **132 lượt GET đúng HTTP 200/403**, menu đúng CSV; không lỗi PHP/500. Kiểm tra thêm các form thêm/sửa/phân công Admin và chi tiết KHSX có sẵn, chỉ GET.
- Đã xem trực tiếp trên trình duyệt website chính: đăng nhập mới, Duyệt/Từ chối, form thêm lô và thêm tài khoản. Không gửi form nghiệp vụ.
- Giữ 41 bảng và schema hiện có; chỉ sáu hash trong `TaiKhoan` đổi. Dữ liệu nghiệp vụ, tồn kho, `alphaone_demo` và tất cả database `alphaone*` khác không đổi.
- Controller, Model, `index.php`, `config.php` giữ nguyên. Không bật ghi nghiệp vụ trên database chính, không nạp tiêu chí QC/định mức/tồn giả định.

Backup/audit riêng nằm ngoài htdocs/Git:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\main-password-ui-20261026`

Các file chính: `alphaone-before.sql`, `backup-manifest.json`, `accounts-before.json`, `main-before.json`, `other-databases-before.json`, `result.json`; bản source trước sửa ở `source-before/`. Không chia sẻ SQL backup cùng source; SQL có hash tài khoản và dữ liệu hiện tại.

## Giao diện đã chỉnh

- Duyệt/Từ chối giữ hai khối riêng như DEMO; không đổi trạng thái hoặc kiểm tra định mức.
- Thanh nút cuối form căn phải, chiều cao thống nhất; Hủy/Về danh sách đứng trước thao tác chính. Màn hình hẹp chuyển thành các nút đủ chiều rộng, không tràn ngang.
- Thêm nhóm QC, thêm dòng/kho điều phối và thêm vị trí nhập nằm trong vùng công cụ riêng, tách khỏi nút gửi/xác nhận.
- Xem trước và xác nhận điều phối/nhập kho có thanh nút cuối khung; bộ lọc báo cáo có hàng nút riêng.
- Tách Hủy, Lưu nháp, Hoàn tất QC theo thứ tự rõ ràng; giữ nguyên `formaction`, POST, CSRF, xác nhận trình duyệt và JS thêm/bỏ dòng.
- CSS có phiên bản theo thời gian sửa để trình duyệt tải bản mới.

Các file đã tạo/sửa:

1. `SQL/maintenance/10_doi_mat_khau_chinh.php` — công cụ CLI giới hạn chính xác `alphaone`, nhận JSON mật khẩu qua stdin, backup, transaction và kiểm tra HTTP. Không có mật khẩu cứng. Mỗi lần bảo trì phải dùng thư mục backup riêng mới.
2. `style/style.css`, `style/responsive.css` — bố cục nút chung và responsive.
3. `View/header.php` — phiên bản CSS responsive; giữ phiên bản CSS chính đã có.
4. `View/baoCao/baoCaoNhapXuatTon.php`.
5. `View/loHang/quanLyLoHang.php`.
6. `View/yeuCau/lapYeuCauNhapThanhPham.php`, `View/yeuCau/chiTietYCNhapTP.php`.
7. `View/dieuPhoi/dieuPhoiYCNhapKho.php`.
8. `View/kho/lapPhieuNhapKho.php`.
9. `View/admin/formTaiKhoan.php`, `View/admin/frmPhanCongKho.php`, `View/admin/frmPhanCongXuong.php`.
10. Tài liệu này.

## Giới hạn kiểm tra

Database chính hiện chưa có phiếu yêu cầu nhập hoặc phần điều phối. Các form chi tiết QC/điều phối/nhập kho đã sửa markup/CSS và kiểm tra cú pháp; chưa kiểm thử trực quan với chứng từ thật hoặc thực hiện giao dịch trên chính. Không tự tạo phiếu để kiểm tra giao diện. Các UC còn là khung M1 vẫn giữ nguyên phạm vi.

Các file PHP thay đổi chạy `C:\xampp\php\php.exe -l <đường dẫn file>` đều PASS. Không chạy lại bộ kiểm thử nghiệp vụ 254 ca.

Việc đổi sáu hash trên chính là thay đổi được duyệt sau M10, nên checksum tài khoản chính khác baseline nghiệm thu M10 cũ là điều được dự kiến. Không sửa các bản backup/baseline lịch sử để che thay đổi; `result.json` của lần này ghi nhận phạm vi thay đổi hợp lệ. Snapshot/reset DEMO không bị sửa.

## Mở kiểm tra

http://localhost/AlphaOneWMS/index.php

Đăng xuất rồi đăng nhập lại bằng tên cũ và mật khẩu mới đã yêu cầu. Nếu còn tab cũ, tải lại trang bằng Ctrl+F5. Không cần khởi động lại Apache/MySQL khi chúng đang chạy.
