ALPHA ONE WMS — MÃ NGUỒN CHÍNH
Cập nhật: 15/11/2026

1. TRẠNG THÁI HIỆN TẠI

- Thư mục vận hành và phát triển: C:\xampp\htdocs\AlphaOneWMS
- URL: http://localhost/AlphaOneWMS/index.php
- Database: alphaone trên MySQL/MariaDB XAMPP cổng 3306
- Cấu trúc CSDL hiện hành: 41 bảng, 7 view
- Navigation hiện hành: 23 chức năng theo config/NAVIGATION_RBAC.csv
- Schema hiện hành đã được nghiệm thu; không chạy lại các migration cũ
- Mã nguồn: PHP MVC thuần đã chuyển đổi theo phong cách PreviewMVC
- Session: C:\xampp\tmp
- Cookie: ALPHAONEWMSSESSID, phạm vi /AlphaOneWMS/

AlphaOneWMS là mã nguồn chính duy nhất được tiếp tục phát triển. AlphaOneWMS_MVC chỉ còn là bản tham khảo, không phải nơi bắt buộc đồng bộ thay đổi.

Không sử dụng website/database DEMO, staging, RELEASE hoặc test cũ. Không tự tạo thêm website hay database để kiểm thử.

2. CẤU TRÚC MÃ NGUỒN

- index.php: khởi tạo Session, kiểm tra đăng nhập/quyền, điều hướng page/action.
- Controller/: nhận GET/POST, kiểm tra quyền và CSRF, gọi Model, chọn View/redirect.
- Model/: truy vấn mysqli, kiểm tra nghiệp vụ, transaction và rollback.
- View/: HTML/PHP hiển thị dữ liệu và biểu mẫu.
- Model/mKetnoi.php: nơi duy nhất khai báo thông số kết nối MySQL localhost:3306, database alphaone.
- config.php: chỉ chứa cấu hình vận hành và giao diện.
- config/: RBAC, tiêu chí QC và cấu hình tên hiển thị; Apache chặn truy cập trực tiếp.
- style/, image/: giao diện và tài nguyên.
- Schema SQL và các patch lịch sử đã được chuyển khỏi mã nguồn chạy và lưu tại
  D:\AlphaOneWMS_Final_Archive_20261114\SQL_Archive_20261114.

Prompt, fixture, script kiểm thử và báo cáo phát triển trung gian đã được lưu ngoài XAMPP tại
D:\AlphaOneWMS_Final_Archive_20261114\cleanup_do_an_20261114 rồi loại khỏi mã nguồn làm việc.

3. NGUYÊN TẮC PHÁT TRIỂN

Quy trình một mã nguồn:

Đọc UC -> xác định Controller/Model/View -> sửa trực tiếp file liên quan -> kiểm tra -> báo kết quả.

- Chỉ sửa mã nguồn tại C:\xampp\htdocs\AlphaOneWMS.
- Giữ PHP thuần, mysqli và cách viết đơn giản theo PreviewMVC.
- Controller gọi Model trực tiếp; Model xử lý SQL; View hiển thị HTML/PHP.
- Không tạo Service, Repository, Router framework hoặc tầng trừu tượng không cần thiết.
- Dữ liệu người dùng phải qua prepared statement; đầu ra phải escape bằng htmlspecialchars.
- Giữ Session, CSRF, phân quyền; mọi thao tác ghi dùng POST và kiểm tra quyền tại server.
- Ghi nhiều bảng phải dùng transaction/rollback; giữ kiểm tra tồn, trạng thái và chống xử lý trùng.
- Ưu tiên Git để theo dõi thay đổi mã nguồn.
- Không tự tạo website hoặc database thử nghiệm.
- Không reset, seed, xóa chứng từ, migration hoặc khôi phục database nếu chưa được phê duyệt.
- Không tự thay đổi dữ liệu hoặc schema alphaone khi chưa được phê duyệt.

4. CHÍNH SÁCH GHI VÀ KIỂM THỬ

Model/mKetnoi.php kết nối tới alphaone. Model/mChinhSachGhiNghiepVu.php chỉ cho phép ghi khi cờ cho_phep_ghi_nghiep_vu trong config.php bật và tên database thực tế từ kết nối đúng alphaone.

AlphaOneWMS chính không phải môi trường cho kiểm thử phá dữ liệu. Kiểm tra thông thường chỉ đọc. Nếu một bài thử cần database cách ly hoặc có thể làm hỏng dữ liệu thì phải báo BLOCKED; không tự tạo database mới.

Trước thay đổi nghiệp vụ ghi hoặc thao tác có rủi ro:

- xác định rõ bảng và dữ liệu bị tác động;
- tạo backup phù hợp;
- xác nhận phạm vi kiểm tra;
- không chạy script lịch sử trỏ vào alphaone.

5. KHỞI ĐỘNG VÀ KIỂM TRA CƠ BẢN

1. Khởi động Apache và MySQL trong XAMPP.
2. Mở http://localhost/AlphaOneWMS/index.php?page=login
3. Kiểm tra kết nối thực tế là database alphaone, cổng 3306.
4. Kiểm tra đăng nhập/đăng xuất, Session, CSRF và Navigation theo vai trò.
5. Chạy kiểm tra cú pháp PHP cho file vừa sửa, ví dụ:
   C:\xampp\php\php.exe -l duong_dan_file.php

Không ghi tài khoản hoặc mật khẩu môi trường vào tài liệu này.

6. TÀI LIỆU THAM KHẢO

Use Case, thiết kế CSDL, PreviewMVC và các báo cáo đồ án đã được lưu nguyên vẹn tại:

D:\AlphaOneWMS_Final_Archive_20261114\docs_20261114\docs

AGENTS.md trước khi xóa cũng được lưu tại kho `docs_20261114`. Mã runtime không phụ thuộc kho tài liệu này.

Không sửa logic nhập/xuất, QC, KHSX, điều phối, kiểm kê hoặc phân quyền nếu yêu cầu hiện tại không liên quan trực tiếp.
