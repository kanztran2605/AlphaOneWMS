# Chuẩn hóa phiên bản chính theo PreviewMVC

Ngày 26/10/2026: đã áp dụng code refactor từ AlphaOneWMS_Simple lên bản chính sau khi nghiệm thu staging. Không thay thế hoặc xóa bản Simple.

- Controller M2–M7 gọi Model trực tiếp; bỏ tpTrang, tpRead, tpTx, tpKetNoi và Controller/cTPDungChung.php của bản chính.
- Model thể hiện rõ kết nối, kiểm tra nguồn/quyền/trạng thái/số lượng, khóa dòng, prepared statements, COMMIT/rollback và đóng kết nối. Không lược bỏ logic bảo toàn dữ liệu.
- Không dùng BaseController, framework, Repository/Service/ORM. Giữ cấu trúc index.php, Controller, Model, View.
- Giữ giao diện, CSS, ảnh, logo, Navigation 22 UC, 6 vai trò, tài khoản, SQL/patch/seed và DEMO cục bộ.
- Model/mChinhSachGhiNghiepVu.php chặn ghi M2–M7 trên alphaone, gồm import/duyệt/từ chối M2. Controller cũng từ chối POST rõ ràng; phần xem vẫn hoạt động.
- QC không nhận tiêu chí DEMO_ONLY/DEV_ONLY như tiêu chí chính thức.
- Session ổn định ngoài webroot tại C:/xampp/alphaone-sessions/main; cookie path /AlphaOneWMS/.

Kết quả đợt chuyển code:

- 63 file PHP runtime được cập nhật/tạo; helper Controller cũ được đưa ra khỏi runtime sau khi kiểm tra không còn tham chiếu.
- 73 file PHP kiểm tra cú pháp PASS trên staging và bản chính.
- 293 kiểm tra HTTP staging, 293 kiểm tra HTTP bản chính, 173 kiểm tra HTTP DEMO PASS.
- Sáu vai trò login/logout, Session đổi ID, CSRF, Navigation, quyền trang/phân công kho-xưởng và các trang M2–M7 PASS.
- Chín đường ghi trực tiếp tại Model bị chặn trước DML; không chạy E2E ghi trên database chính.
- Dữ liệu/schema/view của alphaone, alphaone_demo, Simple và ba DEV nguồn không đổi; alphaone giữ 41 bảng, 92 FK, 63 CHECK.

Backup/checksum và bằng chứng chi tiết được giữ cục bộ ngoài webroot/Git, không đưa dữ liệu database hoặc credentials vào repository.

Website chính: http://localhost/AlphaOneWMS/index.php

**ALPHAONEWMS CHÍNH THỨC ĐÃ CHUẨN HÓA CODE THEO PREVIEWMVC – PASS.**
