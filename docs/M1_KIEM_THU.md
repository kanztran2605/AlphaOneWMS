# Biên bản M1 — Code nền Alpha One

> Cập nhật 25/10/2026: đã kích hoạt và kiểm thử 6 tài khoản thật ở lượt sau. Xem [kết quả kích hoạt M1.5](M1_5_KICH_HOAT_TAI_KHOAN.md). Nội dung dưới đây là biên bản lịch sử trước kích hoạt.

Ngày kiểm tra: 25/10/2026. Dừng ở M1; chưa thực hiện M1.5 hoặc bất kỳ nghiệp vụ M2–M7.

## Phạm vi đã hoàn thành

- Giữ PHP MVC nhập môn: index.php → Controller/c*.php → Model/m*.php → View; mysqli, include_once, không framework/Composer/ORM.
- clsKetnoi.moketnoi()/dongketnoi() kết nối database alphaone, utf8mb4, đóng kết nối trong finally. Cấu hình ở config.php; mật khẩu lấy ALPHAONE_DB_PASSWORD, mặc định rỗng theo XAMPP hiện tại. Không có mật khẩu trong View.
- Login thật bằng TaiKhoan JOIN VaiTro và password_verify; chỉ nhận tài khoản/vai trò HOAT_DONG trong đúng sáu mã đã xác minh. Không chấp nhận MD5/plaintext, không tự đăng ký.
- Đổi session ID khi login; cookie HttpOnly/SameSite=Lax, Secure khi HTTPS; CSRF cho login/logout/form Admin, logout chỉ POST. Không lưu mật khẩu vào session.
- Mỗi request có phiên đều đọc lại tài khoản/vai trò từ DB. Khóa tài khoản, ngừng vai trò hoặc xóa tài khoản làm mất quyền; đổi vai trò cập nhật lại session.
- CSV 22 dòng là nguồn chung của whitelist route và menu. Không lấy đường dẫn include từ GET. Kiểm tra quyền ở server trước khi include và kiểm tra riêng tại Controller báo cáo/Admin.
- NVQLK/Quản đốc vào trang nghiệp vụ được kiểm PhanCongKho/PhanCongXuong đang hoạt động. Mã kho/xưởng từ cả GET và POST phải nằm trong phân công. Trang chủ vẫn dùng được khi chưa phân công. ADMIN không cần phân công để vào chức năng.
- Các trang nghiệp vụ khác giữ đúng file View/Controller đã có, chỉ hiển thị khung M1, chỉ nhận action=view và GET. Chưa đọc/ghi chứng từ theo ID. Khi triển khai nghiệp vụ phải suy ra kho/xưởng từ bản ghi nguồn trên server rồi kiểm phân công; không chỉ kiểm tham số maKho/maX.
- Header/sidebar/footer, menu con mở/đóng bằng details HTML, CSS responsive theo bảng màu đã chốt; không dùng JS/framework.
- Dùng nguyên logo, favicon, background1.png đã có. Đã kiểm kênh alpha ảnh welcome: có vùng trong suốt; chữ chào là HTML/PHP. Đường dẫn ảnh cấu hình trong config.php.
- Báo cáo chỉ GD/ADMIN: bộ lọc danh mục kho/mặt hàng thật, ngày hợp lệ; bảng có tồn đầu, nhập, xuất, điều chỉnh, tồn cuối; Bar Chart trống chờ tổng hợp. Không KPI, không số liệu giả, không lấy tồn hiện tại thay tồn đầu kỳ.
- Admin có danh sách/tìm kiếm, form thêm/sửa, sáu vai trò đọc từ DB, POST khóa/mở khóa và liên kết phân công kho/xưởng. Không hiển thị hash mật khẩu.

**Giới hạn ghi dữ liệu của M1:** toàn bộ thao tác thêm/sửa/khóa/mở khóa/gán vai trò/phân công chỉ kiểm tra biểu mẫu. POST hợp lệ trả 409 và thông báo chưa lưu; lỗi biểu mẫu trả 422; sai CSRF/quyền trả 403. Không có câu lệnh ghi bảng trong code M1. Không tuyên bố các thao tác này đã lưu thành công. Ràng buộc trùng mã/tên/email và các ràng buộc giao dịch khi lưu thật cần kiểm tra lại ở bước triển khai ghi được cho phép sau M1.

