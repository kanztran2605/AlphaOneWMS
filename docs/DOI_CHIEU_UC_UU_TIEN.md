# Checklist đối chiếu chi tiết các UC ưu tiên (đọc trước khi code)

**Nguồn chính:** `7_ClassModel_AlphaOne(1).docx` (trang là số trang của file), `8_AlphaOne_ThietKeCSDL.docx`, `SQL/alphaone.sql`.

## UC Duyệt KHSX — Giám đốc (trang 20–26, BẮT BUỘC đọc kỹ nhất)
- Trước khi duyệt: có KHSX `CHO_DUYET`; đơn hàng và sản phẩm hợp lệ, xưởng phân công phù hợp, định mức có đủ, tính được tồn khả dụng.
- Bước chọn KHSX: màn danh sách, chi tiết gồm Đơn hàng/Khách hàng/ChiTietKHSX/Xuong/Nhu cầu nguyên liệu; trạng thái khác `CHO_DUYET` chỉ xem.
- Nút `Nhập KHSX từ Excel`: kiểm tra định dạng `.xlsx` theo tài liệu, cột, mã KHSX/ĐH/SP/Xưởng, sản phẩm thuộc đơn, xưởng có khả năng SX, slSX>0, ngày hợp lệ, định mức hợp lệ; import nguyên khối `KeHoachSX` + `ChiTietKHSX`, mặc định `CHO_DUYET`, rollback nếu có lỗi.
- Nút Duyệt: PHẢI tính lại định mức `SUM(ChiTietKHSX.slSX * DinhMucNL.slCan)` theo từng NL cho toàn kế hoạch và tồn khả dụng tại thời điểm xác nhận; không tin số cũ đã hiển thị.
- Nếu đủ: `SAN_SANG_SX`, lưu `tgXL` và thông tin người duyệt theo schema hợp lệ; `TonKho` không đổi.
- Nếu thiếu: `CHO_BO_SUNG_NL`, tạo `DonBoSungNL` `CHO_NHAP_NL` và `ChiTietBoSungNL(slCan,slTon,slThieu)` từng NL thiếu, cùng transaction. Không đánh dấu sẵn sàng cho đến khi **nhập vật lý đủ**.
- Từ chối: yêu cầu lý do không rỗng, cập nhật `TU_CHOI`, không tạo đơn bổ sung, không đổi tồn.
- Luồng lỗi: file Excel lỗi/trùng, trạng thái đã đổi khi đang mở, dữ liệu tồn không truy cập được, DB lưu thất bại; không lưu nửa chừng.
- Điểm cần chốt: UC có trạng thái `Đang sản xuất/Hoàn thành` để xem nhưng SQL CHECK hiện `KeHoachSX` mới có 4 trạng thái; **không tự mở rộng CHECK**.

## UC Thêm lô hàng — NVĐPK (trang 99–101)
- Giao diện theo UC có mã lô/ngày nhập/số lượng/kho/mặt hàng. Tuy nhiên schema `LoHang` không lưu số lượng/ngày nhập/kho trực tiếp.
- Giữ mã lô duy nhất, trỏ `maMH` và KHSX phù hợp với thành phẩm, trạng thái `DANG_LUU_KHO` theo schema; không tạo `TonKho` khi chỉ định nghĩa lô.
- Đối chiếu riêng UI trường bổ sung trước khi SQL; không âm thầm mở nghiệp vụ nhập vật lý ở chức năng Thêm lô.

## UC Lập phiếu yêu cầu nhập thành phẩm — Quản đốc (trang 125–127)
- Chỉ KHSX có nội dung thuộc `PhanCongXuong` của Quản đốc, phù hợp điều kiện bàn giao.
- Chọn `ChiTietKHSX`, lô TP hợp lệ; hiển thị slSX, tổng slYC trước, số còn được lập.
- Nhập slYC > 0 không vượt số còn được phép; lập `PhieuYCNhapKho(loaiNhap=NHAP_THANH_PHAM,trangThai=CHO_KIEM_DINH)`, `ChiTietYCNhap` theo lô; gửi đến QC bằng danh sách chờ; không đổi TonKho.
- Hủy trước lưu không sinh phiếu; transaction không lưu nửa chừng.

## UC Ghi nhận kiểm định thành phẩm — QC (trang 108–111)
- **Cùng một trang chi tiết phiếu nguồn**, phân quyền: QC chỉ cập nhật vùng QC khi phiếu `CHO_KIEM_DINH`; mã phiếu/lô/KHSX/đơn hàng và số lượng Quản đốc ghi là READ-ONLY.
- Cho QC kiểm từng chiếc/nhóm; lỗi có mã/mô tả; khi hoàn tất slDat, slLoi là số nguyên không âm, tổng bằng số lượng kiểm (`slYC` trong luồng phiếu); toàn đạt/toàn lỗi/hỗn hợp.
- Lưu `maTKQC`, `ngayKD`, `ghiChuKD`, kết quả theo `ChiTietYCNhap`; nếu lỗi, liên kết `HangLoi` tránh tạo trùng khi nhấn lại; trạng thái phiếu `CHO_DIEU_PHOI` và số tồn không đổi.
- Có Alternative `Lưu nháp` chưa đồng bộ rõ schema; phải xác minh thiết kế trước khi triển khai chứ không bịa trạng thái `NHAP`.

## UC Điều phối yêu cầu nhập kho – Nhập thành phẩm — NVĐPK (trang 39–44)
- Chỉ lấy phiếu TP `CHO_DIEU_PHOI`, đã QC xong, có lô hợp lệ và liên kết KHSX.
- Bảng phân bổ theo từng dòng/lô QC đạt; tổng slDieuPhoi theo dòng **phải bằng slDat**; chỉ kho loại `THANH_PHAM`, phù hợp mặt hàng, có vị trí/sức chứa đủ và NVQLK được phân công.
- Nhóm các dòng cùng kho thành phần điều phối `maNhomDP`, lưu `PhanBoNhapKho` maPBN, maCTYN, maPYCN, maKho, maTKDP, slDieuPhoi, slDaNhap=0, `DA_DIEU_PHOI`.
- Phiếu gốc `DA_DIEU_PHOI`; không cập nhật `TonKho`; hàng lỗi tách ra nhánh nhập hàng lỗi. Nếu không có hàng đạt => `KHONG_CO_HANG_DAT` và không phân bổ kho TP.
- Ghi nguyên tử; chống tạo trùng bản ghi `HangLoi`/phần điều phối khi thao tác lại.

## UC Lập phiếu nhập thành phẩm — NVQLK (trang 72–75)
- Chỉ thấy các phần điều phối `DA_DIEU_PHOI` thuộc kho/NVQLK phụ trách; chọn mã phần, đúng lô + KHSX + lượng QC đạt + còn chờ.
- Chọn đúng vị trí trong kho TP, nhập số thực nhận dương <= còn chờ; cho phép nhập **từng phần**, một lô có thể chia nhiều vị trí; kiểm tra sức chứa.
- Khi xác nhận: trong 1 transaction tạo `PhieuNhapKho`, `ChiTietPhieuNhap` gắn `maPBN`, cập nhật `TonKho` theo (maLo,maVTK), tăng `PhanBoNhapKho.slDaNhap`, đổi trạng thái phần khi nhập đủ; phiếu nguồn chỉ hoàn tất khi tất cả phần đã hoàn tất. Không QC lại.
- Chống xác nhận 2 lần/đồng thời; rollback tất cả khi có lỗi.
