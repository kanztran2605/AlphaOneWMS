# Danh mục chính thức chuẩn bị M2 — chưa INSERT sản phẩm/nguyên liệu

Nguồn: `docs/reference/Kho - Xưởng.docx`, SHA-256 `5e7613c7b99af00b6b5981dbf417f4203634264bd53b7ecb207db6bfe9330869`.
Tài liệu này thay thế các mã `DEV_SP*`, `DEV_NL*`, `DEV_KHO*`, `DEV_XUONG*` giả định trong đề xuất fixture M2 cũ. M1.6 chỉ seed kho, xưởng và hai phân công; không seed các mặt hàng/liên kết dưới đây.

## Giá trị DEV cho danh mục kho/xưởng

Các giá trị DEV được chọn trong khoảng của tài liệu để có dữ liệu kiểm thử. Đây không phải số liệu thực tế cố định của nhà máy.

| Kho | Tên/loại | Diện tích nguồn → DEV | Sức chứa nguồn → DEV | Đặc điểm chính |
|---|---|---:|---:|---|
| NL01 | Kho vỏ nhựa / NGUYEN_LIEU | 50–70 → 60 m² | 30.000–40.000 → 35.000 vỏ | Nhẹ, cồng kềnh; tránh nắng, nhất là vỏ trong suốt; kệ nhiều tầng |
| NL02 | Kho vỏ kim loại / NGUYEN_LIEU | 50–70 → 60 m² | 20.000–30.000 → 25.000 vỏ | Nặng; chống ẩm/oxy hóa; kệ chịu lực |
| NL03 | Kho đầu bút / NGUYEN_LIEU | 50–60 → 55 m² | 40.000–60.000 → 50.000 cái | Chia ô/bin theo loại |
| NL04 | Kho linh kiện cơ chế / NGUYEN_LIEU | 50–60 → 55 m² | 30.000–40.000 → 35.000 bộ | Chia khu theo cơ chế |
| NL05 | Kho ruột mực / NGUYEN_LIEU | 60–80 → 70 m² | 50.000–70.000 → 60.000 chai/lọ | Nhóm nguồn ghi “Mực bút”; tránh nhiệt, ánh sáng, nhiễm bẩn; đậy kín |
| TP01 | Kho bút nhựa bấm / THANH_PHAM | 50–70 → 60 m² | 15.000–20.000 → 17.500 bút | Kệ nhiều tầng; phân khu theo kiểu vỏ |
| TP02 | Kho bút nhựa đặc biệt / THANH_PHAM | 50–60 → 55 m² | 8.000–12.000 → 10.000 bút | Tránh nắng/nhiệt; ưu tiên kệ nhiều tầng |
| TP03 | Kho bút kim loại tiêu chuẩn / THANH_PHAM | 60–80 → 70 m² | 12.000–15.000 → 13.500 bút | Kệ chịu lực; tránh ẩm/oxy hóa |
| TP04 | Kho bút kim loại đặc biệt / THANH_PHAM | 60–80 → 70 m² | 8.000–12.000 → 10.000 bút | Chống ẩm, trầy xước; kệ chịu lực |
| TP05 | Kho bút kim loại Bolt Action / THANH_PHAM | 80–120 → 100 m² | 8.000–12.000 → 10.000 bút | Kệ chịu lực; kiểm soát ngoại quan/trầy xước |
| KXL01 | Kho xử lý hàng lỗi / HANG_LOI | 50–70 → 60 m² | 3.000–5.000 → 4.000 đơn vị | Tách hàng đạt; phân khu theo trạng thái xử lý |

`Kho` không có cột sức chứa hoặc ghi chú; chỉ `ViTriKho` có `sucChua`. Vì tài liệu chưa cấp mã/vị trí và sức chứa từng vị trí, M1.6 chỉ ghi diện tích vào `Kho`. Sức chứa DEV, đặc điểm và bốn khu A–D của KXL01 chỉ được lưu trong gói kế hoạch `SQL/seeds/data/03_m16_catalog.json`; không tự tạo `ViTriKho`.

| Xưởng | Diện tích nguồn → DEV | Công suất nguồn → DEV | Khả năng chính |
|---|---:|---:|---|
| XG01 — Xưởng lắp ráp bút nhựa bấm | 100–150 → 125 m² | 1.000–1.500 → 1.250 bút/ngày | Bút nhựa cơ chế bấm lò xo; sản lượng lớn |
| XG02 — Xưởng lắp ráp bút nhựa đặc biệt | 80–120 → 100 m² | 700–1.000 → 850 bút/ngày | Kiểu dáng, mực, cơ chế đặc biệt |
| XG03 — Xưởng lắp ráp bút kim loại tiêu chuẩn | 120–180 → 150 m² | 800–1.200 → 1.000 bút/ngày | Khu vực/dụng cụ phù hợp linh kiện kim loại |
| XG04 — Xưởng lắp ráp bút kim loại đặc biệt | 80–120 → 100 m² | 400–700 → 550 bút/ngày | Kiểm soát ngoại quan, tránh trầy xước |
| XG05 — Xưởng lắp ráp bút kim loại Bolt Action | 80–120 → 100 m² | 400–700 → 550 bút/ngày | Kiểm tra chuyển động, độ hoàn thiện |

## 15 sản phẩm chính thức

