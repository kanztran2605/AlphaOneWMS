# M9 — PASS chuẩn bị danh mục; chưa mở vận hành chính

Ngày25/10/2026. Đã đọc AGENTS.md, toàn bộ Kho - Xưởng.docx (kể cả kiểm tra phần media: không có ảnh nhúng chứa dữ liệu bổ sung), các phần thiết kế MatHang/SanPham/NguyenLieu/Kho/Xuong/ViTriKho/DinhMucNL và bảng liên kết, schema M8 thực tế và SQL liên quan. Không sửa Controller/Model/View, phân quyền, config, SQL gốc hoặc schema.

## 1. Hiện trạng và dữ liệu chuẩn bị

| Danh mục | alphaone hiện tại, giữ nguyên | DEV sau seed |
|---|---:|---:|
| MatHang | 8 | 47 |
| SanPham | 1 (SP01) | 15 (SP01–SP15) |
| NguyenLieu | 7 | 32 (NL001–NL032) |
| Kho | 11 | 11 |
| Xuong | 5 | 5 |
| KhoMatHang | 0 | 47 |
| XuongSanPham | 1 | 15 |
| PhanCongKho / PhanCongXuong | 1 / 1 | 1 / 1 |
| ViTriKho / DinhMucNL / TonKho / QC | 0 / 0 / 0 / 0 | 0 / 0 / 0 / 0 |

Nguồn chính thức SHA256 `5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869`. Đã trích trực tiếp các bảng DOCX, chuẩn hóa Unicode NFC và đối chiếu lại gói M1.6:15 cấu hình sản phẩm,32 tên nguyên liệu và toàn bộ nhóm kho/xưởng khớp. Danh sách chi tiết nằm trong `SQL/seeds/data/07_m9_catalog.json`, gồm vị trí bảng nguồn và khoảng mô tả gốc; không lấy các giá trị chọnDEV trong JSON cũ làm số liệu thực tế.

| Kho TP | Xưởng | Sản phẩm theo tài liệu |
|---|---|---|
| TP01 | XG01 | SP01, SP03, SP07 |
| TP02 | XG02 | SP04, SP08, SP13 |
| TP03 | XG03 | SP02, SP05, SP06 |
| TP04 | XG04 | SP09, SP12, SP14 |
| TP05 | XG05 | SP10, SP11, SP15 |

Kho nguyên liệu: NL01→NL001–NL006; NL02→NL007–NL012; NL03→NL013–NL015; NL04→NL016–NL020; NL05→NL021–NL032. Tổng47 quan hệ KhoMatHang là32 nguyên liệu +15 sản phẩm tại kho thường; không có ngoại lệ SP01–TP02.

Đơn vị danh mục Bút/Vỏ/Cái/Bộ/Chai-lọ lấy từ đơn vị mô tả trong tài liệu, không suy ra thể tích mực/chai. Giữ15 mã sản phẩm và thuộc tính màu Tím/Xanh/Đen/Đỏ như nguồn, không tự tạo thêm mã biến thể.

**Trạng thái bản ghi mới:** tạm `NGUNG_KINH_DOANH` để chờ duyệt kích hoạt, đây là lựa chọn kỹ thuật chuẩn bị chứ không khẳng định sản phẩm nhà máy đã ngừng kinh doanh. Có39 mặt hàng mới tạm ngừng,8 mặt hàng có sẵn giữ trạng thái/ghi chú nguyên vẹn. Không seed slTonToiThieu; default0 của schema chỉ là mặc định kỹ thuật, không phải ngưỡng đặt hàng được xác nhận hay số tồn thực tế.

11 kho/5 xưởng và hai phân công cũ giữ nguyên. Các con số diện tích/công suất chọn từ khoảng ở M1.6 vẫn giữ nguyên dữ liệu cũ và **chưa được xác nhận là số liệu vận hành thật**; M9 không chọn thêm số cố định hoặc sử dụng chúng thay sức chứa vị trí.

KXL01: nguồn xác nhận tiếp nhận nguyên liệu/thành phẩm lỗi và có4 khu, nhưng không cho mã/tên vị trí, sức chứa từng vị trí hoặc ánh xạ mã hàng chi tiết có điều kiện QC. Chưa tạo ViTriKho hay quan hệ KXL01–maMH vô điều kiện. Các tên khu A/B/C/D trong gói kế hoạch cũ không có trong văn bản nguồn, không đưa vào seed chính thức.

