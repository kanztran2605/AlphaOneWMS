# M1.5 — Đề xuất SQL bổ sung và kiểm thử an toàn

> Cập nhật 25/10/2026: đã kích hoạt và kiểm thử 6 tài khoản thật ở lượt sau. Xem [kết quả kích hoạt M1.5](M1_5_KICH_HOAT_TAI_KHOAN.md). Nội dung dưới đây là biên bản lịch sử trước kích hoạt.

Ngày: 25/10/2026. **Chỉ chuẩn bị script; chưa áp dụng migration, seed hoặc fixture. Code ứng dụng M1 giữ nguyên theo xác nhận mới nhất của người dùng.**

## Kết quả kiểm tra database thật

- Server MariaDB 10.4.32, database alphaone, utf8mb4.
- **Đủ 41/41 bảng**: tên bảng thực tế khớp toàn bộ CREATE TABLE trong SQL/alphaone.sql, không chỉ so số lượng.
- 90 FK (92 thành phần cột, bao gồm FK ghép); đã đọc KEY_COLUMN_USAGE, REFERENTIAL_CONSTRAINTS, STATISTICS và SHOW CREATE TABLE.
- VaiTro có đúng sáu mã GD, NVDPK, NVQLK, QC, QUAN_DOC, ADMIN, tất cả HOAT_DONG.
- **Chỉ VaiTro có 6 dòng; 40 bảng còn lại rỗng**, bao gồm TaiKhoan, Kho, Xuong và hai bảng phân công. Không suy luận đây là môi trường DEV chỉ vì bảng rỗng; khi áp dụng vẫn cần xác nhận môi trường.
- Không phát hiện nhóm trùng maPYCN/maCTPN; 14 FK liên quan đều có số dòng mồ côi bằng 0.
- File đặc tả thực tế: docs/reference/8_AlphaOne_ThietKeCSDL.docx. Bảng 20 quy định maPYCN là PK, maPYCNguon là FK tùy chọn; bảng 23 quy định maCTPN là PK, maPN là FK bắt buộc, maPBN là FK tùy chọn.
- Đã đọc AGENTS.md, docs/KIEM_TRA_TRUOC_SQL_BO_SUNG.md và SQL/alphaone.sql. Không sửa lịch sử SQL gốc.

## Hai lỗi PK và phương án sửa

| Bảng | SQL nguồn và schema hiện tại | Đề xuất theo DOCX |
|---|---|---|
| PhieuYCNhapKho | PRIMARY KEY(maPYCN,maPYCNguon); nguồn khai báo maPYCNguon NULL nhưng MariaDB đã buộc NOT NULL | PRIMARY KEY(maPYCN); maPYCNguon VARCHAR(20) NULL DEFAULT NULL |
| ChiTietPhieuNhap | PRIMARY KEY(maCTPN,maPN,maPBN); nguồn khai báo maPBN NULL nhưng MariaDB đã buộc NOT NULL | PRIMARY KEY(maCTPN); maPBN VARCHAR(20) NULL DEFAULT NULL; maPN vẫn NOT NULL |

Không có PK ghép nào khác chứa cột được SQL nguồn khai báo nullable. Các PK ghép khác được giữ nguyên. Đây là bất nhất giữa nguồn thiết kế/SQL và hiệu lực thực tế của PK, không phải MariaDB đang cho NULL trong PK.

Các FK vào PhieuYCNhapKho.maPYCN đang tham chiếu tiền tố của PK ghép. Nếu có nhiều dòng cùng maPYCN nhưng khác maPYCNguon, không thể tự gộp/đổi mã an toàn; migration phải dừng để đối chiếu thủ công. Bản đề xuất kiểm tra điều này trước DDL.

### Đủ 14 FK liên quan

Mọi FK dưới đây hiện dùng **ON UPDATE CASCADE, ON DELETE RESTRICT**. Không có FK từ bảng khác trỏ vào ChiTietPhieuNhap.

