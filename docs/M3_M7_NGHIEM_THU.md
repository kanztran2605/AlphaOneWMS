# M3–M7 PASS kỹ thuật trên DEV

Nghiệm thu ngày 25/10/2026. Không triển khai chức năng mới, không sửa code ứng dụng M1–M7 trong lượt nghiệm thu cuối.

## Kết quả

| UC | Trạng thái |
|---|---|
| M3 – Thêm lô | PASS |
| M4 – Lập YC nhập TP | PASS |
| M5 – QC thành phẩm | PASS |
| M6 – Điều phối nhập TP | PASS |
| M7 – Nhập thành phẩm | PASS |
| E2E một kho và nhiều kho | PASS trên fixture DEV |

Tích lũy **254 kiểm tra HTTP/SQL PASS duy nhất**, giữ nguyên 16 kiểm tra không DB đã PASS trước đó; audit cuối thêm 11 kiểm tra PASS. Không đếm các lần login lặp thành ca mới. Hai PHP đã sửa/thêm qua `php -l`; script PowerShell qua kiểm tra cú pháp. Các lỗi trước đó nằm trong phép quan sát prepared statement/nhãn hoa-thường của kiểm thử, đã sửa và kiểm tra lại đúng phần ảnh hưởng; không sửa Controller/Model/View.

## Môi trường, an toàn và SQL

- DB ghi duy nhất: `alphaone_dev_m3m7_20261025`. Test CLI kết nối cố định, Model chặn DB khác; bản website riêng trỏ đúng DB này. Hai tiến trình PHP XAMPP riêng ở 127.0.0.1:8097/8098.
- Đã backup mới trước từng lần script tiếp tục, lưu ngoài webroot/Git trong thư mục bằng chứng cục bộ `m3m7-20261025`. Không chạy patch mới trong lượt cuối.
- Giữ các patch DEV đã được duyệt ở lượt trước: `05_m3m7_pk_mariadb.sql` sửa hai PK nullable, `04_m3m7_bo_sung_toi_thieu.proposed.sql` thêm metadata khai báo lô và JSON/phiên bản QC. Vẫn **41 bảng InnoDB, 92 FK**, không orphan kể cả FK ghép; FK/CHECK bật. PK phiếu là maPYCN, PK chi tiết nhập là maCTPN; maPYCNguon/maPBN nullable.
- `alphaone` và `alphaone_dev_m2final_20261025`: hash dữ liệu/schema **cả 41 bảng khớp snapshot trước kiểm thử**. Không ghi hai DB nguồn. SQL gốc không sửa; SHA256 `656A8BB36DA577DCD09DC1AFC1873B1F7433B3F9D2772C5E98ED8998E1016433`.
- Hash mẫu MANUAL, toàn bộ tài khoản và tồn nguyên liệu trước/sau giống nhau. Không đưa mật khẩu, cookie hoặc backup vào Git.
- Chỉ thêm các fixture kiểm thử có nhãn DEV: RACE2–RACE5, CAP, CONN/CONN2 và HOLD, dùng phần còn lại của các KHSX DEV đã duyệt. Không xóa hoặc reset kết quả cũ; tồn mới đều có phiếu nhập xác nhận, không seed trực tiếp vào TonKho.
- Tiêu chí QC DEV_QC_V1 và BOM M2 vẫn là **giả định kiểm thử đã được cho phép**, không phải tiêu chuẩn/định mức thật của nhà máy.

## E2E, phân quyền, đồng thời và rollback

- E2E một kho đã giữ nguyên: 100 yêu cầu → 90 đạt + hai nhóm lỗi 6/4 → điều phối90 → nhập60 rồi30 chia vị trí → nguồn DA_NHAP_KHO. Gửi lại ticket không tạo chứng từ/tồn trùng; mẫu100 nhập60+40 đã PASS.
- E2E nhiều kho: phiếu `YC228F7F544B126ECADE`, lô `M37_LO_MULTI`, KHSX `KH_M37_04`: TP01 nhận20, TP02 nhận20, mỗi kho có nhóm điều phối riêng. NVQLK TP01/TP02 bị chặn thao tác hoặc đọc phiếu của kho kia qua URL. Nguồn chỉ hoàn tất sau khi cả hai kho nhập đủ.
- **SP01 chính thức chỉ thuộc TP01.** SP01–TP02 là ngoại lệ GIẢ ĐỊNH cô lập được người dùng cho phép để kiểm thử khả năng nhiều kho. Quan hệ được thêm tạm và **đã gỡ trong finally**. Hai mươi bút và chứng từ TP02 còn trong lịch sử fixture DEV, không phải dữ liệu kho chính thức và không chuyển sang DB chính.
- Sức chứa: từ chối khi thiếu chỗ; từ chối kho chưa có NVQLK; kiểm tra lại vị trí ngừng hoạt động/sức chứa giảm sau xem trước; chặn cộng dồn nhiều vị trí vượt phần được giao. Ca giữ chỗ: vật lý còn30, phân bổ20 không tăng tồn, chỉ còn10 khả dụng nên không cho phân bổ thêm20; nhập10+10 đúng vị trí thành công. Sức chứa và phân công tạm đều khôi phục.
- Đồng thời: hai connection độc lập cùng tại SELECT FOR UPDATE khi barrier còn giữ nguồn, quan sát khóa trong DEV; sau nhả khóa, HTTP **303 + 422**, chỉ **một COMMIT**, một phiếu nhập, tồn tăng20 đúng một lần. Ca cuối: `YC8EDF7E1F6C656E3DFF` / `M37_LO_RACE5`.
- Mất kết nối: trigger chỉ trên DEV/đúng maPBN lấy named lock để xác định chính xác connection đang xử lý; ngắt duy nhất connection đó sau khi đã ghi chứng từ/tồn và trước UPDATE phân bổ. HTTP503; hash năm bảng liên quan trước/sau giống nhau, named lock tự giải phóng. Nhập lại20 thành công, không trùng. Ca cuối `YC15A0C54F66C2A0BA2C` / `M37_LO_CONN2`.
- Giữ các ca rollback đã PASS trước: M4 sau INSERT chi tiết; M5 sau INSERT hàng lỗi/UPDATE QC; M6 sau INSERT phân bổ; M7 sau INSERT phiếu/chi tiết/tồn và UPDATE tồn/phân bổ/trạng thái. Không còn trigger thử nghiệm.
- Smoke HTTP các View sau chỉnh sửa trước đây đều200, không Warning/Notice/Fatal; M4/M5 dùng chung chi tiết và đúng quyền sửa QC. RBAC, POST, CSRF, whitelist action đã PASS.

