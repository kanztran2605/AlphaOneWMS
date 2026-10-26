# Hướng dẫn giao diện chung

## Màu sắc
| Token | Màu HEX | Ứng dụng |
|---|---|---|
| primary | `#123B70` | Sidebar, header/dấu nhận diện, tiêu đề |
| action | `#2563EB` | Nút chính, trạng thái active, liên kết |
| accent | `#F97316` | Điểm nhấn từ logo, icon/ký hiệu, cột phụ biểu đồ |
| surface | `#FFFFFF` | Thẻ, form, bảng |
| background | `#F7F9FC` | Vùng nội dung |
| text | `#172B4D` | Chữ chính |
| muted | `#66758C` | Chú thích |
| border | `#DFE7F1` | Viền bảng/form |
| success | `#15803D` | Thành công |
| warning | `#B45309` | Cảnh báo trên nền sáng |
| danger | `#DC2626` | Lỗi/nguy hiểm |

Không dùng cam `#F97316` làm chữ nhỏ trên nền trắng vì thiếu tương phản; dùng `#B45309` cho cảnh báo/cam chữ.

## Khung màn hình
- Header: logo Alpha One và tên ngắn; góc phải hiển thị vai trò và Đăng xuất.
- Sidebar: dùng cùng `View/menu.php`, chỉ render mục được phép (22 chức năng), có mở/đóng menu con.
- Content: GD/Admin mở báo cáo N–X–T chuẩn UC; bốn role còn lại có ảnh welcome trong suốt trên nền trắng/xám nhạt và chữ `Chào mừng đến với Alpha One` **là HTML**.
- Trang nghiệp vụ: tiêu đề → thanh lọc/danh sách → chi tiết/biểu mẫu → nút gửi/xác nhận; dùng 1 trang chi tiết phiếu nhập TP chung với khu QC có điều kiện quyền.
- Chỉ dùng 1 font đơn giản (Arial/Segoe UI hoặc system); nút/button, bảng và trạng thái nhất quán.

## Code CSS tối thiểu (gợi ý trong style/style.css)
```css
:root {
  --primary: #123B70;
  --action: #2563EB;
  --accent: #F97316;
  --bg: #F7F9FC;
  --text: #172B4D;
  --border: #DFE7F1;
}
```