## Tài liệu đã đối chiếu

1. AGENTS.md, docs/NAVIGATION_RBAC.csv (22 UC, 6 vai trò), docs/MAU_GIAO_DIEN_VA_MAU_SAC.md.
2. PreviewMVC.zip: đọc index.php, Model/mKetnoi.php, Model/mUser.php, Controller/cUser.php, Controller/cSanpham.php và các form quản trị; chỉ dùng cấu trúc, không sao chép MD5, SQL ghép chuỗi, xóa bằng GET hay đăng ký public.
3. File đặc tả thực tế là docs/reference/7_ClassModel_AlphaOne.docx, không có hậu tố (1). UC báo cáo: bước chọn bộ lọc → kiểm ngày/kho/mặt hàng → bảng và Bar Chart; nhánh tất cả kho/mặt hàng, ngày sai, danh mục sai, thiếu/lỗi dữ liệu. M1 dựng khung và kiểm bộ lọc; chưa triển khai tổng hợp hoặc nhận PASS các nhánh tính số liệu.
4. 8_AlphaOne_ThietKeCSDL.docx và SQL/alphaone.sql: đối chiếu TaiKhoan, VaiTro, PhanCongKho, PhanCongXuong, miền trạng thái. README cũ dùng DP/QLK/QD/ADM đã được cập nhật sang mã thực tế.
5. Chưa triển khai Duyệt KHSX, thêm lô, lập YCN TP, QC, điều phối hay nhập kho. QC và Quản đốc vẫn có hai UC/quyền riêng; chi tiết phiếu TP chung và quy tắc trạng thái sẽ triển khai ở M4/M5.

## Database đã kiểm tra chỉ đọc

- Database: alphaone; MariaDB 10.4.32; kết nối utf8mb4; đủ 41 bảng cơ sở.
- Sáu VaiTro đều HOAT_DONG: GD, NVDPK, NVQLK, QC, QUAN_DOC, ADMIN.
- TaiKhoan: **0 dòng**. Không tự seed tài khoản hay tạo mật khẩu demo.
- Cấu trúc TaiKhoan/VaiTro/PhanCongKho/PhanCongXuong/Kho/Xuong khớp các truy vấn nền M1.
- PK thực tế của PhieuYCNhapKho là (maPYCN, maPYCNguon); ChiTietPhieuNhap là (maCTPN, maPN, maPBN). MariaDB đang buộc maPYCNguon và maPBN thành NOT NULL, trong khi nguồn thiết kế cho phép tùy chọn. Đây là điểm cần đề xuất migration riêng trước nghiệp vụ; chưa sửa.
- Các bất nhất LoHang với ngày nhập/số lượng/kho, QC lưu nháp và import Excel giữ nguyên để xử lý ở milestone liên quan; không tự thêm trường/trạng thái/parser.
- Dấu vân tay dữ liệu và SHOW CREATE TABLE của 41 bảng được đối chiếu trước/sau kiểm thử; file SQL gốc cũng được so SHA-256 với bản trước khi sửa code.

## Kết quả kiểm tra

| Hạng mục | Kết quả | Phạm vi bằng chứng |
|---|---|---|
| PHP syntax | PASS — 69/69 file | php.exe 8.2.12, php -l trên toàn bộ PHP trong dự án |
| Model và DB thật | PASS | Chạy các SELECT tài khoản/vai trò/danh mục/phân công, charset utf8mb4 |
| HTTP XAMPP thật | PASS — 22 kiểm tra | Login 200, cookie, anonymous redirect, route sai 404, tham số mảng 400, CSRF 403, sai tài khoản/injection 401, XSS được escape, phương thức sai 405, logout POST 303, asset 200 |
| Logic biệt lập | PASS — 189 kiểm tra | Trong đó 132 cặp vai trò/page, menu/mặc định, hash verify, đổi session ID, khóa/đổi vai trò, phân công giả GET/POST, quyền Controller, ngày/danh mục sai, chặn ghi M1 |
| Render View | PASS — 8 lượt PHP CLI | Sáu View mặc định, danh sách Admin, form thêm; dùng danh mục DB thật. Định danh vai trò chỉ nằm trong bản render ngoài webroot; không phải login thật |
| Hiển thị trình duyệt | PASS trang login | Quan sát logo, màu, form, nội dung và bố cục ở khung trình duyệt hẹp |
| Login/logout sáu tài khoản thật | CHƯA KIỂM | TaiKhoan=0. Logout HTTP đã kiểm phiên ẩn danh; logout phiên đăng nhập chỉ kiểm logic biệt lập |
| Admin sửa/phân công có bản ghi thật | CHƯA KIỂM | Chưa có tài khoản đích; form sửa/phân công hiện code và kiểm tra server, không có đường lưu bảng |
| Ghi tài khoản/nghiệp vụ/tính báo cáo | NGOÀI M1 | Không có câu lệnh ghi; báo cáo chỉ khung |
| FAIL còn tồn tại trong kiểm tra đã chạy | Không có | Không đồng nghĩa PASS đăng nhập end-to-end hoặc các nghiệp vụ sau M1 |

