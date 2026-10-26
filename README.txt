ALPHA ONE WMS — PHP MVC THEO PREVIEWMVC
Cập nhật: 26/10/2026

PHIÊN BẢN HIỆN TẠI
- Đã áp dụng code refactor từ AlphaOneWMS_Simple lên bản chính, PASS staging
  và kiểm tra sau triển khai. Xem docs/CHUAN_HOA_PREVIEWMVC_CHINH.md.
- Có code M2–M7: duyệt/import KHSX, thêm lô, yêu cầu nhập, QC nháp/hoàn tất,
  điều phối và nhập thành phẩm từng phần. Nghiệp vụ đã PASS trên DEV/Simple.
- Database alphaone CHƯA MỞ GHI M2–M7; chỉ xem dữ liệu và giao diện.
- Model/mChinhSachGhiNghiepVu.php khóa alphaone kể cả bật nhầm cờ cấu hình.
- Schema chính giữ 41 bảng, 92 FK, 63 CHECK. Không chép fixture DEMO sang chính.
- Website: http://localhost/AlphaOneWMS/index.php
- Session ngoài webroot: C:/xampp/alphaone-sessions/main; cookie /AlphaOneWMS/.
- Có 20 tài khoản thuộc 6 vai trò, xem docs/TAI_KHOAN_BAN_CHINH.csv.
- Quản lý tài khoản vẫn giữ hàng rào chưa bật ghi M1; báo cáo tổng hợp N-X-T
  và các UC placeholder không được triển khai thêm trong đợt refactor.

KHI CLONE CODE
- Chạy composer install để cài đúng phụ thuộc composer.lock; không commit
  vendor đầy đủ, chỉ giữ vendor/.htaccess.
- Bật các extension PHP cần thiết, gồm mysqli, mbstring, bcmath, zip và gd.
- Tạo thư mục Session ngoài webroot và cấp quyền ghi cho Apache.
- config.php dùng biến môi trường cho thông tin kết nối, không chứa mật khẩu
  đăng nhập ứng dụng. Không đưa credentials, backup, snapshot, Session vào Git.
- demo/site là bản sao sinh cục bộ, không commit lên repository.
- Không chạy hàng loạt patch/seed/test ghi. Các script theo mốc có thể dùng
  đường dẫn/DB/API cục bộ trước refactor; đọc báo cáo tương ứng trước khi chạy.

GHI CHÚ LỊCH SỬ M1/M2 (KHÔNG PHẢI TRẠNG THÁI HIỆN TẠI)
Nội dung dưới đây được giữ để đối chiếu các mốc trước ngày chuẩn hóa.

M2: đã chạy patch maTKXL, seed fixture DEV và kiểm tra từ chối lưu thật.
62 kiểm tra XAMPP đạt; tải mẫu/upload .xlsx đã hoạt động.
Còn BLOCKED định mức xác nhận và tồn/chứng từ hợp lệ cho duyệt đủ/thiếu.
Xem kết quả mới nhất: docs/M2_NGHIEM_THU.md.
URL M2: http://localhost/AlphaOneWMS/index.php?page=duyet_ke_hoach

PHP thuần MVC nhập môn + mysqli, không framework.
Dự án: C:\xampp\htdocs\AlphaOneWMS
Website: http://localhost/AlphaOneWMS/index.php?page=login

Đã tạo và đăng nhập/đăng xuất thật thành công 6 tài khoản:
- admin: ADMIN, vào bao_cao_nxt, 22 UC.
- giamdoc: GD, vào bao_cao_nxt, 6 UC.
- dieuphoi: NVDPK, vào trang_chu, 8 UC.
- quanlykho: NVQLK, vào trang_chu, 5 UC.
- qc: QC, vào trang_chu, 3 UC.
- quandoc: QUAN_DOC, vào trang_chu, 4 UC.

Mật khẩu băm bằng password_hash; login dùng password_verify.
Mật khẩu tạm thời được xuất riêng ngoài htdocs/Git, không nằm trong source.
Xem docs/M1_5_KICH_HOAT_TAI_KHOAN.md để biết vị trí file riêng và kết quả kiểm thử.

DB alphaone giữ nguyên cấu trúc 41 bảng; đã backup trước seed.
Seed lần hai thêm 0 dòng, giữ nguyên mật khẩu/hash/ngày tạo.
M1.6 đã seed danh mục chính thức từ docs/reference/Kho - Xưởng.docx:
- 11 kho: NL01–NL05, TP01–TP05, KXL01.
- 5 xưởng: XG01–XG05.
- quanlykho -> TP01; quandoc -> XG01; không gán kho cho dieuphoi.
Seed chạy lần hai thêm 0 dòng. NVQLK/Quản đốc bị chặn khi sửa URL sang kho/xưởng ngoài phân công.
Không tạo lô, tồn kho, đơn hàng, chứng từ hoặc KHSX.

Code M1 hiện có:
- Whitelist 22 UC và menu theo docs/NAVIGATION_RBAC.csv.
- Server kiểm quyền, trạng thái tài khoản/vai trò và phân công kho/xưởng.
- Session/CSRF, cookie HttpOnly/SameSite, prepared statements, escape HTML.
- Layout navy/xanh/cam, logo/favicon/ảnh welcome có sẵn.
- Khung báo cáo N-X-T chỉ GD/ADMIN, chưa tổng hợp số liệu.
- Form Admin tạo/sửa/khóa/phân công vẫn chỉ kiểm tra, chưa lưu theo phạm vi M1 đã chốt.
- Duyệt KHSX M2 đã có code riêng, còn BLOCKED nghiệm thu như ghi ở đầu file.
- Các UC nghiệp vụ khác vẫn là trang nền; chưa triển khai M3–M7.

Cấu hình DB/ảnh: config.php, database alphaone.
Host/user/port/password lấy từ ALPHAONE_DB_HOST, ALPHAONE_DB_USER,
ALPHAONE_DB_PORT, ALPHAONE_DB_PASSWORD; mặc định XAMPP hiện tại là
127.0.0.1:3306, root, mật khẩu DB rỗng.
Không có public self-register hoặc mật khẩu tài khoản ứng dụng cứng trong source.

Lệnh xem kế hoạch seed (chỉ đọc):
C:\xampp\php\php.exe SQL/seeds/01_seed_dev.php --dry-run --accounts-only

Không tự chạy migration trong SQL/patches.
Chi tiết: docs/M1_KIEM_THU.md, docs/M1_5_DE_XUAT_VA_KIEM_THU.md,
docs/M1_5_KICH_HOAT_TAI_KHOAN.md, docs/M1_6_KHO_XUONG_KIEM_THU.md,
docs/M2_DANH_MUC_CHINH_THUC.md.
