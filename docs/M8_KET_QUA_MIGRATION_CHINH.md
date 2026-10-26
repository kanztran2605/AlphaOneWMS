# M8 — Migration CSDL chính PASS

Ngày25/10/2026, người dùng phê duyệt rõ ràng áp dụng patch06 lên `alphaone`. Đã thực hiện và dừng tạiM8; không mở ghi nghiệp vụ trên chính.

## Backup, cách ly và trình tự

- Backup cũ `alphaone-before-m8.sql` khớp SHA256 đã công bố: `3CBD80EA1A4D5659B323188BC09EB2B578738A818D17EBAD59AE6D3C463D922A`.
- Tạo backup mới đầy đủ ngay trước DDL: `alphaone-before-apply06.sql`,81.143 byte,41 CREATE TABLE, routines/events/triggers, SHA256 `10B824ADFE939BA539FE88A9935DB6D70660852F2C58F509DF12C302A7BD6AA4`.
- Cả hai file ở `C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m8-20261025\`, ngoài webroot/Git. Không import/restore đè database.
- Diễn tập đúng patch trên DB `alphaone_m8_schema_check_20261025`, chỉ schema41 bảng, không dữ liệu. Kiểm chứng PK/FK/index và khóa trước khi chạy chính; bản này được giữ riêng làm bằng chứng, không kết nối website.
- Website chính vào bảo trì503 tạm thời; kiểm tra không có session ghi/transaction khác. Giữ **LOCK TABLES WRITE đủ41 bảng** trên connection migration, autocommit0 và innodb_table_locks1; connection kiểm chứng khác không đọc được bảng đích. Xác minh khóa vẫn đủ41 bảng sau mỗi DDL. Không thay biến toàn cục hoặc tắt FK/CHECK.
- Chạy chính xác file `SQL/patches/06_m8_alphaone_alignment.proposed.sql`, SHA256 `B9A83746AE44A091876E86C57AB820F72985431035031E077ED53B59968E1548`, với cờ duyệt riêng. Không sửa nội dung patch đã duyệt, không chạy lại03 hoặc patch04/05 dànhDEV.

| Bước | DDL | FK sau bước |
|---|---|---:|
| 1 | Tạm gỡ self-FK maPYCNguon | 90 |
| 2 | PK PhieuYCNhapKho→maPYCN, maPYCNguon cho NULL | 90 |
| 3 | Khôi phục self-FK đúng CASCADE/RESTRICT | 91 |
| 4 | Tạm gỡ FK ChiTietPhieuNhap.maPBN | 90 |
| 5 | PK ChiTietPhieuNhap→maCTPN, maPBN cho NULL | 90 |
| 6 | Khôi phục FK maPBN đúng CASCADE/RESTRICT | 91 |
| 7 | Thêm3 cột LoHang,1 FK kho và1 CHECK | 92 |
| 8 | Thêm qcDuLieu/qcPhienBan và2 CHECK | 92 |

Sau **từng** DDL đều kiểm tra số/định nghĩa FK còn lại, khóa41 bảng, PK theo bước và hash dữ liệu cả41 bảng. Không có lỗi DDL; đủ8/8 bước PASS. Bộ chạy dừng ngay nếu bất kỳ xác minh thất bại và lưu schema thực tế, không chạy mù. Đã diễn tập cơ chế này trước khi áp dụng chính.

Tài liệu đối chiếu vận hành: [MariaDB LOCK TABLES](https://mariadb.com/docs/server/reference/sql-statements/transactions/lock-tables), [DDL implicit COMMIT](https://mariadb.com/docs/server/reference/sql-statements/transactions/sql-statements-that-cause-an-implicit-commit). Không dựa vào ROLLBACK transaction để hoàn tác DDL. Nếu có sự cố về sau, giữ trạng thái/schema log, dừng ghi, restore backup vào DB phục hồi riêng để kiểm chứng trước; không tự restore đè chính hoặc DROP dữ liệu.

## Audit sau migration

- **41 bảng InnoDB,92 FK,63 CHECK**; FK/CHECK bật, không orphan ở bất kỳ FK đơn/ghép, không trùng maPYCN/maCTPN.
- PK PhieuYCNhapKho chính xác(maPYCN), PK ChiTietPhieuNhap chính xác(maCTPN); maPYCNguon và maPBN nullable.
- Đủ LoHang.ngayKhaiBao/slDuKien/maKhoDuKien, PhieuYCNhapKho.qcDuLieu/qcPhienBan cùng kiểu/default/FK/CHECK đúng DEV.
- Metadata cột/index/FK/CHECK khớp DEV đã PASS, ngoại trừ **không thêm index UNIQUE uq_m15_pycn_maPYCN dư thừa** theo phương án duyệt; PK(maPYCN) đã UNIQUE. Giữ nguyên91 FK cũ và thêm1 FK lô→kho.
- **Hash và số lượng dữ liệu cả41 bảng trước/sau giống nhau**, không DML. Giữ nguyên6 tài khoản/mật khẩu/role,11 kho,5 xưởng, phân côngNVQLK→TP01/Quản đốc→XG01. Ba bảng sửa vốn rỗng vẫn rỗng; TonKho chính0 bản ghi.
- Không có KHSX/đơn hàng/QC/điều phối/nhập/tồn hoặc tiêu chí/BOM giả định nào từDEV được đưa sang. Các fixtureDEV_M2 đã có trên chính từ trước giữ nguyên, không xóa hoặc nhập thêm.
- Schema và dữ liệu cả41 bảng `alphaone_dev_m3m7_20261025` vẫn khớp snapshot trướcM8; không thay môi trường đã PASS.
- SQL gốc SHA256 vẫn `656A8BB36DA577DCD09DC1AFC1873B1F7433B3F9D2772C5E98ED8998E1016433`.

## Website và code

Đã gỡ file.htaccess bảo trì tạm, khôi phục trạng thái ban đầu không có root.htaccess. Website chính **http://localhost/AlphaOneWMS/index.php** hoạt động lại.

**6/6 vai trò** login/logout, session, trang mặc định và Navigation khớp22 chức năng. **36 kiểm tra GET M2–M7** theo role đúng200/403; tổng66 kiểm tra HTTP PASS, không lỗi PHP/schema. Hash dữ liệu/schema sau vòngHTTP giống baseline sau migration. Không POST nghiệp vụ hoặc tự tạo dữ liệu để test trên chính.

Giữ nguyên Controller/Model/View, config và chốt chỉ ghiDEV. Hash `Model/mTPDungChung.php` khớp bản đã PASS trênDEV; không cho phép tpTx ghi alphaone. Không kích hoạt `docs/QC_TIEU_CHI.json` giả định.

File thêm/sửa trong lượt áp dụng:

- `SQL/patches/06_m8_apply_checked.php` (mới): bộ chạy CLI whitelist đích, khóa, chạy đúng patch và audit từng DDL; không public quaHTTP.
- `tests/m8_kiem_tra_chi_doc.php`: thêm chế độ dùng lại hàm audit trong bộ chạy, giữ nguyên kiểm thử chỉ đọc/login/logout.
- `docs/M8_KE_HOACH_DONG_BO_CHINH.md`: cập nhật trạng thái, giữ phương án cũ dưới mục lịch sử.
- Tài liệu này (mới): kết quả và bằng chứng. Hai PHP qua `php -l`.

Bằng chứng ngoàiGit cùng thư mục backup: `apply-manifest.json`, `rehearsal/complete.json`, `main/ddl-journal.json`, `main/schema-step-1..8.json`, `main/complete.json`, `post-migration/schema-review.json`, `post-migration/website-results.json`. Không chứa mật khẩu rõ trong báo cáo.

## Điều kiện còn thiếu để vận hành thực tế

1. Chốt chỉ ghiDEV **vẫn giữ nguyên theo yêu cầu**. Muốn ghi M3–M7 trên chính cần một quyết định triển khai riêng; M8 không tự mở.
2. Cần BOM/định mức thật và bộ tiêu chí QC thật có phiên bản/hiệu lực được xác nhận.
3. Cần quan hệ mặt hàng–kho, vị trí/đơn vị sức chứa được xác nhận; số dư mở đầu phải có chứng từ/quy trình hợp lệ. Không dùng430 bútDEV hoặc tự seed tồn.

**M8 migration PASS. Hoàn tất và dừng; không triển khai UC mới hoặc mở ghi nghiệp vụ chính.**
