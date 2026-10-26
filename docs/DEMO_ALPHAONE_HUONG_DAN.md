# Hướng dẫn DEMO Alpha One — M10

> Đã đồng bộ giao diện bản chính: banner mới, avatar riêng, tên hiển thị và20 tài khoản. Danh sách đầy đủ nằm ở `docs/TAI_KHOAN_DEMO.csv`. Mã hiện hành: **DH0001 → KHSX0001 → LO0001**, vị trí **VTTP0101**. Tài khoản dùng xuyên suốt: `giamdoc`, `dieuphoi`, `quandocxg1`, `qc`, `quanlykhotp1`; Admin là `admin`.

> Snapshot/reset đã được nâng cấp cùng danh sách mới. Không chạy lại seed M10 cũ `08_m10_prepare_demo.php`; file này được giữ để lưu lịch sử và sẽ chặn nếu nhận ra hồ sơ mới. Công cụ đồng bộ hiện hành là `SQL/seeds/12_dong_bo_demo.php`, chỉ chạy khi DEMO đang ở snapshot sạch và cần nhận mật khẩu qua stdin. Dữ liệu giả định chỉ nằm trong DEMO.

## 1. Mở đúng môi trường

Trong XAMPP Control Panel, bấm **Start** riêng Apache và MySQL nếu chưa chạy. Mở:

**http://localhost/AlphaOneWMS/demo/site/index.php**

URL trên đã kiểm tra bằng HTTP và trình duyệt thực tế. Database là **alphaone_demo**; đầu trang có cảnh báo DEMO. Không dùng URL gốc `/AlphaOneWMS/index.php` cho kịch bản này. Website DEMO có phiên đăng nhập riêng, múi giờ Việt Nam và vẫn kiểm tra quyền/CSRF.

Nên mở rộng cửa sổ trình duyệt trên desktop. Nếu bảng rộng, kéo thanh cuộn ngang của bảng; menu ở bên trái khi màn hình đủ rộng. Khi chuyển vai trò, bấm **Đăng xuất** ở đầu trang rồi đăng nhập tài khoản kế tiếp.

| Vai trò | Tên đăng nhập | Dùng trong lượt demo |
|---|---|---|
| Giám đốc | `giamdoc` | Duyệt KHSX |
| Nhân viên điều phối | `dieuphoi` | Thêm lô, điều phối nhập |
| Quản đốc | `quandocxg1` | Lập yêu cầu nhập thành phẩm |
| QC | `qc` | Lưu nháp, hoàn tất kiểm định |
| Nhân viên quản lý kho | `quanlykhotp1` | Nhập 60 rồi 30 bút |
| Admin | `admin` | Có đầy đủ quyền, vẫn tuân thủ ràng buộc |

Dùng mật khẩu DEMO mới đã được đổi riêng theo yêu cầu sau M10. Tên đăng nhập vẫn giữ nguyên; mật khẩu trong database chính/DEV không đổi. Tài liệu này không chứa mật khẩu. File credentials cũ dành cho các môi trường nguồn không còn dùng để đăng nhập DEMO; không đưa credentials vào slide hoặc chia sẻ cùng source.

Giám đốc/Admin sau đăng nhập mở báo cáo N–X–T; đây vẫn là khung báo cáo M1, không dùng để chứng minh số tồn trong demo. Bốn vai trò còn lại mở Welcome. Chọn chức năng cụ thể ở sidebar.

## 2. Dữ liệu nguồn và điểm bắt đầu

| Nội dung | Giá trị |
|---|---|
| Khách hàng | `KH0001` — Khách hàng minh họa Alpha One |
| Đơn hàng / chi tiết | `DH0001` / `CTDH0001` |
| KHSX / nội dung | `KHSX0001` / `CTKHSX0001` |
| Sản phẩm / số lượng | `SP01` / **100 bút** |
| Xưởng / kho | `XG01` / `TP01` |
| Vị trí nhập | `VTTP0101` |
| Mã lô sẽ tự nhập ở bước 2 | `LO0001` |

