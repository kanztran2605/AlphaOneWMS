# M1.5 — Đã kích hoạt sáu tài khoản đăng nhập localhost

Ngày thực hiện: 25/10/2026. Đã seed thật vào database alphaone trên XAMPP localhost sau khi sao lưu thành công. Không chạy migration PK/FK, không đổi cấu trúc 41 bảng, không làm M2.

## Phạm vi và lựa chọn của người dùng

- Tạo đúng sáu tên đăng nhập: admin, giamdoc, dieuphoi, quanlykho, qc, quandoc.
- Trước khi ghi, đã đọc AGENTS.md và biên bản M1/M1.5; SHOW CREATE TABLE của VaiTro, TaiKhoan, PhanCongKho và PhanCongXuong khớp truy vấn hiện có.
- DB ban đầu: MariaDB 10.4.32, 41 bảng, 90 FK, chỉ VaiTro có sáu dòng hoạt động. Không có tài khoản/kho/xưởng/phân công.
- Người dùng đã chọn: **chỉ tạo sáu tài khoản; để phân công trống đến khi có kho/xưởng thật**. Không tạo kho hoặc xưởng DEV.
- Code ứng dụng M1, index.php, Controller/Model/View, CSV và SQL gốc giữ nguyên. Giao diện Admin vẫn chỉ kiểm tra biểu mẫu theo phạm vi M1 đã chốt.

## Sao lưu trước khi ghi

File ngoài webroot/Git:

`C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/alphaone-before-activation.sql`

Đã kiểm tra mysqldump trả mã 0, file không rỗng (71.510 byte), đủ 41 CREATE TABLE; có routines/triggers/events. SHA-256:

`ae3acc4744e23713daa5d685cc54bd50f3efcce9322a26404fb9a5b8ba016357`

Dấu vân tay dữ liệu/schema/FK trước và sau được lưu trong cùng thư mục riêng. Chưa thực hiện restore thử vì không cần tạo/thay cấu trúc trong lượt kích hoạt này.

## Sáu tài khoản và kết quả website thật

Tất cả TaiKhoan.trangThai và VaiTro.trangThai đều HOAT_DONG. Mật khẩu được tạo bằng random_bytes và ghi vào DB bằng password_hash(PASSWORD_DEFAULT); đăng nhập thật đi qua password_verify trong cTaiKhoan.

| Tên đăng nhập | Vai trò | Trang sau login | Số UC trên Navigation | Login / logout |
|---|---|---|---:|---|
| admin | ADMIN | bao_cao_nxt | 22 | PASS / PASS |
| giamdoc | GD | bao_cao_nxt | 6 | PASS / PASS |
| dieuphoi | NVDPK | trang_chu / Welcome | 8 | PASS / PASS |
| quanlykho | NVQLK | trang_chu / Welcome | 5 | PASS / PASS |
| qc | QC | trang_chu / Welcome | 3 | PASS / PASS |
| quandoc | QUAN_DOC | trang_chu / Welcome | 4 | PASS / PASS |

Mật khẩu tạm thời đã được in trong kết quả thực thi cục bộ theo yêu cầu và lưu tại file riêng:

`C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/tai-khoan-tam-thoi-localhost.txt`

File JSON dùng chạy lại seed/kiểm thử:

`C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/credentials-localhost.json`

Không có mật khẩu rõ hoặc hash trong source/Git/tài liệu dự án. Không commit các file riêng này.

## Kiểm chứng thực tế

1. Seed lần đầu dùng --accounts-only: COMMIT thêm 6 dòng TaiKhoan, không ghi bảng khác.
2. Chạy seed lần hai với cùng file bí mật: COMMIT thêm 0 dòng, giữ nguyên 6 tài khoản. Hash mật khẩu, ngày tạo, toàn bộ dữ liệu/schema/FK giống hệt ngay sau lần đầu.
3. HTTP thật qua http://localhost/AlphaOneWMS/index.php, không dùng mock/session giả/backdoor: cả sáu tài khoản login thành công với 303 đúng trang, GET trang mặc định 200, session ID đổi sau login.
4. Đăng xuất POST + CSRF thành công; sau logout URL bảo vệ trở về login. Sai mật khẩu trả 401; CSRF login/logout sai trả 403.
5. So Navigation bằng đúng danh sách link từ CSV cho mỗi vai trò, không chỉ so số menu.
6. 84 cặp URL trái vai trò đều 403. Bộ kiểm đầy đủ đã chạy đủ **132 cặp vai trò/page**.
7. Vì người dùng chọn chưa phân công, 5 trang nghiệp vụ của NVQLK và 4 trang của Quản đốc trả 403 đúng kiểm tra server của M1. Đây là giới hạn phân công đã chọn, không phải lỗi đăng nhập. Mã kho/xưởng giả cũng bị chặn.
8. Đã đăng nhập/đăng xuất thêm bằng trình duyệt với Admin và QC, quan sát trang báo cáo/Welcome và menu thật. Ảnh bằng chứng ngoài repository: admin-report.jpg và qc-welcome.jpg.
9. Không ghi LoHang, TonKho, KHSX, đơn hàng, chứng từ hoặc phân công. VaiTro giữ nguyên dữ liệu trước kích hoạt.

