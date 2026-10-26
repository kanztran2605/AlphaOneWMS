# AGENTS.md — quy tắc bắt buộc cho Codex trong Alpha One

## 1. Nguồn thông tin theo độ ưu tiên
1. Yêu cầu mới nhất của người dùng: chuỗi nghiệp vụ thành phẩm, Admin toàn quyền, báo cáo N–X–T chỉ GD/Admin, code nền trước SQL bổ sung.
2. `docs/reference/7_ClassModel_AlphaOne(1).docx`: đặc tả UC & sequence, đặc biệt Duyệt KHSX (trang 20–26), Điều phối nhập TP (trang 39–44), Nhập TP (trang 72–75), QC TP (trang 108–111), Thêm lô (trang 99–101), Lập YCN TP (trang 125–127).
3. `docs/reference/8_AlphaOne_ThietKeCSDL.docx` và `SQL/alphaone.sql`: 33 lớp khái niệm, 41 bảng, FK và miền trạng thái. Nếu DOCX, SQL và UC chưa khớp, phải báo rõ, không tự sửa nghiệp vụ.
4. `docs/NAVIGATION_RBAC.csv`: 22 chức năng, phân quyền 6 vai trò. Không tự đổi menu trừ khi người dùng chốt.
5. `docs/reference/PreviewMVC.zip`: mẫu **cách viết PHP MVC nhập môn**, không phải nghiệp vụ.

## 2. Ngôn ngữ, công nghệ và phong cách
- PHP thuần, mysqli, MySQL/MariaDB XAMPP, HTML/CSS, JS rất ít. Thư mục giữ: `index.php`, `Controller/c*.php`, `Model/m*.php`, `Model/mKetnoi.php`, `View/`, `style/`, `image/`, `SQL/`.
- Định tuyến `index.php?page=...&action=...` qua whitelist; Controller nhận request, Model truy vấn dữ liệu, View hiển thị. Dùng `include_once`, `mysqli`, câu lệnh ngắn, comment tiếng Việt.
- Không Laravel/ORM/service-container/React/SPA, không ép 33 lớp thành 33 Model. Không đổi nguyên cấu trúc hoặc lập framework tự chế.
- Prepared statements cho dữ liệu người dùng; `password_hash`/`password_verify`; `htmlspecialchars` đầu ra; session và `session_regenerate_id(true)` sau đăng nhập; chỉ dùng POST cho hành động thay đổi dữ liệu; CSRF token đơn giản.
- Giữ nghiệp vụ phức tạp **đúng về chức năng**, dù cách viết code đơn giản. Dùng transaction + kiểm tra trước khi ghi đối với các thao tác nhiều bảng.

## 3. Nhận diện và phân quyền
Các mã vai trò đã thấy trong `SQL/alphaone.sql`: `GD`, `NVDPK`, `NVQLK`, `QC`, `QUAN_DOC`, `ADMIN`. Phải xác minh database thực tế trước khi cấp quyền.
- GD và ADMIN: sau login mở `bao_cao_nxt` (báo cáo N–X–T đúng UC), không thêm KPI/dashboard ngoài phạm vi.
- NVDPK/NVQLK/QC/QUAN_DOC: sau login mở `trang_chu` với hình minh họa kho + chữ Welcome trong PHP/HTML; thanh Navigation trái theo quyền.
- Chỉ GD và ADMIN thấy/truy cập báo cáo N–X–T. Admin full tất cả chức năng, nhưng vẫn phải tuân thủ ràng buộc hợp lệ.
- Kiểm tra quyền tại Server/Controller **và** ẩn menu tại View. Kiểm tra `PhanCongKho` khi NVQLK thao tác kho; `PhanCongXuong` khi Quản đốc thao tác xưởng; không tin hidden input.
- Tạo/sửa/khóa/phân công tài khoản chỉ Admin. Không làm chức năng public self-register. Không dùng tài khoản backdoor hoặc mật khẩu cứng trong source. SQL seed demo tạo riêng sau M1.

## 4. Giao diện
Màu chính: `#123B70` (navy); nút/chọn: `#2563EB`; nhấn: `#F97316` (orange); nền `#F7F9FC`; chữ `#172B4D`; viền `#DFE7F1`; thành công `#15803D`; cảnh báo `#B45309`; lỗi `#DC2626`. Cam cho nhãn/biểu tượng, không dùng chữ cam nhạt trên nền trắng.
Layout: Header (logo Alpha One), Sidebar trái dựa vào CSV phân quyền, vùng nội dung, nút đăng xuất. Responsive đủ cơ bản. Dùng ảnh logo và welcome user cung cấp, không vẽ lại.
**QC và Quản đốc dùng cùng layout/chi tiết `PhieuYCNhapKho`**, quyền thao tác khác nhau: Quản đốc lập/đọc phiếu; QC đọc thông tin nguồn và chỉ sửa khu kết quả kiểm định khi `CHO_KIEM_DINH`. Không hợp nhất hai UC thành một quyền.