| Constraint | Bảng/cột con | Bảng/cột cha |
|---|---|---|
| fk_ChiTietPhieuNhap_maHL | chitietphieunhap.maHL | hangloi.maHL |
| fk_ChiTietPhieuNhap_maLo | chitietphieunhap.maLo | lohang.maLo |
| fk_ChiTietPhieuNhap_maPBN | chitietphieunhap.maPBN | phanbonhapkho.maPBN |
| fk_ChiTietPhieuNhap_maPN | chitietphieunhap.maPN | phieunhapkho.maPN |
| fk_ChiTietPhieuNhap_maVTK | chitietphieunhap.maVTK | vitrikho.maVTK |
| fk_ChiTietYCNhap_maPYCN | chitietycnhap.maPYCN | phieuycnhapkho.maPYCN |
| fk_PhanBoNhapKho_maPYCN | phanbonhapkho.maPYCN | phieuycnhapkho.maPYCN |
| fk_PhieuNhapKho_maPYCN | phieunhapkho.maPYCN | phieuycnhapkho.maPYCN |
| fk_PhieuYCNhapKho_maCTKHSX | phieuycnhapkho.maCTKHSX | chitietkhsx.maCTKHSX |
| fk_PhieuYCNhapKho_maDBS | phieuycnhapkho.maDBS | donbosungnl.maDBS |
| fk_PhieuYCNhapKho_maNCC | phieuycnhapkho.maNCC | nhacungcap.maNCC |
| fk_PhieuYCNhapKho_maPYCNguon | phieuycnhapkho.maPYCNguon | phieuycnhapkho.maPYCN |
| fk_PhieuYCNhapKho_maTKLap | phieuycnhapkho.maTKLap | taikhoan.maTK |
| fk_PhieuYCNhapKho_maTKQC | phieuycnhapkho.maTKQC | taikhoan.maTK |

Tự tham chiếu fk_PhieuYCNhapKho_maPYCNguon được tính một lần trong 14 FK. Các FK ghép fk_PBN_phieu_dong và fk_PBX_phieu_dong trỏ tới bảng chi tiết khác; bản vá không thay đổi chúng.

### Cách bản migration bảo toàn dữ liệu

1. Chỉ đọc để kiểm tra đúng 14 chữ ký FK, khóa cũ, 0 nhóm mã trùng và 0 dòng mồ côi; FK/CHECK phải đang bật.
2. Thêm UNIQUE uq_m15_pycn_maPYCN(maPYCN) làm index trung gian để giữ đích tham chiếu của các FK từ bảng khác. Giữ index này sau khi sửa.
3. Trong một ALTER trên PhieuYCNhapKho: bỏ/tạo lại đúng self-FK, thay PK, trả maPYCNguon về nullable. Không đổi giá trị dữ liệu.
4. Chỉ khi bảng nguồn đã đúng, trong một ALTER trên ChiTietPhieuNhap: bỏ/tạo lại đúng FK maPBN, thay PK, trả maPBN về nullable. Giữ các FK khác và index maPN hiện có.
5. Audit lại tất cả PK/FK/nullability và so hash dữ liệu trước/sau. Không có UPDATE/DELETE, không dùng IGNORE, không tự đổi mã, không tắt FOREIGN_KEY_CHECKS/CHECK.

File 01_pk_nullable.proposed.sql mặc định chỉ SELECT thông báo. Biến ALPHAONE_M15_TARGET_DB chọn đúng tên DB copy đã được duyệt; nếu không đặt thì mặc định alphaone. DDL chỉ được chọn khi biến session ALPHAONE_M15_APPROVED có đúng giá trị PK_NULLABLE_V1 và các tiền điều kiện đạt. Script không tự nhận việc thiếu chốt là PASS.

**Chưa kiểm chứng thực thi ALTER hoặc rollback trên DB copy** vì chưa được duyệt thay đổi cấu trúc. PREPARE chỉ xác nhận cú pháp, không chứng minh FK/DDL sẽ thực thi thành công.

## Seed DEV đã chuẩn bị

Dùng PHP CLI để tạo password_hash lúc ghi, thay vì chia sẻ SQL chứa mật khẩu/hash cố định:

| Vai trò | maTK | Tên đăng nhập | Phân công |
|---|---|---|---|
| GD | DEV_TK_GD | dev_gd | Không gán kho/xưởng |
| NVDPK | DEV_TK_NVDPK | dev_nvdpk | Chỉ DEV_KHO_TP01 |
| NVQLK | DEV_TK_NVQLK | dev_nvqlk | Chỉ DEV_KHO_TP01 |
| QC | DEV_TK_QC | dev_qc | Không gán kho/xưởng |
| QUAN_DOC | DEV_TK_QUAN_DOC | dev_quan_doc | Chỉ DEV_XUONG01 |
| ADMIN | DEV_TK_ADMIN | dev_admin | Không cần gán tràn lan; toàn quyền theo CSV M1 |