Snapshot sạch có KHSX **CHO_DUYET**, chưa có lô `LO0001`, chưa có yêu cầu/QC/điều phối/phiếu nhập của kịch bản. Mã YC, nhóm điều phối và phiếu nhập do ứng dụng sinh sau mỗi lần thao tác; hãy dùng mã mới hiện trên màn hình, không tìm lại mã từ lượt thử cũ.

Ngày lập/đặt của snapshot: **26/10/2026**; thời gian kế hoạch **27/10–02/11/2026**, hạn giao **25/11/2026**. Ngày khai báo lô điền ngày hiện tại của máy, không điền ngày tương lai. Đây là tình huống mô phỏng, không phải hồ sơ sản xuất thật.

Quan hệ chính thức sử dụng: **SP01 → XG01 → TP01**. Không có ngoại lệ SP01–TP02. `quandocxg1` phụ trách XG01, `quanlykhotp1` phụ trách TP01. Điều phối được kiểm tra quyền theo thiết kế hiện có, không gán thêm mọi kho cho tài khoản.

## 3. Bước 1 — Giám đốc duyệt kế hoạch

1. Đăng nhập `giamdoc`; ở sidebar chọn **Kế hoạch sản xuất → Duyệt kế hoạch sản xuất**.
2. Trong **Danh sách kế hoạch**, tìm `KHSX0001` rồi bấm **Xem chi tiết**.
3. Kiểm tra SP01, XG01, 100 bút, đơn `DH0001`; xem bảng **Định mức theo sản phẩm** và **Nhu cầu nguyên liệu tại thời điểm xem**.
4. Kéo xuống bấm **Duyệt kế hoạch**. Không cần import lại Excel: kế hoạch nguồn đã được chuẩn bị chờ duyệt.
5. Mở lại **Xem chi tiết**: trạng thái phải là **Sẵn sàng sản xuất / SAN_SANG_SX**, có người xử lý `giamdoc` và thời gian xử lý. Tồn kho nguyên liệu và thành phẩm không thay đổi ở bước duyệt.

Không duyệt/từ chối lại kế hoạch đã xử lý. Muốn làm lại từ đầu, dùng reset toàn bộ DEMO ở mục 10.

## 4. Bước 2 — Điều phối thêm lô thành phẩm

Đăng xuất, đăng nhập `dieuphoi`. Chọn **Hàng hóa và tra cứu → Quản lý lô hàng (Thêm, Tra cứu, Cập nhật, Xóa)**. Ở khung **Thêm lô**, nhập:

| Trường trên form | Chọn/nhập |
|---|---|
| Mã lô | `LO0001` |
| Hàng hóa | `SP01` — Bút thân tròn trơn nhựa – Đầu bi tiêu chuẩn – Dầu |
| Ngày nhập khai báo | Ngày hiện tại, không ở tương lai |
| Lượng khai báo/dự kiến | `100` |
| Kho dự kiến | `TP01` — Kho bút nhựa bấm |
| KHSX nguồn (bắt buộc với thành phẩm) | `KHSX0001 / SP01 / 100.000` |

Bấm **Lưu khai báo lô**. Kiểm tra lô vừa tạo xuất hiện trong **Danh sách lô**, gắn đúng SP01/KHSX/TP01, lượng dự kiến 100. Tạo lô chỉ là nhận dạng; trạng thái “Đang lưu kho” của lô không có nghĩa đã tăng tồn.

## 5. Bước 3 — Quản đốc lập yêu cầu 100 bút

Đăng xuất, đăng nhập `quandocxg1`. Chọn **Nhập – xuất kho → Lập phiếu yêu cầu nhập thành phẩm**.