## 2. SQL đã kiểm thử

- `SQL/seeds/07_m9_seed_danh_muc.sql`: chỉ INSERT thiếu theo PK bằng NOT EXISTS, không UPDATE/DELETE/DDL; mặc định không ghi khi chưa có cờ của runner. Có chốt tên DB DEV ngay ở từng INSERT.
- `SQL/seeds/07_m9_seed_danh_muc.php`: kiểm tra nguồn DOCX/JSON/SQL cùng phiên bản, schema, dữ liệu có sẵn và quan hệ đúng nguồn; conflict thì dừng, không ghi đè. Giao dịch chung cho156 câu INSERT; giữ mọi bản ghi cũ và các bảng khác.
- `tests/m9_kiem_tra_danh_muc.php`: audit nguồn, số lượng, trùng, FK, hash dữ liệu/schema và readiness. Hai PHP qua `php -l`.

DB thử: **alphaone_dev_m9_catalog_20261025**, tạo từ schema M8 của alphaone và chỉ sao chép12 bảng nền/danh mục cần thiết (vai trò, tài khoản, kho/xưởng, mặt hàng/phân loại/quan hệ/phân công/vị trí hiện có). **Không sao chép khách hàng, đơn hàng, KHSX, lô, định mức, QC, phiếu, tồn hoặc fixture nghiệp vụ M2–M7.** Không tạo website riêng hoặc giả lập workflow để lấp dữ liệu thiếu.