- Mỗi tài khoản mới có HOAT_DONG; password_hash(PASSWORD_DEFAULT), không MD5/plaintext trong DB.
- Tạo đúng một kho THANH_PHAM mang nhãn DEV và một xưởng mang nhãn DEV; thêm 2 dòng PhanCongKho và 1 dòng PhanCongXuong. Không tạo ViTriKho, LoHang, TonKho, chứng từ hoặc kế hoạch.
- Khi sáu vai trò đã tồn tại như DB hiện tại, lần áp dụng đầu dự kiến thêm **11 dòng**: 6 tài khoản + 1 kho + 1 xưởng + 3 phân công. Không đổi sáu vai trò.
- Seed mặc định chỉ SELECT. Chỉ --apply cùng --env=DEV, backup không trống và file bí mật hợp lệ mới vào transaction.
- Nếu DB có chứng từ/nghiệp vụ, tài khoản/kho/xưởng/phân công ngoài tập DEV dự kiến, script từ chối áp dụng. Không dùng script bootstrap này để trộn demo vào dữ liệu thật.
- Chạy lại cùng file bí mật trên tập DEV chưa bị thay đổi: giữ nguyên tài khoản, hash, ngày tạo, vai trò, kho/xưởng và phân công; chỉ thêm dòng còn thiếu. Không INSERT IGNORE/REPLACE/UPDATE/DELETE.
- Trùng mã/tên, tài khoản đã khóa/đổi mật khẩu hoặc tài nguyên đã thay thông tin: dừng, không mở khóa/đặt lại mật khẩu/ghi đè. Một transaction cho toàn bộ seed, rollback nếu lỗi; advisory lock ngăn hai lần seed này chạy đồng thời. Khi chạy cần ngừng các nguồn ghi khác.
- Generator sinh sáu mật khẩu độc lập bằng random_bytes, lưu bằng chế độ tạo file mới (x), không ghi đè file. Không in mật khẩu/hash ra terminal.
- File bí mật/backup phải nằm ngoài toàn bộ htdocs và ngoài Git checkout. Windows cần đặt trong thư mục riêng của người chạy với ACL phù hợp; script không tự sửa quyền Windows.
- File JSON bí mật chỉ dùng cục bộ, không commit/chia sẻ hoặc đặt trong SQL. Một file có sáu mật khẩu thử chưa dùng seed được tạo riêng ngoài webroot để kiểm thử generator; không phải tài khoản đã được tạo.
- PhanCongKho có thể chứa NVDPK theo schema. Seed chỉ tạo liên kết dữ liệu; **không sửa cơ chế RBAC hoặc phạm vi NVDPK của code M1**.
- Theo xác nhận mới, **không bật lưu Admin trên giao diện**: Admin vẫn có menu/quyền theo CSV M1, nhưng tạo/sửa/khóa/phân công trên UI tiếp tục chỉ kiểm tra biểu mẫu. Seed CLI là thao tác bảo trì riêng, không phải đăng ký public.

## Backup và khôi phục

