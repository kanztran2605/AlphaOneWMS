# Đồng bộ DEMO với giao diện và tài khoản bản chính

Ngày: 26/10/2026. URL: http://localhost/AlphaOneWMS/demo/site/index.php

## Kết quả

- Trang chủ/banner, kích thước hình kho, kiểu chữ, header/footer, thanh nút, thông báo thân thiện,20 avatar và tên hiển thị đã nhận từ source chính.
- DEMO có20 tài khoản hoạt động; tên/mã/vai trò/phân công giống danh sách đã chốt cho chính. Mật khẩu theo lựa chọn đã xác nhận; không lưu mật khẩu rõ trong source/SQL/báo cáo. Sáu bản ghi cũ đổi mã bằng FK CASCADE;14 tài khoản mới được tạo riêng trong DEMO.
- `quanlykho` chuyển thành `quanlykhotp1` / `NVQLKTP01`; `quandoc` chuyển thành `quandocxg1` / `QDXG01`. Mỗi NVQLK một kho, mỗi Quản đốc một xưởng. Kho hàng lỗi vẫn là KXL01.
- Danh sách chi tiết: `docs/TAI_KHOAN_DEMO.csv`; bộ avatar: http://localhost/AlphaOneWMS/demo/site/docs/AVATAR_PREVIEW.html
- Giữ cấu hình `alphaone_demo`, session/cookie riêng, múi giờ Việt Nam và cơ chế chỉ ghi trong DEMO. Không mang thông báo “chưa kích hoạt” của bản chính sang các UC demo đã hoạt động. Nhãn giả định cho định mức/QC/sức chứa vẫn được hiển thị rõ.

## Mã mới và kịch bản

| Nội dung | Mã hiện hành |
|---|---|
| Khách hàng | KH0001 — Khách hàng minh họa Alpha One |
| Đơn hàng / chi tiết | DH0001 / CTDH0001 |
| Kế hoạch / nội dung | KHSX0001 / CTKHSX0001 |
| Lô thành phẩm do người demo tự tạo | LO0001 |
| Vị trí nhập thành phẩm | VTTP0101 |
| Định mức minh họa | DM0001–DM0004 |
| Lô/số dư nguyên liệu | LONL0001–LONL0004 / TON0001–TON0004 |
| Vị trí nguyên liệu | VTNL0101, VTNL0301, VTNL0401, VTNL0501 |

Giữ tình huống 100 SP01 / XG01 / TP01, QC90 đạt/10 lỗi, nhận60 rồi30. Không thay hệ số giả định, tồn mở đầu hoặc quan hệ SP01–XG01–TP01. Đã đổi mã41 bản ghi danh mục/tài khoản/chứng từ đầu kỳ bằng DML, không thay schema, không tắt FK/CHECK. Những chứng từ mở đầu vẫn mang nhãn minh họa, không phải hồ sơ nhà máy thực tế.

## Kiểm chứng

- E2E HTTP thật: duyệt100 → thêm LO0001 → yêu cầu100 → lưu nháp/mở lại/hoàn tất QC90/10 → điều phối90 → nhập60 → nhập30: PASS. Chỉ tăng tồn ở bước xác nhận nhập, tổng tăng đúng90 bút.
- Reset snapshot mới: PASS; dữ liệu quay về trước demo, đủ20 tài khoản, mật khẩu và avatar không quay về bản cũ.
-20 tài khoản login/logout thật, tên/avatar/menu đúng; kiểm tra quyền server và chặn kho/xưởng khác: PASS.
- Audit41 bảng,92 FK,63 CHECK, không orphan. Database `alphaone` chính và ba DEV nguồn giữ nguyên trong suốt đồng bộ/kiểm thử/reset.
- Không chạy lại254 ca nghiệp vụ cũ; chỉ chạy chuỗi demo và các kiểm tra bị ảnh hưởng.

## Backup, công cụ và reset

Website cũ được lưu ngoài webroot/Git ở:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\demo-sync-20261026\site-before.zip`

SQL backup + SHA256, snapshot/manifest trước nâng cấp, mapping và journal nằm trong:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m10-20261026\backups\sync-*`

Snapshot hiện hành vẫn là `clean.snapshot.json` / `clean.manifest.json` trong thư mục M10 riêng. Các bản snapshot/baseline cũ được giữ để đối chiếu lịch sử; audit hiện hành dùng `sync-protected-before.json` chụp trước lần đồng bộ được duyệt.

- `SQL/seeds/12_dong_bo_demo.php`: chỉ kết nối alphaone_demo; backup, guard snapshot sạch, đổi mã/tài khoản, cập nhật snapshot và checksum cùng khóa với reset. Không đọc/chép nghiệp vụ từ database chính.
- `SQL/demo/08_m10_deploy.ps1`: đồng bộ source/assets/config tên hiển thị; giữ bảo trì trong lúc deploy; không có cửa sổ đưa cấu hình database chính vào DEMO. Nếu deploy lỗi, giữ bảo trì để kiểm tra.
- `SQL/demo/09_doi_mat_khau_demo.php/.ps1`: đã hỗ trợ đủ20 tài khoản và snapshot mới.
- `tests/m10_demo_e2e.php`: hỗ trợ tên/mã mới, mật khẩu qua stdin (không ghi file rõ).
- `tests/m10_demo_audit.php`: kiểm tra hồ sơ20 tài khoản và baseline đồng bộ mới.

Reset như trước, chỉ áp dụng DEMO:

```powershell
$demoPrivate = 'C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m10-20261026'
& C:\xampp\php\php.exe SQL/demo/08_m10_snapshot_reset.php --action=reset --confirm=alphaone_demo --private-dir=$demoPrivate
```

Đọc `docs/DEMO_ALPHAONE_HUONG_DAN.md` để đi từng bước/nút bấm. Đăng nhập `giamdoc` → **Duyệt kế hoạch sản xuất** → **KHSX0001** để bắt đầu. Giám đốc/Admin vẫn mở báo cáo mặc định; bấm Trang chủ để xem banner mới.