## URL và lệnh kiểm thử

Website:

- http://localhost/AlphaOneWMS/index.php?page=login
- http://localhost/AlphaOneWMS/index.php
- http://localhost/AlphaOneWMS/index.php?page=bao_cao_nxt — chỉ GD/ADMIN.
- http://localhost/AlphaOneWMS/index.php?page=trang_chu — Welcome sau login.

Chạy trong C:/xampp/htdocs/AlphaOneWMS:

~~~powershell
& 'C:/xampp/php/php.exe' SQL/seeds/01_seed_dev.php --dry-run --accounts-only
& 'C:/xampp/php/php.exe' SQL/seeds/02_kiem_tra_tai_khoan.php '--credentials=C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/credentials-localhost.json'
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & 'C:/xampp/php/php.exe' -l $_.FullName }
~~~

Lệnh seed đã thực thi hai lần, chỉ dùng cùng file bí mật để tránh đổi mật khẩu:

~~~powershell
& 'C:/xampp/php/php.exe' SQL/seeds/01_seed_dev.php --apply --env=DEV --database=alphaone --accounts-only '--backup=C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/alphaone-before-activation.sql' '--credentials=C:/Users/quock/.codex/visualizations/2026/10/24/01a16f5c-ad44-7f63-8905-8a586ed117d6/m15-activation-20261025/credentials-localhost.json'
~~~

Không dùng --create-dev-resources trong lượt này. Khi có kho/xưởng thật và được yêu cầu phân công, seed hỗ trợ --kho=MA_KHO --xuong=MA_XUONG, chỉ tái sử dụng danh mục hoạt động, đúng kho thành phẩm, không tự mở rộng sang mọi kho. Không bỏ --accounts-only để chạy phân công khi chưa có yêu cầu.

## File thay đổi

- SQL/seeds/m15_cli.php: đổi mapping sang đúng sáu tên đăng nhập được yêu cầu; không chứa mật khẩu.
- SQL/seeds/01_seed_dev.php: chế độ --accounts-only; tái sử dụng kho/xưởng có sẵn; tạo danh mục DEV chỉ khi có cờ riêng; giữ transaction và idempotency.
- SQL/seeds/02_kiem_tra_tai_khoan.php: kiểm chứng HTTP thật và tính trạng thái 403 hợp lệ khi NVQLK/Quản đốc chưa phân công.
- README.txt: cập nhật trạng thái tài khoản đã kích hoạt.
- docs/M1_KIEM_THU.md và docs/M1_5_DE_XUAT_VA_KIEM_THU.md: ghi chú trỏ đến kết quả mới; giữ nguyên nội dung biên bản lịch sử.
- docs/M1_5_KICH_HOAT_TAI_KHOAN.md: báo cáo lượt kích hoạt này.

Bốn file đăng nhập View/frmLogin.php, Controller/cTaiKhoan.php, Model/mTaiKhoan.php, index.php đã được đọc/kiểm tra và không cần sửa.

## Kết quả và giới hạn

- PASS: tạo đủ 6 tài khoản thật, login/logout 6/6, Navigation/chuyển hướng, 132 cặp URL, session/CSRF, seed lần hai không thay đổi dữ liệu.
- PASS: PHP syntax toàn dự án; chi tiết 72/72 file được ghi nhận ở kiểm tra cuối.
- PASS: cấu trúc 41 bảng và FK không đổi; mọi dữ liệu trước đó được bảo toàn.
- Không tạo kho/xưởng/phân công theo lựa chọn của người dùng; các nghiệp vụ cần phân công hiện chưa truy cập được.
- Báo cáo N-X-T và các UC vẫn ở trạng thái nền M1; không tuyên bố đã hoàn thành nghiệp vụ hoặc tính báo cáo.
- Không kiểm thử M2, migration PK/FK hoặc thao tác lưu tài khoản từ giao diện Admin vì ngoài phạm vi lượt này.

Dừng sau kích hoạt M1.5.