Đã backup chính chỉ đọc và backup DEV trước seed, lưu ngoài webroot/Git tại `C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m9-20261025\`.

Kết quả:

- Guard từ chối đích alphaone **trước khi mở kết nối ghi**.
- Thử rollback139 dòng: hash41 bảng DEV trở về nguyên trạng, không lưu một phần.
- Chạy thật lần1: **139 dòng mới** =39 MatHang +14 SanPham +25 NguyenLieu +47 KhoMatHang +14 XuongSanPham.
- Lần2: **0 dòng mới**, hash toàn bộ41 bảng không đổi so với trước lần2.
- Audit156 mục/quan hệ đúng nguồn, không trùng; đủ41 bảng,92 FK không orphan,63 CHECK, schema khớp M8, không DDL.
-36 bảng ngoài5 bảng seed không đổi; các bản ghi cũ trong5 bảng seed không đổi. Tài khoản/mật khẩu, role, kho/xưởng, phân công giữ nguyên.
- Hash dữ liệu/schema cả41 bảng **alphaone chính trước/sau giống nhau**. Không chạy seed trên chính. Chốt chỉ ghiDEV trong Model giữ nguyên; không tạo file tiêu chí QC thật/giả định trên chính.

Bằng chứng ngoàiGit: `main-before.json`, `main-meta.json`, `main-catalog-before.json`, `dev-before-seed.json`, `seed-rollback.json`, `seed-first.json`, `seed-second.json`, `dev-after.json`, `dev-catalog-after.json` và backup. File chứa bản sao tài khoản chỉ nằm trong thư mục riêng ngoàiwebroot/Git, không in mật khẩu.

## 3. Sẵn sàng cho M2–M7

Đây là đối chiếu điều kiện dữ liệu với code đã PASS, **không chạy lại bộ kiểm thử workflow và không tự tạo sản xuất/QC**.

| Bước | Đã có/chuẩn bị | Dữ liệu thật còn thiếu để vận hành |
|---|---|---|
| Duyệt KHSX | 15SP,32NL,15 quan hệ xưởng–SP trên DEV; schema M8 | Duyệt kích hoạt danh mục, BOM định lượng thật theo cấu hình/màu, đơn hàng hợp lệ và tồn khả dụng có căn cứ |
| Thêm lô TP | 15 quan hệ SP–kho TP đúng nguồn | Danh mục được phép dùng, KHSX SAN_SANG_SX thật, lượng/ngày/kho khai báo có căn cứ; không tăng tồn khi tạo lô |
| Lập YC nhập TP | Quản đốc được phân công XG01, quan hệ nguồn đúng | KHSX/lô hợp lệ, Quản đốc xác nhận lượng hoàn thành thật; phân công XG02–XG05 nếu sử dụng các xưởng đó |
| QC | Tài khoản QC hiện có, schema nháp/version M8 | Bộ tiêu chí thật có phiên bản/hiệu lực, phiếu nguồn và kết quả kiểm định thực tế; không dùng3 tiêu chí giả địnhDEV |
| Điều phối TP | Kho/loại/quan hệ mặt hàng đúng | QC đạt thật, vị trí + sức chứa/đơn vị thật, NVQLK ở các kho nhận; hiện chỉ TP01 có NVQLK |
| Xác nhận nhập | PK/FK/MVC nhập từng phần đã PASS | Phần được giao thật, vị trí hoạt động, sức chứa và đơn vị tương thích; kiểm tra lại trước xác nhận, chỉ lúc xác nhận mới tăng tồn |

Toàn bộ chức năng ghi trên **alphaone chính vẫn bị chặn theo yêu cầu hiện tại**. DB danh mục M9 không phải môi trường đã chạy E2E M3–M7; không đổi whitelist để chạy workflow trên DB mới.

## 4. Danh sách cần xác nhận

1. BOM15 sản phẩm: nguyên liệu thực sự tham gia, lượng/đơn vị trên sản phẩm, hao hụt, quy đổi chai/lọ sang lượng mực. Nguồn nêu ruột rời nhưng không có định lượng/cấu phần ruột đầy đủ; không tự thêm NL033. Chốt cách phân biệt màu/biến thể để không cộng cả4 màu mực vào một bút.
2. Bộ tiêu chí QC chính thức, cách đánh giá, phiên bản và thời gian hiệu lực; người xác nhận kết quả. Không có căn cứ định lượng QC trong Kho - Xưởng.docx.
3. Mã/tên khu và vị trí thực tế, kho chứa, trạng thái, sức chứa cụ thể và đơn vị đo; cách ánh xạ vị trí bút với quy ước kỹ thuật TP_BUT trong code hiện tại. Bảng Kho không có cột sức chứa riêng; sức chứa vận hành lấy từ ViTriKho, không gán tổng khoảng kho cho từng vị trí. Xác nhận diện tích/công suất hiện có trước khi coi là số thật.
4. Người phụ trách các kho còn lại và XG02–XG05. Giữ quanlykho→TP01, quandoc→XG01; không gán tràn lan hoặc thay role. NVDPK không cần tự thêm PhanCongKho chỉ để điều phối.
5. Trạng thái sử dụng của39 mặt hàng mới và ngưỡng tồn tối thiểu. Danh mục kỹ thuật chưa tự cho phép kinh doanh khi chưa duyệt.
6. Tồn đầu kỳ theo lô/vị trí, nguồn chứng từ/kiểm kê và phê duyệt đúng quy trình. TonKho0 bản ghi nghĩa là chưa ghi nhận, **không xác nhận tồn vật lý nhà máy bằng0**.
7. Tên NL05 hiện có là “Kho ruột mực” trong dữ liệu M1.6, nguồn mô tả nhóm “Mực bút”; không tự đổi tên cũ. Quy tắc KXL01/khu hàng lỗi phải được xác nhận trước khi tạo ánh xạ chi tiết.

## 5. Điều kiện mở ghi chính và kết luận

Trước hết duyệt gói seed danh mục và trạng thái kích hoạt phù hợp, backup/audit mới rồi mới xem xét áp dụng chính. Runner hiện tại **cố ý không có chế độ ghi alphaone**, không bỏ chốt bằng đổi tên DB tùy tiện. Sau đó cần xác nhận/chuẩn bị các dữ liệu thật còn thiếu ở trên, phân công đúng người, kiểm tra trên môi trường riêng với dữ liệu được duyệt, và quyết định triển khai riêng để cho phép ghi M3–M7 trên chính. Không mang BOM/tồn/QC giả định từ DEV sang.

**M9 PASS trong phạm vi chuẩn bị danh mục, kiểm thử SQL và đánh giá readiness. Vận hành thực tế/mở ghi chính vẫn BLOCKED bởi dữ liệu cần xác nhận và chưa có phê duyệt seed/mở ghi.** Không thay đổi code nghiệp vụ, schema hoặc dữ liệu chính; hoàn thành M9 và dừng.
