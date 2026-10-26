# Fixture M2 đề xuất — chưa chèn dữ liệu

> **Đã được thay thế một phần bởi tài liệu chính thức.** Các mã giả định `DEV_SP01`, `DEV_NL01`, `DEV_KHO_*`, `DEV_XUONG01` bên dưới không còn là danh mục dùng để triển khai. Khi chuẩn bị M2 phải dùng SP01–SP15, NL001–NL032, NL01–NL05, TP01–TP05, KXL01 và XG01–XG05 trong `docs/M2_DANH_MUC_CHINH_THUC.md`. Các kịch bản nghiệp vụ vẫn chỉ là đề xuất, chưa INSERT.

Phạm vi: chuẩn bị kiểm thử UC Duyệt KHSX; chưa tạo script INSERT, chưa thêm thư viện Excel, không thay workflow hoặc schema. Đọc cùng docs/DOI_CHIEU_UC_UU_TIEN.md và đặc tả Duyệt KHSX trong 7_ClassModel_AlphaOne.docx.

## Bộ dữ liệu tối thiểu để người dùng duyệt

Mọi mã bên dưới đều là **đề xuất mang nhãn DEV**, chưa tồn tại trong DB. Kho/xưởng/tài khoản DEV M1.5 cũng chưa được tạo; chỉ tái sử dụng sau khi seed đó được duyệt/chạy.

| Nhóm | Đề xuất | Điều kiện |
|---|---|---|
| KhachHang | DEV_KH01 | HOAT_DONG, thông tin giả có nhãn DEV, không dùng thông tin người thật |
| MatHang + SanPham | DEV_SP01: bút bi, ĐVT Cái | DANG_KINH_DOANH, có đúng hàng SanPham cùng maMH |
| MatHang + NguyenLieu | DEV_NL01: vỏ; DEV_NL02: ruột, ĐVT Cái | Mỗi mặt hàng có đúng hàng NguyenLieu |
| Xuong + XuongSanPham | DEV_XUONG01 sản xuất DEV_SP01 | Xưởng hoạt động, liên kết khả năng sản xuất có thật |
| PhanCongXuong | DEV_TK_QUAN_DOC -> DEV_XUONG01 | Quản đốc hoạt động, không phân công mọi xưởng |
| DinhMucNL | SP01 cần 1 NL01 + 1 NL02 cho mỗi sản phẩm | Hai cặp (SP,NL) duy nhất, slCan > 0 |
| Kho + ViTriKho | Đề xuất thêm DEV_KHO_NL01 loại NGUYEN_LIEU; 2 vị trí, sức chứa 1.000 mỗi vị trí | Không dùng kho thành phẩm cho nguyên liệu; chưa tự thêm phân công ngoài M1.5 |
| KhoMatHang | Kho NL01 chứa NL01/NL02 | Phù hợp loại kho và mặt hàng |
| NhaCungCap + CungCapNguyenLieu | DEV_NCC01 cung cấp NL01/NL02, nếu dùng fixture nhập nguyên liệu | HOAT_DONG, phục vụ nguồn chứng từ hợp lệ |
| LoHang nguyên liệu | DEV_LO_NL01 / DEV_LO_NL02 | Đúng maMH; tạo định danh lô không tăng tồn |
| Chứng từ nhập/tồn khả dụng | Mục tiêu kiểm thử: 120 NL01 và 120 NL02; lượng đã phân bổ chờ xuất bằng 0 | Chỉ có sau nhập được NVQLK xác nhận hoặc fixture chứng từ/tồn đồng bộ được duyệt riêng; không INSERT TonKho đơn lẻ |

Bộ nguồn nhập nguyên liệu phải có đầy đủ liên kết yêu cầu/đơn bổ sung/phiếu và người lập phù hợp thiết kế trước khi viết fixture. Không tạo một yêu cầu thành phẩm chỉ để bơm tồn nguyên liệu. Nếu chưa có nguồn nhập hợp lệ thì chưa nghiệm thu nhánh “đủ nguyên liệu”; không giả số tồn 120 trong code.