1. Ở **Nội dung sản xuất thuộc phạm vi phụ trách**, bấm liên kết `KHSX0001 / DH0001` nếu chưa được chọn.
2. Trong **Chọn nội dung và lô của KHSX0001**, chọn **Nội dung sản xuất** `CTKHSX0001 / KHSX0001 / SP01 / XG01`.
3. Chọn **Lô thành phẩm** `LO0001`.
4. Nhập **Số lượng thực tế đã hoàn thành cần bàn giao** = `100`.
5. Tích **Tôi xác nhận lượng bàn giao đã thực tế hoàn thành…**; trong buổi demo đây là xác nhận mô phỏng.
6. Bấm **Lập phiếu gửi QC**.

Ghi lại mã phiếu `YC...` mới. Bấm mã trong **Phiếu yêu cầu theo phạm vi** để xem lại. Kết quả: **CHO_KIEM_DINH**, 100 bút, nguồn đúng lô/KHSX/đơn hàng; tồn chưa tăng. Không lập thêm phiếu cho cùng 100 bút.

## 6. Bước 4 — QC: 90 đạt, 10 lỗi

Đăng xuất, đăng nhập `qc`. Chọn **Kiểm định và kiểm kê → Ghi nhận kết quả kiểm định thành phẩm** rồi bấm mã `YC...` vừa lập. Phần thông tin nguồn dùng cùng bố cục với Quản đốc; QC chỉ nhập kết quả khi **CHO_KIEM_DINH**.

Trong bảng nhóm kết quả, chọn cùng chi tiết/lô `LO0001` cho cả hai nhóm:

| Trường | Nhóm 1 | Nhóm 2 (bấm **Thêm nhóm**) |
|---|---|---|
| Loại kết quả | Đạt | Lỗi |
| Số lượng | `90` | `10` |
| Ngoại quan DEMO | Đạt | Không đạt |
| Nét mực DEMO | Đạt | Đạt |
| Cơ chế bấm DEMO | Đạt | Đạt |
| Mã lỗi | Để trống | `LOI_NQ01` |
| Mô tả lỗi | Để trống | `DEMO vỏ trầy xước` |

Điền **Ghi chú kiểm định**: `GIẢ ĐỊNH DEMO — 90 đạt, 10 lỗi; không phải kiểm định thực tế`.

1. Bấm **Lưu nháp**. Thông báo xác nhận đã lưu nháp; phiếu vẫn **CHO_KIEM_DINH**.
2. Rời danh sách rồi mở lại mã phiếu: hai nhóm và nội dung lỗi vẫn còn.
3. Bấm **Hoàn tất và xác nhận QC**, chấp nhận hộp xác nhận của trình duyệt.

Kết quả: **CHO_DIEU_PHOI**, `slDat=90`, `slLoi=10`, có thông tin QC và hàng lỗi truy vết. Kết quả hoàn tất bị khóa. Tồn kho chưa đổi; 10 bút lỗi không được nhập TP01.

## 7. Bước 5 — Điều phối 90 bút vào TP01

Đăng xuất, đăng nhập `dieuphoi`. Chọn **Điều phối kho → Điều phối yêu cầu nhập kho**, bấm phiếu `YC...` có trạng thái **CHO_DIEU_PHOI**.

1. Xem bảng **Kho nhận và sức chứa (đơn vị bút)**; TP01 có vị trí DEMO còn đủ chỗ và NVQLK phụ trách.
2. Trong **Phân bổ đúng lượng QC đạt của từng dòng**, chọn chi tiết/lô của phiếu, **Kho** = `TP01`, **Số phân bổ** = `90`. Chỉ cần một dòng/kho.
3. Bấm **Kiểm tra bảng phân bổ**. Kiểm tra kết quả xem trước rồi bấm **Tiến hành điều phối**.
4. Ở **Các phần đã lưu**, ghi lại mã nhóm điều phối `DP...` để chuyển cho quản lý kho.

Kết quả: giao 90, đã nhập 0; phiếu **DA_DIEU_PHOI**. Chưa có thay đổi tồn kho. Không phân bổ 100 hoặc đưa lượng lỗi vào kho thành phẩm.

## 8. Bước 6 — Quản lý kho nhập 60 rồi 30