## 5. Bảo toàn dữ liệu và workflow
- Thêm `LoHang` chỉ tạo thông tin nhận dạng lô, tuyệt đối không tăng `TonKho`. `TonKho` chỉ đổi khi NVQLK xác nhận phiếu nhập/xuất hoặc GD duyệt điều chỉnh kiểm kê.
- Duyệt KHSX: kiểm tra Excel, nguồn đơn hàng/sản phẩm/xưởng/định mức, tính nguyên liệu/tồn khả dụng tại thời điểm phê duyệt, tạo `DonBoSungNL` và `ChiTietBoSungNL` khi thiếu. Không tạo đơn thiếu nguyên liệu khi từ chối. Tất cả ghi liên quan trong transaction.
- Quản đốc lập YCN TP cho lô + nội dung sản xuất hợp lệ, lượng > 0 và <= phần chưa yêu cầu, tạo phiếu `CHO_KIEM_DINH`, tồn không đổi.
- QC ghi `slDat + slLoi = slYC` và thông tin lỗi, truy vết lô/KHSX/đơn hàng; chỉ sau khi hoàn tất chuyển `CHO_DIEU_PHOI` và ghi `HangLoi` chống trùng; tồn không đổi.
- NVĐPK chỉ điều phối lượng QC đạt, theo đúng kho `THANH_PHAM`, kiểm tra sức chứa và NVQLK phụ trách, phần điều phối `DA_DIEU_PHOI`, không đổi tồn. Phiếu toàn lỗi đi nhánh `KHONG_CO_HANG_DAT` theo UC.
- NVQLK được nhập thành phẩm một phần; mỗi lần xác nhận phải trong transaction ghi `PhieuNhapKho`, `ChiTietPhieuNhap`, cập nhật `TonKho`, `PhanBoNhapKho.slDaNhap`, trạng thái phần và phiếu nguồn; rollback nguyên tử nếu lỗi; idempotency/chống xác nhận lại.

## 6. Khóa SQL & những bất nhất phải nêu trước khi sửa
- Không DROP database/bảng, không chạy migration phá dữ liệu, không tự thiết kế thêm lớp/bảng.
- File SQL hiện có `PhieuYCNhapKho PRIMARY KEY(maPYCN, maPYCNguon)` nhưng `maPYCNguon` tùy chọn; `ChiTietPhieuNhap PRIMARY KEY(maCTPN,maPN,maPBN)` nhưng `maPBN` tùy chọn. Không viết INSERT nghiệp vụ dựa vào giả định PK này đúng. Báo lỗi & đề xuất migration riêng chờ duyệt.
- UC thêm lô chứa ngày nhập/số lượng/kho nhưng bảng `LoHang` không lưu trực tiếp các trường này. Không trộn tạo lô với nhập kho thực tế; ghi lại điểm đối chiếu.
- UC QC có `Lưu nháp` nhưng thiết kế bảng chưa nêu cơ chế nháp riêng. Không tự thêm trạng thái `NHAP` vào `PhieuYCNhapKho`; nêu phương án để người dùng duyệt trước khi viết SQL.
- UC Duyệt KHSX yêu cầu import **Excel**. Không âm thầm đổi `.xlsx` thành `.csv`. Nếu cần PhpSpreadsheet, đề xuất ngoại lệ phụ thuộc tối thiểu và nêu rõ trước khi thêm Composer. Không viết parser Excel lỗi hoặc bỏ nhánh nghiệp vụ.

## 7. Kỷ luật thực hiện
- Chỉ làm 1 milestone mỗi lượt; đọc tài liệu liên quan trước, nêu các bước/nhánh UC đã đối chiếu.
- M1: làm code nền, không chỉnh SQL/schema; tài khoản mẫu chưa có thì chưa thể PASS đăng nhập thực tế.
- SQL bổ sung: luôn script mới riêng trong `SQL/patches/` và seed trong `SQL/seeds/`, kiểm tra DB đang có, không sửa lịch sử nguồn.
- Sau khi làm, báo: file sửa, chức năng, dữ liệu cần có, URL thử, lệnh kiểm tra `php -l`, PASS/FAIL, phần chưa test. Nếu không chạy được XAMPP/DB thì không tự nhận PASS.
