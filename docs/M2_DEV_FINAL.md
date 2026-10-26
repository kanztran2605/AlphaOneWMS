# M2 PASS kỹ thuật trên DEV

Ngày 25/10/2026. Chỉ chạy các nhánh còn thiếu, không chạy lại 62 bài đã PASS.

- DB riêng: `alphaone_dev_m2final_20261025`, sao chép từ alphaone bằng dump mới. Không đổi cấu trúc 41 bảng; hash schema DEV khớp nguồn. Snapshot toàn bộ dữ liệu/schema/FK alphaone trước/sau giống nhau.
- Không sửa code ứng dụng chính. Bản sao website dùng PHP XAMPP tại `http://127.0.0.1:8096/index.php?page=duyet_ke_hoach`; chỉ config.php của bản sao trỏ DB DEV. Hash các file PHP còn lại khớp bản chính.
- File thêm: `SQL/seeds/05_m2_final_dev.php`, `tests/m2_final_dev.php`, tài liệu này. PHP syntax check đạt hai script mới.

## Định mức GIẢ ĐỊNH CHỈ DÙNG KIỂM THỬ

Tên thành phần dựa Kho - Xưởng.docx; hệ số hoàn toàn là giả định DEV được người dùng cho phép, không phải định mức nhà máy.

| SP01 cần cho 1 bút | Đơn vị theo MatHang | Hệ số test | Số dư DEV |
|---|---|---:|---:|
| NL001 vỏ tròn trơn nhựa | Vỏ | 1,000 | 120,000 |
| NL013 đầu bi tiêu chuẩn | Cái | 1,000 | 120,000 |
| NL016 cơ chế bấm lò xo | Bộ | 1,000 | 120,000 |
| NL023 mực dầu đen | Chai/lọ | 0,005 | 1,000 |

Giả định chỉ thử màu đen; chai 100 mL, 0,5 mL/bút; bỏ qua hao hụt. Đây là BOM test tối thiểu, chưa chứng minh đầy đủ các bộ phận ruột rời.

## SQL/dữ liệu và kết quả mới

- Chạy `05_m2_final_dev.php --apply --backup=FILE`: chỉ DML trên DB DEV. Bốn dòng tồn ban đầu bằng 0; tạo phân công QC, đợt/phiếu/chi tiết kiểm kê, giải trình và quyết định điều chỉnh tồn mô phỏng GD duyệt. Tăng tồn theo slLech trong cùng transaction với phê duyệt. Đây là chứng từ fixture có nhãn giả định, không phải kiểm kê thực tế; không tạo lô rồi tự tăng tồn và không dùng phiếu nhập có PK nullable bất nhất.
- Tạo 5 đơn DEV và hai điểm gây lỗi PK có chủ đích, không trigger/ALTER. Các bản ghi fault có nhãn riêng, không phải kế hoạch/nhu cầu vận hành.
- PASS: upload Excel thật qua HTTP, COMMIT 3 KHSX + 3 chi tiết (M2D_OK, M2D_LOW, M2D_RBA).
- PASS: GD duyệt M2D_OK, 100 bút → SAN_SANG_SX, có người/thời gian; không tạo đơn bổ sung.
- PASS: Admin duyệt M2D_LOW, 200 bút → CHO_BO_SUNG_NL; tạo 1 DonBoSungNL CHO_NHAP_NL và 3 ChiTietBoSungNL (NL001/013/016, mỗi dòng cần 200, tồn 120, thiếu 80). Mực cần 1 chai, đủ, không tạo dòng thiếu.
- PASS: import M2D_RBI đã INSERT header rồi lỗi PK chi tiết, HTTP 503 có chủ đích; rollback không còn header/chi tiết mới.
- PASS: duyệt M2D_RBA đã INSERT đơn và dòng thiếu thứ nhất rồi lỗi PK dòng thứ hai; rollback toàn bộ, kế hoạch còn CHO_DUYET, người/thời gian NULL. Log xác nhận cả hai lỗi SQL 1062 dự kiến.
- PASS: hash toàn bộ TonKho không đổi trong import, duyệt đủ/thiếu và hai ca rollback. Có 9 xác nhận mới bao phủ đủ sáu nhánh yêu cầu.

Backup/bằng chứng ngoài webroot/Git: `C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m2-final-dev-20261025\`. Dump nguồn SHA-256 `188CFD4D8B4B5EE40A569F21204DFDA2DC2227A9D339A05BCB5DCE5299CD69FF`. Kết quả máy đọc: `http-new-tests/ket-qua-moi.json`.

M2 đã PASS kỹ thuật trên DEV. Để vận hành thực tế vẫn cần xác nhận BOM đầy đủ, hệ số tiêu hao, lượng mực/quy đổi chai-lọ, màu/ruột và hao hụt; không chuyển các giả định fixture sang alphaone. Không triển khai M3–M7.