Đăng xuất, đăng nhập `quanlykhotp1`. Chọn **Nhập – xuất kho → Lập phiếu nhập kho**.

### Lần 1: 60 bút

1. Trong **Các phần chờ nhập thuộc kho phụ trách**, bấm nhóm `DP...` vừa nhận của TP01/LO0001.
2. Chọn dòng phân bổ tương ứng; chọn **Vị trí** `VTTP0101`; nhập **Số thực nhập** `60`.
3. Ghi chú có thể nhập `DEMO lần 1 — 60 bút`.
4. Bấm **Tiếp tục — xem trước**. Lúc này chưa có phiếu nhập và chưa tăng tồn.
5. Kiểm tra TP01, LO0001, vị trí và 60 bút; bấm **Xác nhận nhập và cập nhật tồn**.

Màn hình hiển thị phiếu nhập `PN...` mới và chi tiết 60 bút. Trong bảng phần chờ nhập: giao 90, đã nhập 60, còn chờ **30**. Phiếu nguồn vẫn **DA_DIEU_PHOI**, chưa hoàn tất.

### Lần 2: 30 bút

Bấm lại **cùng nhóm DP** trong bảng phần chờ nhập; chọn cùng vị trí, nhập **30**, bấm **Tiếp tục — xem trước** rồi **Xác nhận nhập và cập nhật tồn**. Không dùng nút Back để gửi lại xác nhận lần 1.

Kết quả: tổng nhập 90; phần điều phối và phiếu nguồn **DA_NHAP_KHO**, không còn trong danh sách chờ nhập. Hai phiếu nhập vẫn xem được qua trang chi tiết sau lưu. So với số dư trước kịch bản, tồn tăng đúng **90 bút**. Không nhập 10 bút lỗi. Chứng cứ SQL của lượt chạy tự động được lưu cục bộ; báo cáo N–X–T M1 chưa phải chức năng tổng hợp tồn.

## 9. Giả định riêng DEMO, không phải số liệu nhà máy

Định mức cho một SP01 màu đen:

| Nguyên liệu | Đơn vị | Hệ số / bút | Nhu cầu 100 bút | Số dư đầu DEMO |
|---|---|---|---|---|
| NL001 — Vỏ thân tròn trơn nhựa | Vỏ | 1 | 100 | 120 |
| NL013 — Đầu bi tiêu chuẩn | Cái | 1 | 100 | 120 |
| NL016 — Cơ chế bấm lò xo | Bộ | 1 | 100 | 120 |
| NL023 — Mực dầu đen | Chai/lọ | 0,005 | 0,5 | 1 |

Giả định một chai mực 100 mL, một bút cần 0,5 mL. Tài liệu nguồn không xác nhận hệ số này. Các số dư mở đầu có bộ chứng từ kiểm kê/giải trình/phê duyệt điều chỉnh **mô phỏng trong DEMO**, không phải số tồn đã kiểm đếm thực tế. Không triển khai thêm UC kiểm kê.

Ba tiêu chí QC ngoại quan/nét mực/cơ chế bấm và mô tả lỗi là **GIẢ ĐỊNH DEMO**. Vị trí TP01 có sức chứa giả định **1.000 bút**; vị trí nguyên liệu 1.000 đơn vị tương ứng (mực 10 chai/lọ). Sức chứa kho nền được kế thừa từ DEV và cũng không phải sức chứa vận hành được xác nhận. Không chép các dữ liệu này sang `alphaone` chính.

## 10. Reset để demo lại

Reset khôi phục đúng snapshot trước bước 1, không đổi mật khẩu hoặc danh mục cố định. Snapshot và backup có dữ liệu nhạy cảm nên được đặt ngoài webroot/Git:

`C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m10-20261026`

Đóng các form đang thao tác; giữ MySQL chạy. Mở PowerShell tại `C:\xampp\htdocs\AlphaOneWMS`, chạy:

```powershell
$demoPrivate = 'C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m10-20261026'
& C:\xampp\php\php.exe SQL/demo/08_m10_snapshot_reset.php --action=reset --confirm=alphaone_demo --private-dir=$demoPrivate
```

`--confirm=alphaone_demo` là xác nhận đích bắt buộc. Script không nhận tên database khác; kiểm tra checksum snapshot/schema, sao lưu đầy đủ trạng thái hiện tại vào `backups/before-reset-*.json`, chặn website DEMO tạm thời, kiểm tra phiên ghi và khóa bảng. Reset DML trong transaction, giữ FK/CHECK bật; không DROP/TRUNCATE/ALTER bảng, không sửa database chính/DEV nguồn. Nếu danh mục hoặc tài khoản đã khác snapshot, script dừng thay vì ghi đè.

Chờ kết quả **PASS reset alphaone_demo…** và **Snapshot sạch hiện tại: KHỚP**. Tải lại website; đăng nhập lại vì reset đã xóa phiên **riêng DEMO**. KHSX quay về Chờ duyệt; LO0001/YC/DP/PN của lượt vừa chạy không còn, tồn quay về snapshot. Mã chứng từ sinh tự động có thể khác lượt trước. Không sửa trạng thái từng phiếu để diễn lại.

Kiểm tra chỉ đọc nếu cần:

```powershell
& C:\xampp\php\php.exe tests/m10_demo_audit.php --private-dir=$demoPrivate
```

Không xóa `clean.snapshot.json` hoặc `clean.manifest.json`. Script từ chối snapshot bị đổi checksum. Backup trước reset là bản khôi phục trạng thái trước đó, không chứa trong Git; nếu reset bị chặn, giữ nguyên bản lưu và đọc lỗi, không tự nhập backup vào database khác.

## 11. Lỗi thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| Không mở được localhost | Start Apache/MySQL; kiểm tra đúng URL DEMO, không dùng cổng DEV cũ. |
| Không thấy menu / HTTP 403 | Đăng nhập đúng vai trò; không đổi URL để vượt quyền. |
| Không thấy KHSX ở form thêm lô/Quản đốc | Giám đốc phải duyệt SAN_SANG_SX trước; chọn đúng KHSX0001. |
| Mã lô đã tồn tại / kế hoạch đã xử lý | Lượt trước chưa reset; reset toàn bộ DEMO theo mục 10. Không ghi đè phiếu cũ. |
| Ngày khai báo không hợp lệ | Chọn hôm nay theo giờ Việt Nam; không chọn tương lai. |
| QC không hoàn tất | Tổng hai nhóm phải 100; mỗi tiêu chí phải có kết quả; nhóm lỗi phải có mã/mô tả và ít nhất một tiêu chí Không đạt. |
| Không thấy phiếu điều phối | QC phải Hoàn tất, không chỉ Lưu nháp. |
| Không nhập được 90 lần hai | Sau lần 1 đã nhận 60, lần 2 chỉ còn 30. |
| Hết phiên/CSRF/phiên bản cũ | Đăng nhập lại, mở mới chi tiết và nhập lại phần chưa lưu; không gửi form từ tab cũ. |
| Reset báo đang ghi / HTTP 503 | Chờ thao tác hiện tại kết thúc, đóng form và chạy reset lại; không chạy SQL tay. 503 chỉ tạm thời trong reset. |
| Reset báo schema/danh mục/checksum khác | Dừng, giữ snapshot/backup để đối chiếu; không tắt FK hoặc ép khôi phục. |

## 12. Các file và kết quả M10

