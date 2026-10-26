# M8 — Phương án đã phê duyệt và thực hiện

**Cập nhật 25/10/2026:** người dùng đã phê duyệt patch06; đã áp dụng đủ8 DDL, audit và website PASS. Xem [kết quả migration chính](M8_KET_QUA_MIGRATION_CHINH.md). Nội dung bên dưới giữ lại như phương án/lịch sử **trước khi thực hiện**, không phải trạng thái hiện tại. Không chạy lại migration trên DB đã hoàn tất.

## Phương án trước phê duyệt — lịch sử

Kiểm tra ngày 25/10/2026, MySQL localhost MariaDB10.4.32. **Chưa chạy bất kỳ DDL/DML nào trên alphaone.** Không sửa code MVC, config, patch03/04/05 hoặc SQL gốc; không sao chép dữ liệu từ DEV.

## Schema còn thiếu

Đối chiếu metadata cột/index/FK/CHECK của đủ41 bảng với `alphaone_dev_m3m7_20261025`: chỉ khác **LoHang, PhieuYCNhapKho, ChiTietPhieuNhap**. Cả ba bảng chính hiện rỗng. Main có91 FK, không orphan toàn bộ FK (kể cả FK ghép); FK/CHECK bật; không trùng maPYCN hoặc maCTPN.

| Patch | Hiện trạng chính | Đề xuất |
|---|---|---|
| 03 | `KeHoachSX.maTKXL VARCHAR(20) NULL` và FK đến TaiKhoan.maTK, UPDATE CASCADE/DELETE RESTRICT đã đúng DEV | **Bỏ qua**, không chạy lại |
| 05 | PYCN có PK(maPYCN,maPYCNguon), maPYCNguon đang NOT NULL; CTPN có PK(maCTPN,maPN,maPBN), maPBN đang NOT NULL | Đổi thành PK(maPYCN), PK(maCTPN); hai cột tùy chọn cho NULL, giữ nguyên dữ liệu/FK |
| 04 | Chưa có metadata lô hoặc QC nháp/phiên bản | Thêm đúng5 cột,1 FK,3 CHECK như DEV |

Năm cột thêm: `LoHang.ngayKhaiBao DATE NULL`, `slDuKien DECIMAL(18,3) NULL`, `maKhoDuKien VARCHAR(20) NULL`; `PhieuYCNhapKho.qcDuLieu LONGTEXT NULL`, `qcPhienBan INT NOT NULL DEFAULT0`. CHECK: lượng dự kiến NULL hoặc>0, QC JSON NULL hoặc hợp lệ, phiên bản>=0. FK maKhoDuKien→Kho.maKho, UPDATE CASCADE/DELETE RESTRICT.

Có14 định nghĩa FK liên quan đến hai bảng đổi PK, đều đã đọc/đối chiếu. Chỉ tạm gỡ rồi khôi phục self-FK `fk_PhieuYCNhapKho_maPYCNguon` và `fk_ChiTietPhieuNhap_maPBN` để phù hợp MariaDB; các FK khác giữ nguyên. Giữ91 FK hiện có và thêm1 FK lô→kho, kỳ vọng tổng92 FK và vẫn41 bảng. Không thêm trạng thái, bảng hoặc dữ liệu nghiệp vụ.

DEV có index UNIQUE `uq_m15_pycn_maPYCN` từ lần migration M1.5 trước; index này dư vì PK(maPYCN) đã UNIQUE. Đề xuất **không sao chép index dư**, nên không yêu cầu hash DDL giống DEV tuyệt đối ở index này.

## Backup đã hoàn thành

- File đầy đủ ngoài webroot/Git: `C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m8-20261025\alphaone-before-m8.sql`.
- Dùng mysqldump `--single-transaction --routines --events --triggers --hex-blob --default-character-set=utf8mb4`; exit0, **81.143 byte**, đủ **41 CREATE TABLE**.
- SHA256: `3CBD80EA1A4D5659B323188BC09EB2B578738A818D17EBAD59AE6D3C463D922A`.
- Chưa thực hiện thử restore; không import/ghi đè DB chính. Phải tạo backup mới ngay trước migration nếu được duyệt vào thời điểm khác.

## Phương án để duyệt

File riêng **`SQL/patches/06_m8_alphaone_alignment.proposed.sql` — CHƯA CHẠY** chuyển đúng phần thiếu tương đương05 rồi04 sang chính. Không sửa/rút bỏ chốt DEV trong patch04/05 gốc. File06 mặc định bỏ qua DDL; chỉ cho alphaone khi người vận hành có phê duyệt đặt cờ riêng, đủ41 bảng, FK/CHECK bật, ba bảng đích vẫn rỗng và PK/FK ở trạng thái đã biết.

Sau khi người dùng chấp thuận:

1. Dừng mọi nguồn ghi website/CLI/phpMyAdmin; audit lại schema, dữ liệu rỗng, PK trùng, FK và CHECK; nếu khác snapshot thì dừng đề xuất lại.
2. Backup mới đầy đủ, lưu checksum và snapshot hash dữ liệu38 bảng không đổi.
3. Thực hiện phầnPK/FK trước rồi thêm5 cột/FK/CHECK. Tách DROP/ADD FK để tránh errno121 từng gặp trênDEV. Chạy batch tuần tự, **không --force**, không tắt foreign_key_checks/check_constraint_checks.
4. Audit sau:41 bảng,92 FK/no orphan, baPK/nullable/cột/CHECK đúng, dữ liệu38 bảng khác cùng tài khoản/role/kho/xưởng/phân công giữ nguyên; TonKho vẫn0 nếu chưa có thao tác vận hành được duyệt. Bỏ qua index UNIQUE dư nêu trên.
5. Kiểm tra website bằng GET/login/logout trước khi mở lại ghi; chỉ mở chức năng vận hành khi đủ dữ liệu xác nhận.

**Rủi ro:** hiện không thấy xung đột dữ liệu vì ba bảng đích rỗng. Tuy nhiên ALTER TABLE của MariaDB implicit COMMIT, không thể hứa rollback cả migration bằng transaction. Có thể bị ngắt giữa các lệnh FK hoặc có ghi đồng thời. Khi lỗi phải dừng ghi, lưu hiện trạng và audit/repair theo bước đã chạy; không tự chạy lại cả script hoặc restore đè database. Nếu cần phục hồi, trước hết restore backup vào DB phục hồi riêng để đối chiếu; chỉ thay thế DB chính khi được phê duyệt. Không DROP database/bảng, không xóa dữ liệu để vượt lỗi.

## Website chính và dữ liệu giữ nguyên

Đã kiểm tra thật `http://localhost/AlphaOneWMS/index.php` bằng credentials cục bộ, không in mật khẩu. **6/6 vai trò** login/logout và hủy session đúng; GD/Admin vào báo cáoN–X–T, bốn vai trò khác vào Welcome. Navigation khớp CSV22 chức năng. **36 kiểm tra GET M2–M7** theo role trả đúng200/403, không lỗi schema/PHP; tổng66 kiểm tra HTTP PASS. Chưa gọi POST nghiệp vụ hoặc thử ghi trên chính.

Hash dữ liệu/schema cả41 bảng alphaone và cả41 bảng DEV trước/sau kiểm tra **giống nhau**. Giữ6 tài khoản/mật khẩu/vai trò,11 kho,5 xưởng; NVQLK→TP01, Quản đốc→XG01; NVDPK không bị gán thêm kho. TonKho chính đang0 bản ghi, không sao chép430 bútDEV.

Main đã có từ trước3 đơn hàng và4 KHSX nhãnDEV_M2 (2 CHO_DUYET,2 TU_CHOI), cùng các danh mục liên quan. Giữ nguyên, không xóa/ghi đè hoặc nhập thêm fixture. Không chuyển QC/điều phối/phiếu nhập, BOM giả định, tiêu chí QC giả định hoặc quan hệ SP01–TP02 từDEV.

**Schema chưa đủ để đưa vào vận hành ngay:**

- `Model/mTPDungChung.php::tpTx()` hiện chỉ cho ghi DB DEV. Giữ nguyên trong lượt này; việc cho phép website chính ghi cần thay đổi cấu hình/chốt triển khai được xem xét sau khi schema được duyệt, không phải thay quy tắc nghiệp vụ.
- Chưa có bộ tiêu chí QC thật được xác nhận (`docs/QC_TIEU_CHI.json` không có trên chính); không kích hoạt file giả địnhDEV.
- DinhMucNL, TonKho, KhoMatHang, ViTriKho hiện chưa có dữ liệu. Cần BOM thật, quy tắc mặt hàng–kho, vị trí/đơn vị sức chứa và số dư mở đầu có chứng từ/quy trình hợp lệ. Không tự tạo trongM8; dữ liệu này phải được xác nhận riêng.

## File và bằng chứng

- Thêm `tests/m8_kiem_tra_chi_doc.php`: chỉ SELECT/SHOW và HTTP GET/login/logout; snapshot hash trước/sau, đối chiếu schema và kiểm tra6 vai trò. `php -l` PASS.
- Thêm file06 đề xuất và tài liệu này; không sửa logic M1–M7.
- Bằng chứng riêng ngoàiGit cùng thư mục backup: `schema-review.json`, `main-before.json`, `dev-before.json`, `website-results.json`. Không chứa mật khẩu rõ trong báo cáo.
- SQL gốc giữ SHA256 `656A8BB36DA577DCD09DC1AFC1873B1F7433B3F9D2772C5E98ED8998E1016433`.

**Cần người dùng phê duyệt:** áp dụng file06 lên alphaone cho đúng3 bảng, tương đương phần thiếu của04/05; bỏ qua03, không DML, không sao chép dữ liệuDEV, không đổi41 bảng. SQL đề xuất chưa được thực thi hoặc thử trên DB chính. **Dừng chờ phê duyệt migration chính.**
