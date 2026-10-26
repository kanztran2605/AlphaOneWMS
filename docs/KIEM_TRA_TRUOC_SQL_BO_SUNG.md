# Danh sách kiểm tra thiết kế trước khi bổ sung SQL

Mục đích: tách việc **code nền** và việc **sửa/seed database**, không làm thay đổi cơ sở dữ liệu khi chưa duyệt.

1. Sao lưu database hiện có (nếu đã import và có dữ liệu). In tên server, MariaDB/MySQL version và 41 bảng thực tế.
2. So khớp `SQL/alphaone.sql` với `8_AlphaOne_ThietKeCSDL.docx`. Kiểm tra vai trò `GD/NVDPK/NVQLK/QC/QUAN_DOC/ADMIN`, `VaiTro`, `TaiKhoan`, `PhanCongKho`, `PhanCongXuong`.
3. **PK có cột nullable (blocker):** `PhieuYCNhapKho PRIMARY KEY (maPYCN,maPYCNguon)` trong khi `maPYCNguon` nullable; `ChiTietPhieuNhap PRIMARY KEY (maCTPN,maPN,maPBN)` trong khi `maPBN` nullable. Xem các khóa khác cùng kiểu, FK ghép bị ảnh hưởng. Đề xuất PK hợp lý và migration tách riêng; không tự áp dụng.
4. `LoHang` chỉ có `maLo,ngaySX,hsd,trangThai,ghiChu,maMH,maKHSX` còn UC Thêm lô nói `ngayNhap`, `soLuong`, `kho`. Chốt ý nghĩa khi có nhập thực tế; tuyệt đối không cộng `TonKho` ở màn hình Thêm lô.
5. QC `Lưu nháp`: UC có lưu nháp nhưng bảng `PhieuYCNhapKho.trangThai` chưa có `NHAP` riêng. Chốt có lưu nháp ở các cột QC hiện hữu hay cần thiết kế riêng, đảm bảo phiếu vẫn `CHO_KIEM_DINH`.
6. `KeHoachSX` phần ghi nhận người duyệt; xác minh thực tế FK/trường lưu người xử lý của 41 bảng.
7. Xác định cách lưu thông báo: nếu không có bảng thông báo, MVP có thể phản ánh trạng thái mới bằng danh sách phiếu ở menu người nhận; không được giả vờ đã gửi email/thông báo real-time.
8. SQL seed 6 vai trò và tối đa 6 tài khoản thử nghiệm: giữ 6 roles gốc, password tạo bởi PHP `password_hash()`, không `MD5`; dữ liệu thử nghiệm phải gắn nhãn; không đưa password cứng trong repository.
9. Chốt fixture tối thiểu cho duyệt KHSX: `KhachHang`, `DonHang`, `ChiTietDH`, `MatHang`, `SanPham`, `Xuong`, `XuongSanPham`, `NguyenLieu`, `DinhMucNL`, `Kho`, `ViTriKho`, `TonKho`/lô; không tự tạo dữ liệu giả lên CSDL đang dùng.
10. Bổ sung SQL theo 2 nhóm: `SQL/seeds/` (dữ liệu mẫu), `SQL/patches/` (ALTER, thêm constraint), chạy trên database copy/dev trước, có hướng dẫn rollback. Không DROP.