Tất cả có ruột rời thay được và bốn màu nguồn Tím/Xanh/Đen/Đỏ. Tài liệu chưa chốt một mã SP đại diện biến thể màu như thế nào; M2 phải chốt trước khi tạo dữ liệu, không tự nhân thành 60 mã.

| Mã | Kiểu vỏ | Đầu | Mực | Cơ chế | Kho / xưởng |
|---|---|---|---|---|---|
| SP01 | Thân tròn trơn nhựa | Bi tiêu chuẩn | Dầu | Bấm lò xo | TP01 / XG01 |
| SP02 | Thân tròn trơn kim loại | Bi tiêu chuẩn | Dầu | Xoay | TP03 / XG03 |
| SP03 | Thân có gờ cao su nhựa | Bi kim | Dầu | Bấm lò xo | TP01 / XG01 |
| SP04 | Thân trong suốt nhựa | Bi tiêu chuẩn | Gel | Trượt | TP02 / XG02 |
| SP05 | Thân tròn trơn kim loại | Roller | Nước | Nắp đậy | TP03 / XG03 |
| SP06 | Thân có gờ cao su kim loại | Roller | Nước | Nắp đậy | TP03 / XG03 |
| SP07 | Thân lục giác nhựa | Bi tiêu chuẩn | Dầu | Bấm lò xo | TP01 / XG01 |
| SP08 | Thân gân dọc nhựa | Bi kim | Dầu | Trượt | TP02 / XG02 |
| SP09 | Thân lục giác kim loại | Bi tiêu chuẩn | Gel | Xoay | TP04 / XG04 |
| SP10 | Thân côn/thon kim loại | Bi kim | Dầu | Bolt Action | TP05 / XG05 |
| SP11 | Thân nhiều đoạn/2 tầng kim loại | Bi tiêu chuẩn | Dầu | Bolt Action | TP05 / XG05 |
| SP12 | Thân gân dọc/vân sọc kim loại | Roller | Nước | Xoay | TP04 / XG04 |
| SP13 | Thân lục giác nhựa trong suốt | Bi kim | Gel | Nắp đậy | TP02 / XG02 |
| SP14 | Thân côn/thon kim loại | Roller | Nước | Nắp đậy | TP04 / XG04 |
| SP15 | Thân tròn trơn kim loại | Bi kim | Dầu | Bolt Action | TP05 / XG05 |

Quy tắc liên kết khi M2 được duyệt:

- TP01/XG01: SP01, SP03, SP07.
- TP02/XG02: SP04, SP08, SP13.
- TP03/XG03: SP02, SP05, SP06.
- TP04/XG04: SP09, SP12, SP14.
- TP05/XG05: SP10, SP11, SP15.

## 32 nguyên liệu chính thức

| Kho | Danh sách |
|---|---|
| NL01 | NL001 Vỏ thân tròn trơn nhựa; NL002 Vỏ thân có gờ cao su nhựa; NL003 Vỏ thân trong suốt nhựa; NL004 Vỏ thân lục giác nhựa; NL005 Vỏ thân gân dọc nhựa; NL006 Vỏ thân lục giác nhựa trong suốt |
| NL02 | NL007 Vỏ thân tròn trơn kim loại; NL008 Vỏ thân có gờ cao su kim loại; NL009 Vỏ thân lục giác kim loại; NL010 Vỏ thân côn/thon kim loại; NL011 Vỏ thân nhiều đoạn/2 tầng kim loại; NL012 Vỏ thân gân dọc/vân sọc kim loại |
| NL03 | NL013 Đầu bi tiêu chuẩn; NL014 Đầu bi kim; NL015 Đầu roller |
| NL04 | NL016 Cơ chế bấm lò xo; NL017 Cơ chế xoay; NL018 Cơ chế trượt; NL019 Cơ chế nắp đậy; NL020 Cơ chế Bolt Action |
| NL05 | NL021–NL024 Mực dầu Tím/Xanh/Đen/Đỏ; NL025–NL028 Mực gel Tím/Xanh/Đen/Đỏ; NL029–NL032 Mực nước Tím/Xanh/Đen/Đỏ |

M2 phải tạo `MatHang` cha trước `SanPham`/`NguyenLieu`, rồi mới tạo `KhoMatHang` và `XuongSanPham`. M1.6 tuyệt đối không tạo các hàng này.

## Thông tin còn phải chốt trước fixture M2

- Đơn vị tính và tên mặt hàng chuẩn trong `MatHang`; đặc biệt quy đổi mực dạng chai/lọ sang lượng dùng trong định mức.
- Định mức `slCan` cho từng SP–NL; tài liệu kho/xưởng không cung cấp định lượng.
- Quy tắc mã sản phẩm đối với bốn màu; không tự nhân mã hoặc thêm bảng.
- Mã/tên/sức chứa từng `ViTriKho`, cách phân bổ sức chứa tổng và bốn khu KXL01.
- Nguồn hợp lệ cho khách hàng, nhà cung cấp, đơn hàng, KHSX, lô/chứng từ và tồn; không INSERT `TonKho` đơn lẻ.
- Các bất nhất PK nullable đã ghi ở M1.5 và cơ chế lưu nháp QC vẫn phải được duyệt trước SQL nghiệp vụ.
- Import KHSX phải là `.xlsx`; nếu cần PhpSpreadsheet thì xin duyệt phụ thuộc Composer tối thiểu ở M2.

