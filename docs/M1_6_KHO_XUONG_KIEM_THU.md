# M1.6 — Khởi tạo danh mục kho/xưởng

Ngày thực hiện: 25/10/2026. Database: `alphaone` trên MariaDB 10.4.32 / XAMPP localhost.

## Nguồn và phạm vi

- Đã đọc toàn bộ `AGENTS.md`, `docs/reference/Kho - Xưởng.docx`, tài liệu thiết kế CSDL 41 bảng và đối chiếu `SQL/alphaone.sql`.
- DOCX nguồn có SHA-256 `5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869`.
- Seed chỉ được phép chạm `Kho`, `Xuong`, `PhanCongKho`, `PhanCongXuong`.
- Không thay schema, không chạy migration PK/FK, không sửa `SQL/alphaone.sql`.
- Không tạo `MatHang`, `SanPham`, `NguyenLieu`, `ViTriKho`, `KhoMatHang`, `XuongSanPham`, chứng từ, lô, KHSX hoặc `TonKho`.

## Đối chiếu schema thật trước ghi

PASS:

- Đủ 41/41 bảng nguồn, toàn bộ dùng InnoDB; FK và CHECK đang bật.
- `Kho`: PK `maKho`; các cột `tenKho`, `loaiKho`, `diaChi`, `dienTich`, `trangThai`; CHECK đủ ba loại kho và trạng thái.
- `Xuong`: PK `maX`; các cột `tenX`, `dienTich`, `congSuat`, `trangThai`, `ghiChu`.
- `PhanCongKho`: PK (`maTK`,`maKho`), FK tới `TaiKhoan` và `Kho`.
- `PhanCongXuong`: PK (`maTK`,`maX`), FK tới `TaiKhoan` và `Xuong`.
- Sáu tài khoản/role M1.5 đều `HOAT_DONG`.

MariaDB Windows trả tên bảng trong `information_schema` bằng chữ thường. Preflight chuẩn hóa riêng tên bảng trước khi so sánh; không thay schema hay dữ liệu.

## Backup và thực thi

Backup trước seed nằm ngoài htdocs/Git:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m16-20261025\alphaone-before-m16-20261025.sql`

- Kích thước: 74.768 byte.
- SHA-256: `E88D3ED0F3DE7D38DEE978280EFB38A78612975023C14193098C19D40D5FBDF8`.
- Snapshot trước seed: 41 bảng, 92 thành phần FK; chỉ `VaiTro` 6 dòng và `TaiKhoan` 6 dòng có dữ liệu.

Thứ tự đã chạy:

```powershell
C:\xampp\php\php.exe SQL/seeds/03_seed_kho_xuong.php --dry-run --database=alphaone
C:\xampp\php\php.exe SQL/seeds/03_seed_kho_xuong.php --apply --database=alphaone --backup=DUONG_DAN_BACKUP
# Chạy lại cùng lệnh --apply để kiểm tra idempotent.
```

Kết quả:

- Lần 1: COMMIT thêm 18 dòng = 11 kho + 5 xưởng + 2 phân công.
- Lần 2: COMMIT thêm 0 dòng; hậu kiểm vẫn 11/11 kho, 5/5 xưởng.
- Snapshot sau seed chỉ đổi dữ liệu bốn bảng: `Kho` 0→11, `Xuong` 0→5, `PhanCongKho` 0→1, `PhanCongXuong` 0→1.
- Hash schema của 41 bảng không đổi, 92 thành phần FK không đổi; hash dữ liệu `TaiKhoan` và `VaiTro` không đổi.

## Dữ liệu đã lưu

- Kho nguyên liệu: NL01 Kho vỏ nhựa; NL02 Kho vỏ kim loại; NL03 Kho đầu bút; NL04 Kho linh kiện cơ chế; NL05 Kho ruột mực.
- Kho thành phẩm: TP01 Kho bút nhựa bấm; TP02 Kho bút nhựa đặc biệt; TP03 Kho bút kim loại tiêu chuẩn; TP04 Kho bút kim loại đặc biệt; TP05 Kho bút kim loại Bolt Action.
- Kho hàng lỗi: KXL01 Kho xử lý hàng lỗi.
- Xưởng: XG01–XG05 đúng tên trong tài liệu chính thức.
- `quanlykho` / NVQLK → TP01.
- `quandoc` / QUAN_DOC → XG01.
- `dieuphoi` / NVDPK không có `PhanCongKho`: thiết kế không bắt buộc NVDPK sở hữu kho; không tự mở rộng phạm vi.

Diện tích và công suất được seed là giá trị DEV chọn trong khoảng nguồn, không phải số liệu cố định của nhà máy. Bảng `Kho` không có cột sức chứa/đặc điểm; không dùng sai `diaChi` và không tự tạo `ViTriKho`. Chi tiết khoảng nguồn, sức chứa DEV và đặc điểm nằm trong `docs/M2_DANH_MUC_CHINH_THUC.md` cùng `SQL/seeds/data/03_m16_catalog.json`.

## Kiểm thử ứng dụng

Lệnh kiểm thử dùng file mật khẩu riêng ngoài htdocs/Git; không in hoặc commit mật khẩu:

```powershell
C:\xampp\php\php.exe SQL/seeds/02_kiem_tra_tai_khoan.php --credentials=FILE_RIENG
```

PASS:

- Cả 6 tài khoản `giamdoc`, `dieuphoi`, `quanlykho`, `qc`, `quandoc`, `admin` đăng nhập/logout thật qua HTTP localhost; hash và trạng thái hợp lệ.
- Điều hướng mặc định giữ nguyên: GD/ADMIN → `bao_cao_nxt`; bốn vai trò còn lại → `trang_chu`.
- Navigation đúng số UC: GD 6, NVDPK 8, NVQLK 5, QC 3, QUAN_DOC 4, ADMIN 22.
- 132/132 cặp vai trò–URL được kiểm đúng cho phép/từ chối.
- `quanlykho` được xử lý trang kho trong phạm vi TP01, `quandoc` trong phạm vi XG01; sửa URL sang mã ngoài phân công trả 403.

URL: `http://localhost/AlphaOneWMS/index.php?page=login`.

## Kết luận

**PASS M1.6.** Đã tạo 11/11 kho, 5/5 xưởng, lưu đúng hai phân công, seed SQL đã chạy và idempotent. M2 chưa được triển khai. Danh sách 15 sản phẩm, 32 nguyên liệu và quy tắc liên kết đã được ghi riêng để chờ duyệt dữ liệu còn thiếu.