Lệnh kiểm tra cú pháp từ thư mục C:\xampp\htdocs\AlphaOneWMS:

~~~powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
~~~

Các script kiểm tra logic/HTTP/audit/render được giữ ngoài webroot tại C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\ (m1-logic-test.php, m1-http-test.py, m1-db-audit.php, m1-render.php). Chúng không tạo tài khoản, không mở route preview hay backdoor trong ứng dụng.

## URL XAMPP để kiểm tra

| URL | Kết quả dự kiến |
|---|---|
| http://localhost/AlphaOneWMS/index.php | Chưa login: form đăng nhập; có phiên hợp lệ: chuyển đúng trang mặc định |
| http://localhost/AlphaOneWMS/index.php?page=login | Form login, không có tự đăng ký |
| http://localhost/AlphaOneWMS/index.php?page=bao_cao_nxt&action=view | GD/ADMIN: khung báo cáo; vai trò khác: 403; ẩn danh: về login |
| http://localhost/AlphaOneWMS/index.php?page=trang_chu | Welcome với ảnh có sẵn và menu theo vai trò sau login |
| http://localhost/AlphaOneWMS/index.php?page=quan_ly_tai_khoan&action=view | Chỉ Admin: danh sách tài khoản |
| http://localhost/AlphaOneWMS/index.php?page=quan_ly_tai_khoan&action=add | Chỉ Admin: form thêm, chỉ kiểm tra chưa lưu |
| http://localhost/AlphaOneWMS/index.php?page=quan_ly_tai_khoan&action=edit&id=MA_TK_THAT | Chỉ Admin: sửa tài khoản có thật; mã không tồn tại: 404 |
| http://localhost/AlphaOneWMS/index.php?page=quan_ly_tai_khoan&action=phan_cong_kho&id=MA_TK_NVQLK | Admin; tài khoản đích đúng NVQLK đang hoạt động |
| http://localhost/AlphaOneWMS/index.php?page=quan_ly_tai_khoan&action=phan_cong_xuong&id=MA_TK_QUAN_DOC | Admin; tài khoản đích đúng Quản đốc đang hoạt động |
| http://localhost/AlphaOneWMS/index.php?page=lap_phieu_nhap&maKho=MA_KHO | NVQLK cần đúng phân công; Admin có quyền vào; M1 chỉ khung |
| http://localhost/AlphaOneWMS/index.php?page=logout | GET trả 405; dùng nút Đăng xuất (POST + CSRF) |

## Màn hình sáu vai trò dự kiến sau M1.5

| Vai trò | Trang mặc định | Số UC trong menu |
|---|---|---:|
| GD | bao_cao_nxt, bộ lọc/bảng/Bar Chart chờ dữ liệu | 6 |
| ADMIN | bao_cao_nxt; quản trị tài khoản; toàn bộ chức năng | 22 |
| NVDPK | trang_chu, Welcome + ảnh kho trong suốt | 8 |
| NVQLK | trang_chu, Welcome + ảnh kho trong suốt | 5 |
| QC | trang_chu, Welcome + ảnh kho trong suốt | 3 |
| QUAN_DOC | trang_chu, Welcome + ảnh kho trong suốt | 4 |

Số UC không tính liên kết Trang chủ và nút Đăng xuất. Menu dựa trên CSV; phân công được kiểm riêng khi vào nghiệp vụ.

## Dữ liệu cần có và bước M1.5 tiếp theo

