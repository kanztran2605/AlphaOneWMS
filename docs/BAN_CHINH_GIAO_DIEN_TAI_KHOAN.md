# Cập nhật bản chính: giao diện và danh sách tài khoản

Ngày thực hiện: 26/10/2026. Website: http://localhost/AlphaOneWMS/index.php. Database: `alphaone`.

## Đã thực hiện

- Thu gọn cỡ chữ và khoảng cách chung: chữ nội dung 14px, header 76px, sidebar desktop 240px, nút 40px; không dùng CSS zoom/transform để thu toàn bộ website. Có responsive cho màn hình hẹp.
- WELCOME lớn, đậm và nổi bật; tiêu đề **Chào Mừng Đến Với Alpha One**. Lời chào và góc phải dùng tên hiển thị thay vì tên đăng nhập. Header có avatar mặc định, không thay logo/ảnh kho người dùng cung cấp.
- Ảnh Welcome giữ nguyên tệp gốc, giới hạn kích thước theo khung nhìn; không làm méo hoặc cắt ảnh.
- Header: **Hệ Thống Quản Lý Kho Alpha One**. Footer: **Alpha One · Hệ Thống Quản Lý Kho Tại Nhà Máy Sản Xuất Bút Bi**.
- Thay chú thích M1/M2/M3–M7, seed/patch/DEV trên các trang sử dụng bằng thông báo rõ ràng về chức năng đang phát triển hoặc chưa hoạt động. Giữ các thông tin nghiệp vụ cần thiết, cảnh báo kiểm định và điều kiện hợp lệ. Không bật ghi nghiệp vụ trên database chính.

## Tài khoản

Đã có đủ **20 tài khoản hoạt động**, gồm Admin, Giám đốc, Điều phối, QC, 11 quản lý kho và 5 quản đốc. Xem đầy đủ tên hiển thị/tên đăng nhập/mã/vai trò/phân công ở `docs/TAI_KHOAN_BAN_CHINH.csv`. Tài liệu và source không chứa mật khẩu.

Chuyển sáu bản ghi cũ, giữ mật khẩu đã có, thời gian tạo và lịch sử:

| Mã cũ | Mã mới | Tên đăng nhập hiện tại |
|---|---|---|
| DEV_TK_ADMIN | ADMIN | admin |
| DEV_TK_GD | GD | giamdoc |
| DEV_TK_NVDPK | NVDPK | dieuphoi |
| DEV_TK_QC | QC | qc |
| DEV_TK_NVQLK | NVQLKTP01 | quanlykhotp1 |
| DEV_TK_QUAN_DOC | QDXG01 | quandocxg1 |

Thêm **14 tài khoản** còn thiếu, dùng `password_hash()` từ mật khẩu người dùng cung cấp qua stdin, không lưu mật khẩu rõ trong Git/SQL/báo cáo. Đăng nhập vẫn dùng `password_verify()`.

Mỗi NVQLK chỉ được gán một kho, mỗi Quản đốc chỉ được gán một xưởng. `quanlykholoi` / `NVQLKXL01` hiển thị **Nhân Viên Quản Lý Kho XL01**, nhưng gắn đúng kho hàng lỗi hiện có **KXL01**; không tạo kho XL01 khác. Điều phối không được thêm phân công kho ngoài thiết kế.

Tên hiển thị đặt trong `config/tai_khoan_hien_thi.php`, do bảng `TaiKhoan` hiện không có cột này. Không thay schema hoặc thêm bảng.

## Mã và tên dữ liệu đã chuẩn hóa

| Bảng | Mã cũ → mã mới |
|---|---|
| KhachHang | DEV_M2_KH01 → KH0001 |
| DonHang | DEV_M2_DH_NODM → DH0001; DEV_M2_DH_TC → DH0002; DEV_M2_DH_XLSX → DH0003 |
| ChiTietDH | DEV_M2_CT_NODM/TC/XLSX → CTDH0001/0002/0003 |
| KeHoachSX | DEV_M2_NODM → KHSX0001; DEV_M2_TC_ADMIN → KHSX0002; DEV_M2_TC_GD → KHSX0003; DEV_M2_TC_USER → KHSX0004 |
| ChiTietKHSX | DEV_M2_C_NODM/TC_ADMIN/TC_GD/TC_USER → CTKHSX0001/0002/0003/0004 |