## Đối chiếu tồn cuối

Tổng tồn thành phẩm của các lô M37: **430 bút = 430 bút trên phiếu nhập đã xác nhận**, kiểm tra cả hai chiều chứng từ ↔ tồn theo lô/vị trí. Tổng slDaNhap khớp chứng từ; tổng phân bổ khớp QC đạt từng dòng; trạng thái phần/phiếu đúng; không trùng mã phiếu, cặp lô-vị trí hoặc hàng lỗi.

| Lô/nhóm fixture | Tồn bút |
|---|---:|
| M37_LO_E2E | 90 |
| M37_LO_GOOD | 100 |
| M37_LO_MULTI | 40 (20 TP01 + 20 TP02 ngoại lệ DEV) |
| M37_LO_FAULT | 20 |
| RACE, RACE2, RACE3, RACE4, RACE5 | 100 (20/lô) |
| CAP, CONN, CONN2 | 60 (20/lô) |
| M37_LO_HOLD | 20 |
| MANUAL, BAD, RB4, RB5, RB6 | 0 |

Tồn nguyên liệu giữ nguyên. Không cộng hàng QC lỗi vào tồn thành phẩm.

## File thay đổi trong lượt nghiệm thu cuối

- `tests/m3m7_kiem_thu.php`: quan sát đồng thời bằng barrier/prepared statement; định danh connection bằng named lock; kiểm tra giữ chỗ, View và URL khác kho.
- `tests/m3m7_tiep_tuc.ps1`: thêm FromPhase để tiếp tục đúng phần chưa xong, giữ snapshot/audit cuối; backup trước ghi, chỉ DEV.
- `tests/m3m7_audit.php` (mới): audit chỉ đọc PK/FK/orphan, mẫu MANUAL/tài khoản/nguyên liệu, phân bổ/trạng thái và tồn cuối.
- Tài liệu này: cập nhật kết luận. Code MVC nguồn và bản website DEV có hash khớp; không sửa code nghiệp vụ.

Bằng chứng cục bộ ngoài Git: `test-state.json`, `audit-final-before.json`, `audit-final.json`, `race-waiting.json`, `innodb-race.txt`, `disconnect-target.json`, `disconnect-result.json` và các backup. Báo cáo BLOCKED cũ được giữ tại `M3_M7_NGHIEM_THU-before-final.md` trong cùng thư mục bằng chứng.

## Tự kiểm tra

Mở **http://127.0.0.1:8097/index.php**, sử dụng mật khẩu cục bộ đã có, không đăng nhập nhầm website chính cổng80.

1. `quandoc`: `?page=yeu_cau_nhap_thanh_pham&id=YCFA010A9BD41E6D7BA8&khsx=KH_M37_07`.
2. `qc`: mở `?page=kiem_dinh_thanh_pham&id=YCFA010A9BD41E6D7BA8`, lưu nháp/hoàn tất tổng20 theo tiêu chí GIẢ ĐỊNH.
3. `dieuphoi`: mở `?page=dieu_phoi_nhap&id=YCFA010A9BD41E6D7BA8`, phân bổ lượng đạt vào **TP01**.
4. `quanlykho`: `?page=lap_phieu_nhap`, chọn nhóm vừa giao, xem trước rồi nhập từng phần tại M37_TP1_A/B.

Mẫu MANUAL được giữ nguyên lúc bàn giao: phiếu CHO_KIEM_DINH, lô `M37_LO_MANUAL`, KHSX `KH_M37_07`, lượng20, tồn0. Sau khi người dùng tự thao tác, hash MANUAL sẽ khác snapshot nghiệm thu; đó là thay đổi chủ động sau bàn giao.

Có thể xem lịch sử nhiều kho bằng Admin tại `?page=dieu_phoi_nhap&id=YC228F7F544B126ECADE`; đây là lịch sử ngoại lệ DEV, không tái tạo quan hệ SP01–TP02. phpMyAdmin phải chọn đúng DB DEV.

Bộ kiểm thử tạo chứng từ thật và đã hoàn tất, **không chạy lại toàn bộ trên fixture đã dùng**. Nếu cần kiểm lại riêng audit chỉ đọc:

```powershell
C:\xampp\php\php.exe tests/m3m7_audit.php --output='C:\Users\quock\.codex\visualizations\2026\10\24\01a16f5c-ad44-7f63-8905-8a586ed117d6\m3m7-20261025'
```

Không còn nhánh nghiệm thu bị chặn. **M3–M7 PASS kỹ thuật trên DEV**. Dừng tại đây, không triển khai chức năng tiếp theo.