- `SQL/seeds/12_dong_bo_demo.php`: nâng cấp DEMO sạch: chuẩn hóa20 tài khoản, mã dữ liệu và snapshot; không tạo lại database hoặc chép nghiệp vụ từ bản chính.
- `SQL/demo/08_m10_deploy.ps1`: tạo bản website riêng `demo/site/` (bỏ qua Git); giữ nghiệp vụ, chỉ đổi cấu hình môi trường, phiên riêng, nhãn DEMO và múi giờ. Không đổi source M1–M9.
- `SQL/demo/08_m10_common.php`: các kiểm tra đích/snapshot/phụ thuộc dùng chung.
- `SQL/demo/08_m10_snapshot_reset.php`: tạo snapshot sạch một lần, reset/audit có guard.
- `tests/m10_demo_e2e.php`: một chuỗi HTTP thật từ duyệt tới nhận 60+30; login/logout/menu và quyền server sáu vai trò.
- `tests/m10_demo_audit.php`: chỉ đọc đối chiếu snapshot, 41 bảng/92 FK/63 CHECK, orphan và database được bảo vệ.

Lượt nghiệm thu M10 đã chạy trọn chuỗi qua HTTP thật, lưu nháp QC trực tiếp trên trình duyệt, nhập 60+30 tăng đúng 90. Sau đó đã reset về trước demo và kiểm tra lại 20 tài khoản/quyền. Seed chạy hai lần: lần đầu thêm 88 dòng, lần hai 0 dòng. Database `alphaone` cùng ba DEV nguồn giữ nguyên schema và checksum dữ liệu. Không chạy lại 254 kiểm tra cũ.

Đã chuẩn bị xong: **bắt đầu bằng `giamdoc` → Duyệt kế hoạch sản xuất → KHSX0001 → Xem chi tiết**.

## 13. Đổi mật khẩu DEMO khi cần

Mở PowerShell tại `C:\xampp\htdocs\AlphaOneWMS`. Để nhập một mật khẩu chung mới cho 20 tài khoản, chạy:

```powershell
powershell -NoProfile -File SQL/demo/09_doi_mat_khau_demo.ps1 -SamePassword
```

Nhập mật khẩu hai lần khi được hỏi; ký tự được ẩn. Muốn đặt riêng cho từng tài khoản, bỏ `-SamePassword`:

```powershell
powershell -NoProfile -File SQL/demo/09_doi_mat_khau_demo.ps1
```

Wrapper chuyển dữ liệu qua stdin trong bộ nhớ tới `SQL/demo/09_doi_mat_khau_demo.php`, không đặt mật khẩu trong file hoặc tham số dòng lệnh. PHP chỉ kết nối `alphaone_demo`, xác minh đủ20 định danh/vai trò đang hoạt động, sao lưu trạng thái hiện tại và snapshot/manifest cũ vào `backups/password-*` ngoài webroot, rồi dùng `password_hash()` để cập nhật. Không ghi mật khẩu dạng rõ vào SQL, Git hoặc báo cáo. Mật khẩu ngắn chỉ được chấp nhận trong công cụ DEMO này; cơ chế tài khoản của website nguồn không bị sửa.

Snapshot sạch chỉ thay20 hash tài khoản và checksum tương ứng; các phiếu/tồn/trạng thái trong snapshot và database hiện tại được giữ nguyên. Công cụ đổi mật khẩu và reset dùng chung khóa để tránh đọc cặp snapshot/manifest dở dang. Reset M10 vốn không ghi đè bảng tài khoản; sau đồng bộ snapshot nó tiếp tục chấp nhận và giữ mật khẩu mới.

Sau cập nhật, công cụ tự kiểm tra đăng nhập/chuyển trang/đăng xuất thật cho cả 20 tài khoản, in PASS theo tên đăng nhập và audit không đổi dữ liệu nghiệp vụ/database chính/DEV. Phiên DEMO cũ hết hiệu lực; đăng nhập lại bằng mật khẩu mới. Không chạy lại seed từ DEV để đổi mật khẩu: seed sẽ chặn xung đột với tài khoản đã đổi riêng, thay vì chép mật khẩu nguồn đè lên DEMO.

Nếu lỗi trước COMMIT, công cụ rollback và khôi phục cặp file cũ. Nếu kết quả COMMIT không rõ do mất kết nối, công cụ giữ riêng DEMO trong bảo trì và yêu cầu đối chiếu `journal.json` cùng bản backup; không chạy reset hoặc sửa SQL mù.
