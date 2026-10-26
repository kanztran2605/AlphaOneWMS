# Lộ trình Codex — Alpha One V2

| Mốc | Công việc | Kết quả cần nghiệm thu | SQL bổ sung |
|---|---|---|---|
| M1 | Nền MVC: login/logout, session, RBAC 22 menu, layout, welcome, admin quản lý tài khoản và gán vai trò | PHP chạy không lỗi, menu đúng, không vượt quyền, mật khẩu băm; chưa nhận PASS đăng nhập end-to-end nếu chưa có tài khoản | **Không sửa SQL** |
| M1.5 | Kiểm tra 41 bảng và script seed role/account, kiểm toán PK/FK có vấn đề | 6 role IDs có thật, tài khoản demo có hash, login 6 vai trò, không mất dữ liệu | `SQL/seeds/...`, `SQL/patches/...` chỉ sau duyệt |
| M2 | Duyệt KHSX (quan trọng nhất): danh sách/chi tiết, Excel, nguồn, tính định mức và tồn, duyệt/từ chối, bổ sung NL, rollback | Đủ Basic/Alt/Exception, không thay đổi `TonKho`, có dữ liệu mẫu hợp lệ | Chỉ tạo patch/fixture cần thiết đã được duyệt |
| M3 | Thêm lô hàng phù hợp nguồn KHSX + mặt hàng | Tạo và chọn được lô; không tạo tồn vật lý | Patch chỉ khi giải quyết xung đột ngày nhập/số lượng/kho |
| M4 | Quản đốc lập yêu cầu nhập thành phẩm | Lập `CHO_KIEM_DINH`, lượng hợp lệ, kho chưa đổi | Không tự thêm trạng thái |
| M5 | QC nhập kết quả trên cùng giao diện chi tiết yêu cầu nhập TP | `slDat + slLoi = slYC`, thông tin lỗi, quyền QC, `CHO_DIEU_PHOI`; nháp cần chốt riêng | Patch QC nháp nếu được duyệt |
| M6 | Điều phối yêu cầu nhập TP | Phân bổ đúng lượng đạt theo kho TP; phần điều phối + NVQLK đúng kho; không đổi tồn | Kiểm tra `PhanBoNhapKho` |
| M7 | NVQLK xác nhận nhập TP | Nhập từng phần, transaction, tăng tồn đúng lô/vị trí, trạng thái đúng, rollback an toàn | Procedure/constraint bổ sung sau khi schema PASS |

Không yêu cầu code cả 7 mốc trong một lần. Mốc M2 cần ưu tiên chất lượng, không chia quá nhiều nhóm chức năng cùng lúc.