- Giữ sáu vai trò đang có. Cần tài khoản được duyệt cho từng vai trò, TaiKhoan/VaiTro đều HOAT_DONG, matKhau do PHP password_hash(..., PASSWORD_DEFAULT) tạo. Không dùng mật khẩu rõ hoặc MD5.
- Cần Kho/Xuong đang hoạt động và các dòng PhanCongKho/PhanCongXuong hợp lệ cho tài khoản NVQLK/Quản đốc cần thao tác.
- Sau khi được yêu cầu M1.5: kiểm tra/sao lưu DB trước, chuẩn bị seed riêng trong SQL/seeds; đề xuất sửa PK/FK riêng trong SQL/patches để duyệt trước khi chạy. Chưa viết các script này trong M1.
- Sau seed được duyệt: kiểm login/logout cả sáu vai trò, truy cập chéo URL 403, thiếu/sai phân công, tài khoản/vai trò bị khóa, giao diện sau login trên desktop/mobile. Chỉ triển khai lưu Admin khi có chỉ thị cho phép ghi bảng.

## Danh sách file thay đổi

- Sửa `Controller/cBaoCao.php`
- Sửa `Controller/cDieuPhoi.php`
- Sửa `Controller/cHangHoa.php`
- Sửa `Controller/cHangLoi.php`
- Sửa `Controller/cKeHoachSX.php`
- Sửa `Controller/cKiemDinh.php`
- Sửa `Controller/cKiemKe.php`
- Sửa `Controller/cLoHang.php`
- Sửa `Controller/cPhanQuyen.php`
- Sửa `Controller/cPhieuKho.php`
- Sửa `Controller/cPhieuYeuCau.php`
- Sửa `Controller/cTaiKhoan.php`
- Sửa `Controller/cTraCuu.php`
- Sửa `Model/mBaoCao.php`
- Sửa `Model/mKetnoi.php`
- Sửa `Model/mTaiKhoan.php`
- Sửa `README.txt`
- Thêm `View/admin/formTaiKhoan.php`
- Sửa `View/admin/frmPhanCongKho.php`
- Sửa `View/admin/frmPhanCongXuong.php`
- Sửa `View/admin/frmSuaTaiKhoan.php`
- Sửa `View/admin/frmThemTaiKhoan.php`
- Sửa `View/admin/quanLyTaiKhoan.php`
- Thêm `View/admin/thongBaoM1.php`
- Sửa `View/baoCao/baoCaoNhapXuatTon.php`
- Thêm `View/chuaTrienKhai.php`
- Sửa `View/dieuPhoi/dieuPhoiYCNhapKho.php`
- Sửa `View/dieuPhoi/dieuPhoiYCXuatKho.php`
- Sửa `View/dieuPhoi/xemTienDoDieuPhoiNhap.php`
- Sửa `View/errors/403.php`
- Sửa `View/footer.php`
- Sửa `View/frmLogin.php`
- Sửa `View/hangHoa/quanLyHangHoa.php`
- Sửa `View/hangLoi/lapPhieuYeuCauXuLyHangLoi.php`
- Sửa `View/hangLoi/xuLyYeuCauHangLoi.php`
- Sửa `View/header.php`
- Sửa `View/keHoach/duyetKeHoachSX.php`
- Sửa `View/keHoach/xemKeHoachSX.php`
- Sửa `View/keHoach/xemTienDoSanXuat.php`
- Sửa `View/kho/lapPhieuNhapKho.php`
- Sửa `View/kho/lapPhieuXuatKho.php`
- Sửa `View/kiemDinh/ghiNhanKiemDinhThanhPham.php`
- Sửa `View/kiemKe/giaiTrinhChenhLech.php`
- Sửa `View/kiemKe/lapPhieuKiemKe.php`
- Sửa `View/kiemKe/xuLyChenhLech.php`
- Sửa `View/loHang/quanLyLoHang.php`
- Sửa `View/logout.php`
- Sửa `View/menu.php`
- Sửa `View/traCuu/traCuuLichSuNhapXuatKho.php`
- Sửa `View/traCuu/traCuuLoHangHangHoa.php`
- Sửa `View/trangChu.php`
- Sửa `View/yeuCau/lapYeuCauNhapThanhPham.php`
- Sửa `View/yeuCau/lapYeuCauXuatNguyenLieu.php`
- Thêm `config.php`
- Thêm `docs/M1_KIEM_THU.md`
- Sửa `index.php`
- Sửa `style/responsive.css`
- Sửa `style/style.css`