Đây là đổi mã thật bằng DML, các FK `ON UPDATE CASCADE` được giữ bật. Tên khách hàng và ghi chú kỹ thuật cũ đã chuyển thành mô tả tiếng Việt có nhãn **minh họa**; không biến dữ liệu thử thành dữ liệu sản xuất thật. Trạng thái đơn hàng gốc được giữ để truy vết, trên giao diện hiển thị **Đơn hàng minh họa**. Không thay số lượng, trạng thái xử lý kế hoạch hoặc thời gian/người xử lý. Lý do từ chối minh họa được diễn đạt lại, bản gốc nằm trong SQL backup.

Không thêm đơn hàng, KHSX, định mức, QC, lô hoặc tồn kho. Hai kế hoạch đã từ chối vẫn từ chối, hai kế hoạch chờ vẫn chờ; vẫn không thể duyệt khi thiếu định mức.

## Backup và kiểm chứng

Backup SQL đầy đủ + manifest SHA256 trước khi ghi, ngoài htdocs/Git:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\main-home-accounts-20261026`

Bản chạy lại nằm trong thư mục cùng tên có hậu tố `-repeat`. Giữ nguyên các backup/baseline lịch sử; không nhập ngược SQL backup trong khi website còn đang sử dụng.

- Chỉ DML trong transaction, không tắt FK/CHECK. Giữ 41 bảng và schema hiện có; kiểm tra không orphan trước/sau ghi.
- Lần đầu: 14 tài khoản mới, 21 mã đổi, tổng 20 tài khoản/11 phân công kho/5 phân công xưởng.
- Chạy lại: 0 tài khoản mới, 0 mã đổi; không nhân đôi tài khoản/phân công hoặc đổi lại mật khẩu.
- 20/20 tài khoản đăng nhập/đăng xuất thật qua HTTP; lời chào, tên hiển thị, chuyển trang và menu đúng.
- Kiểm tra 22 trang theo cả sáu vai trò. NVQLK và Quản đốc truy cập đúng kho/xưởng của mình, kho/xưởng khác trả HTTP403.
- Kiểm tra mã KHSX mới và bảo toàn người/thời gian/trạng thái đã xử lý. HTTP kiểm thử không ghi dữ liệu nghiệp vụ. Tất cả database DEMO/DEV giữ nguyên.
- Kiểm tra cú pháp các file PHP sửa/tạo bằng `C:\xampp\php\php.exe -l <file>`.
- Kiểm tra Trang chủ trên trình duyệt: không có cuộn ngang, CSS zoom=1, chữ 14px và ảnh không tràn khung; không thu website bằng trình duyệt để che lỗi bố cục.

## File liên quan

- `config/tai_khoan_hien_thi.php`, `image/avatar/nguoi-dung.svg`.
- `Model/mTaiKhoan.php` bổ sung tên hiển thị khi đọc tài khoản/danh sách; không thay xác thực hoặc quyền.
- `View/header.php`, `View/footer.php`, `View/trangChu.php`, `style/style.css`, `style/responsive.css`.
- Các thông báo hiển thị trong `View/chuaTrienKhai.php`, `View/admin/`, `View/baoCao/baoCaoNhapXuatTon.php`, `View/keHoach/duyetKeHoachSX.php`, `View/thanhPham/thongBao.php`, `View/yeuCau/chiTietYCNhapTP.php`.
- `Controller/cTaiKhoan.php`, `Controller/cTPDungChung.php`, `Model/mTPDungChung.php`, `Model/mKeHoachSX.php`, `Model/mKiemDinh.php`: chỉ diễn đạt lại thông báo, giữ nguyên các điều kiện/transaction/chặn ghi.
- `SQL/seeds/11_tai_khoan_danh_sach.php`, `SQL/seeds/11_chuan_hoa_ban_chinh.php`: danh sách và công cụ backup/đổi mã/thêm tài khoản, chỉ CLI và chỉ `alphaone`.
- `tests/ban_chinh_tai_khoan_giao_dien.php`: kiểm tra HTTP và xuất danh sách tài khoản không chứa mật khẩu.

Mở website chính, tải lại Ctrl+F5 để nhận CSS mới. Phiên đăng nhập theo mã cũ có thể hết hiệu lực do mã tài khoản đã đổi; đăng nhập lại bằng tên hiện tại trong CSV. Giám đốc/Admin vẫn vào báo cáo sau login; bấm **Trang chủ** để xem Welcome. Không thay hướng điều hướng mặc định đã chốt.