Bản sao lưu đã tạo chỉ đọc, ngoài webroot:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m15\alphaone-before-m15.sql`

SHA-256: e0ee463729016d321c85370a3494f52878bb52a70e47e5b127b3682c67179142

Dấu vân tay toàn bộ dữ liệu/schema/FK được lưu cùng thư mục để đối chiếu trước/sau. Không sao chép backup hoặc bí mật vào repository.

Lệnh tạo backup mới trước mỗi lần áp dụng, ví dụ với XAMPP hiện tại:

~~~powershell
& 'C:\xampp\mysql\bin\mysqldump.exe' --host=127.0.0.1 --user=root --single-transaction --skip-lock-tables --routines --triggers --events --hex-blob --skip-add-drop-table --result-file='C:\DUONG_DAN_RIENG\alphaone-before.sql' alphaone
~~~

Chọn file mới chưa tồn tại, trong thư mục riêng ngoài htdocs. Nếu DB dùng mật khẩu khác, dùng cơ chế nhập mật khẩu/cấu hình client riêng; không ghi mật khẩu vào lệnh hoặc SQL chia sẻ.

ALTER TABLE có implicit commit, không được hứa dùng ROLLBACK để đảo migration. Nguồn: [MariaDB implicit commit](https://mariadb.com/docs/server/reference/sql-statements/transactions/sql-statements-that-cause-an-implicit-commit), [ALTER TABLE](https://mariadb.com/docs/server/reference/sql-statements/data-definition/alter/alter-table).

Nếu lỗi sau một bước DDL: giữ ứng dụng dừng ghi, audit trạng thái và dữ liệu, không chạy tiếp bằng --force. Phục hồi chuẩn là restore backup vào **DB copy rỗng được duyệt**, kiểm tra rồi quyết định chuyển kết nối; không import đè vào DB có dữ liệu, không DROP/DELETE DB/bảng hiện có. Backup không dùng --databases nên không ép USE alphaone khi restore sang bản copy.

File 02_rollback_pk_nullable.proposed.sql chỉ là phương án đảo PK/nullability có điều kiện, có chốt riêng PK_NULLABLE_V1_ROLLBACK. Từ chối đảo nếu đã có NULL hợp lệ ở maPYCNguon/maPBN; không thay NULL bằng mã giả. Giữ index duy nhất trung gian, nên không phục hồi schema byte-for-byte. Chưa chạy rollback.

Seed đang trong transaction lỗi sẽ rollback toàn bộ. Sau khi seed đã COMMIT, không có script xóa dữ liệu tự động; nếu cần bỏ bản seed, dùng bản copy từ backup. Không DELETE tài khoản/phân công và không ghi đè để “chạy lại”.

## Thứ tự chạy

**Các lệnh APPLY dưới đây chỉ là hướng dẫn sau khi người dùng duyệt. Chưa chạy trong lượt này.**

1. Kiểm tra DB đích và đọc 00_kiem_tra_m15.sql; backup mới.
2. Sau duyệt, DBA tạo bản copy DEV riêng từ backup, ví dụ alphaone_dev_m15. Công cụ không tự CREATE DATABASE/import schema. Không import lại SQL gốc lên DB đang dùng.
3. Sau duyệt, thử migration trên bản copy, audit và so hash dữ liệu/FK. Chưa chứng minh thành công ở bước này thì không chạy lên alphaone.
4. Sinh file bí mật riêng và seed trên bản DEV đã xác nhận. Kiểm tra lần 1, chạy lại cùng lệnh để chứng minh idempotent (dự kiến 0 dòng mới). Chỉ sau khi được duyệt đích alphaone mới áp dụng tương tự tại đó.
5. Khi ứng dụng XAMPP trỏ đúng DB đã seed, chạy kiểm thử sáu tài khoản. Bộ kiểm HTTP hiện nhắm http://localhost/AlphaOneWMS/index.php, nên không dùng nó để đánh giá một DB copy mà ứng dụng chưa trỏ tới.
6. Fixture M2 chỉ được đề xuất trong docs/M2_FIXTURE_DE_XUAT.md; chưa có script INSERT fixture.

Các lệnh chỉ đọc có thể kiểm tra ngay từ C:\xampp\htdocs\AlphaOneWMS:

~~~powershell
& 'C:\xampp\mysql\bin\mysql.exe' --host=127.0.0.1 --user=root --database=alphaone --execute="source SQL/patches/00_kiem_tra_m15.sql;"
& 'C:\xampp\php\php.exe' SQL/seeds/01_seed_dev.php --dry-run
~~~

**Chỉ sau duyệt** — ví dụ migration trên DB copy đã tồn tại, cùng một connection đặt cả đích và chốt:

~~~powershell
& 'C:\xampp\mysql\bin\mysql.exe' --host=127.0.0.1 --user=root --database=alphaone_dev_m15 --init-command="SET @ALPHAONE_M15_TARGET_DB='alphaone_dev_m15', @ALPHAONE_M15_APPROVED='PK_NULLABLE_V1'" --execute="source SQL/patches/01_pk_nullable.proposed.sql;"
~~~

Sinh mật khẩu riêng rồi seed bản DEV, **chỉ sau duyệt**:

~~~powershell
$taskPrivateDir = Join-Path $env:USERPROFILE 'AlphaOne-private'
New-Item -ItemType Directory -Path $taskPrivateDir -Force
& 'C:\xampp\php\php.exe' SQL/seeds/01_seed_dev.php "--generate-credentials=$taskPrivateDir\credentials-dev.json"
& 'C:\xampp\php\php.exe' SQL/seeds/01_seed_dev.php --apply --env=DEV --database=alphaone_dev_m15 "--backup=$taskPrivateDir\alphaone-dev-before.sql" "--credentials=$taskPrivateDir\credentials-dev.json"
~~~

Tham số --backup phải trỏ tới bản backup thực tế của DB đích đã tạo/kiểm chứng, không phải một file SQL rỗng hoặc file giả. Script chỉ kiểm tra tồn tại/không trống; người chạy chịu trách nhiệm xác nhận backup đúng đích và có thể khôi phục. Không tự chạy vào PROD bằng cách chỉ đổi nhãn --env.

Kiểm thử khi **alphaone của ứng dụng** đã được seed theo phê duyệt:

~~~powershell
& 'C:\xampp\php\php.exe' SQL/seeds/02_kiem_tra_tai_khoan.php "--credentials=$taskPrivateDir\credentials-dev.json"
~~~

Script kiểm SELECT/hash, login/logout thật, session ID, trang mặc định, số menu, 132 cặp quyền URL và mã kho/xưởng ngoài phân công. Chỉ gửi mật khẩu đến URL localhost cố định, không theo redirect ra ngoài. Không tạo/khóa tài khoản hoặc ghi nghiệp vụ.

URL mở bằng trình duyệt: http://localhost/AlphaOneWMS/index.php?page=login. Sau seed: dev_gd/dev_admin vào bao_cao_nxt; bốn tài khoản còn lại vào Welcome. Lấy mật khẩu trong file riêng, không có mật khẩu mặc định trong source.

## PASS / chưa kiểm

| Kiểm tra | Kết quả |
|---|---|
| 41 tên bảng, sáu role, kiểm đếm dữ liệu và PK/FK trên DB thật | PASS |
| 14 FK liên quan, trùng mã và dòng mồ côi | PASS — 14/14 khớp, 0 trùng, 0 mồ côi |
| PHP syntax | PASS — 3/3 script mới, 72/72 file PHP toàn dự án |
| Seed --dry-run và migration/rollback ở chế độ chưa duyệt | PASS — chỉ đọc/SELECT, không DDL/DML |
| Chốt CLI, generator, không ghi đè file, đường dẫn ngoài webroot và đối chiếu nguồn | PASS — 13 kiểm tra |
| Cú pháp 5 câu ALTER trong forward/rollback | PASS PREPARE/DEALLOCATE; không EXECUTE |
| Chặn công cụ qua HTTP | PASS — 4 URL trả 403 |
| Dữ liệu/schema/FK trước và sau toàn bộ kiểm thử | PASS — 41 bảng giữ nguyên |
| Code ứng dụng M1 và SQL/alphaone.sql | PASS — dấu vân tay mọi file cũ giữ nguyên |
| Áp dụng migration/rollback thật, toàn vẹn khi DDL thực thi | CHƯA KIỂM — chờ duyệt |
| Seed lần 1/lần 2 và idempotency trên DB | CHƯA KIỂM — chờ duyệt seed |
| Login/logout sáu tài khoản thật | CHƯA KIỂM — TaiKhoan vẫn 0 dòng |
| Admin tạo/khóa trên giao diện | Giữ chế độ M1 theo xác nhận, không bật ghi |
| M2/Excel/fixture/tồn kho | Chỉ đề xuất; chưa triển khai hoặc chèn |

Lệnh cú pháp:

~~~powershell
Get-ChildItem SQL/seeds -Filter *.php | ForEach-Object { & 'C:\xampp\php\php.exe' -l $_.FullName }
~~~

## File mới trong M1.5

- SQL/patches/00_kiem_tra_m15.sql — audit chỉ đọc.
- SQL/patches/01_pk_nullable.proposed.sql — migration có chốt, chưa chạy DDL.
- SQL/patches/02_rollback_pk_nullable.proposed.sql — phương án đảo có điều kiện, chưa chạy.
- SQL/patches/.htaccess — chặn truy cập HTTP vào công cụ.
- SQL/seeds/m15_cli.php — hàm CLI/mysqli, kiểm đường dẫn bí mật.
- SQL/seeds/01_seed_dev.php — generator, dry-run, seed transaction có điều kiện.
- SQL/seeds/02_kiem_tra_tai_khoan.php — kiểm chứng DB và tài khoản HTTP sau seed.
- SQL/seeds/.htaccess — chặn truy cập HTTP vào seed/bí mật.
- docs/M1_5_DE_XUAT_VA_KIEM_THU.md — biên bản và thứ tự chạy.
- docs/M2_FIXTURE_DE_XUAT.md — fixture đề xuất, không INSERT.

Không sửa Controller, Model, View, index.php, config.php, CSS, CSV hay SQL/alphaone.sql. Không thêm bảng/lớp nghiệp vụ.

**Điểm cần duyệt tiếp:** có chấp thuận phương án PK đơn theo DOCX và kế hoạch seed DEV trên đích cụ thể hay không. Phải thử trên bản copy trước; không có thay đổi cấu trúc/dữ liệu thực tế trong lượt chuẩn bị này.