Ba đơn hàng độc lập cùng khách hàng/sản phẩm, mỗi đơn có một ChiTietDH. Kế hoạch trỏ đúng maDH, ChiTietKHSX trỏ DEV_SP01/DEV_XUONG01 và số lượng không vượt phần đơn hàng còn được sản xuất. Ngày bắt đầu/kết thúc hợp lệ, mỗi kế hoạch CHO_DUYET lúc mở kịch bản. Trạng thái DonHang cần dùng giá trị nguồn được nhóm chốt vì schema không quy định CHECK danh mục.

## Kịch bản số lượng và kết quả mong đợi

Chạy từng kịch bản từ cùng snapshot DEV đã duyệt. Không xem các kế hoạch kiểm thử là nguồn tự cộng thêm tồn; tồn khả dụng phải tính lại khi xác nhận duyệt.

| Kịch bản | Đặt hàng / slSX | Nhu cầu NL01, NL02 | Tồn khả dụng mỗi NL | Kết quả |
|---|---:|---:|---:|---|
| DEV_DH_DU / DEV_KH_DU | 100 / 100 | 100, 100 | 120 | SAN_SANG_SX; ghi thời điểm; không tạo DonBoSungNL; TonKho không đổi |
| DEV_DH_THIEU / DEV_KH_THIEU | 150 / 150 | 150, 150 | 120 | CHO_BO_SUNG_NL; 1 DonBoSungNL và 2 dòng thiếu 30; một transaction; TonKho không đổi |
| DEV_DH_TC / DEV_KH_TC | 50 / 50 | 50, 50 | 120 | Từ chối có lý do; TU_CHOI; không tạo đơn bổ sung; TonKho không đổi |

Tài liệu có yêu cầu truy vết người duyệt; KeHoachSX hiện chỉ có tgXL và không có cột người duyệt. Cần chốt thiết kế trước khi bổ sung cơ chế lưu; không tự thêm maTKDuyet trong M1.5.

## Các nhánh lỗi cần thử bằng bản copy hoặc dữ liệu nhập, không sửa dữ liệu thật

- Sản phẩm không thuộc đơn hàng; xưởng không có XuongSanPham; mặt hàng/xưởng ngừng hoạt động.
- Thiếu một định mức; slCan/slSX không hợp lệ; số lượng vượt phần đơn hàng còn lại.
- Tồn thay đổi giữa lúc xem và bấm Duyệt: phải tính lại tại thời điểm phê duyệt.
- Phiếu KHSX đã rời CHO_DUYET; nhấn lại hoặc hai yêu cầu đồng thời: không tạo trùng đơn bổ sung.
- Từ chối thiếu lý do: không cập nhật.
- Lỗi ở dòng ChiTietBoSungNL hoặc mất kết nối: rollback cả quyết định và đơn/dòng bổ sung.
- Không có nguồn số dư/tồn: không tự giả định đủ nguyên liệu.
- Phân công sai xưởng: Quản đốc không xem/xử lý nội dung SX ngoài phân công; GD/ADMIN duyệt theo UC.
- KHSX cho xem có trạng thái “Đang sản xuất/Hoàn thành” trong UC nhưng CHECK hiện chỉ có 4 trạng thái: chưa thêm trạng thái để dựng fixture.

## Excel ở M2

UC bắt buộc .xlsx. Đề xuất workbook có các trường nguồn maKHSX, maDH, ngày, maMH, maX, slSX; tên sheet/cột, cách nhóm nhiều dòng, quy tắc trùng mã và mẫu cụ thể phải được đối chiếu/chốt trước triển khai. Không đổi thành CSV và không viết parser Excel tạm.

Nếu cần PhpSpreadsheet, trình bày ngoại lệ Composer tối thiểu để người dùng duyệt ở M2. Chưa thêm Composer, thư viện hoặc file Excel giả trong M1.5.

Chỉ sau khi bộ fixture được duyệt mới viết seed riêng, chạy trên DEV copy, ghi đúng thứ tự FK và đối chiếu chứng từ/tồn. Tạo lô độc lập tuyệt đối không cộng tồn.
