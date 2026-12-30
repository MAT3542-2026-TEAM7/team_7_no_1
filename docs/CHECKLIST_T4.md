# Checklist T4 — Team 7 · No1 Quản lý mượn và trả thiết bị

> Mốc T4: hạn **23:59 CN 03/01/2027**, nộp trên nhánh `main`, tag `t4`. Cập nhật 31/12/2026.
> **Xong** nghĩa là đạt "Định nghĩa xong" trong [KE_HOACH.md](KE_HOACH.md#4-định-nghĩa-xong-cho-một-màn-hình): chạy được Vue → PHP → DB với dữ liệu mẫu, kiểm tra quyền phía server, đúng câu thông báo của đề.
> **BB** là bản Bắt buộc theo bảng thay thế ở đầu KE_HOACH.md (route riêng thay popup, 1 ảnh thay nhiều ảnh).

## A — Hoàng

| Màn / phần | Trạng thái | Ghi chú |
|---|---|---|
| No1 Đăng nhập / đăng xuất, phân quyền phía server | Xong (T2) | |
| Trang chủ admin / user, chặn route theo quyền | Xong (T2) | |
| `mail.php` gửi email qua SMTP | Xong, chưa thử Gmail thật | Đã thử với máy chủ SMTP chạy trên máy; kết nối TLS tới `smtp.gmail.com` thành công. Xem mục Lỗi còn lại |
| Khối QUÊN MẬT KHẨU | Xong | Chỉ bật cờ `reset_requested`, không gửi email |
| No12 Quản lý user | Xong | Khóa, mở khóa, xóa (chặn khi đang mượn / có lịch sử), reset mật khẩu + email, rollBack nếu gửi lỗi |
| No13 Đăng ký | Xong | 3 bước, avatar, email kích hoạt |
| No14 Kích hoạt email | Xong | Token dùng 1 lần, hết hạn sau 24 giờ |
| No15 Hồ sơ | Chưa | Thuộc T5 |

## B — Dũng

| Màn / phần | Trạng thái | Ghi chú |
|---|---|---|
| No2 Phòng học > tìm kiếm | Xong (T2) | |
| No3 Phòng học > Đăng ký | Xong (T2) | |
| No4 Phòng học > Sửa | Xong | ID không tồn tại thì về màn tìm kiếm |
| No8 Thiết bị > tìm kiếm | Xong | Nút Sửa / Xóa chỉ hiện khi Đang rảnh; chặn xóa thiết bị đã có lịch sử |
| No9 Thiết bị > Đăng ký | Xong (BB) | Gợi ý mã kế tiếp theo loại; 1 ảnh |
| No10 Thiết bị > Sửa | Xong (BB) | Đổi ảnh thì xóa tệp cũ; thiết bị đang mượn không sửa được |
| No11 Lịch sử mượn | Xong | Export CSV là phần Nâng cao (T5) |

## C — Phát

| Màn / phần | Trạng thái | Ghi chú |
|---|---|---|
| No5 Loại thiết bị > tìm kiếm | Xong (T2) | |
| No6 Loại thiết bị > Đăng ký | Xong (T2) | |
| No7 Loại thiết bị > Sửa | Xong | Không sửa được mã khi loại đã có thiết bị |
| No16 [User] Thiết bị > tìm kiếm | Xong | Chỉ thiết bị khả dụng; "Thiết bị tôi đang mượn" lọc theo user trong session |
| No17 Mượn | Xong (BB) | Transaction + `SELECT … FOR UPDATE`, kiểm tra số giờ tối đa |
| No18 Trả | Xong (BB) | `UPDATE … WHERE user_id = :me AND returned_date IS NULL` |
| Tổng quan hôm nay (trang chủ admin) | Chưa | Thuộc T5 |

## Kiểm thử trước khi nộp

Chạy trên `develop` sau khi ghép PR #14, #15, #16. DB nạp lại từ `schema.sql` và seed 01 → 04.

| Phần | Kết quả |
|---|---|
| API A, luồng nghiệm thu (đăng ký → kích hoạt → đăng nhập → mượn → trả → admin xem lịch sử, quản lý user), phân quyền chéo | 37 / 37 |
| API B: thiết bị, lịch sử mượn, phòng học > sửa | 57 / 57 |
| API C: loại thiết bị > sửa, thiết bị (user), mượn, trả | 62 / 62 |
| Giao diện trên trình duyệt: luồng user (tìm kiếm → mượn → trả) và các màn admin | 47 / 47 bước, console không có lỗi |

**Phân quyền:** với mọi API mới của T4, chưa đăng nhập bị trả 401; user gọi API admin và admin gọi API user bị trả 403.

**Nghiệp vụ khó (mượn / trả):**

- 2 user cùng bấm Mượn một thiết bị: chỉ 1 người mượn được, người còn lại nhận "Thiết bị không còn khả dụng hoặc đã có người mượn." (thử 3 lần).
- Mượn vượt số giờ tối đa: báo "{Tên loại} chỉ được mượn tối đa {n} giờ." tại ô Thời gian kết thúc. Mượn đúng bằng số giờ tối đa thì được.
- Gọi thẳng API trả thiết bị mà người khác đang mượn: bị chặn, DB không đổi.
- Trả 2 lần cùng một lượt: lần 2 báo "Lượt mượn không tồn tại hoặc đã được trả." và không để lại tệp ảnh.
- Gửi kèm `user_id` của người khác khi mượn: vẫn lưu người đang đăng nhập.

## Lỗi và việc còn lại

| # | Nội dung | Ảnh hưởng | Người | Khi nào |
|---|---|---|---|---|
| 1 | Chưa gửi thử email thật bằng Gmail + App Password | Nếu cấu hình Gmail sai, Đăng ký và Reset mật khẩu báo lỗi gửi email (dữ liệu được hoàn tác) | A | Đầu T5 |
| 2 | 3 lượt mượn mẫu trong seed 04 chưa có `transaction_images` | Cột ảnh ở Lịch sử mượn hiện "—" với dữ liệu mẫu (lượt mượn mới thì có ảnh) | C | T5 |
| 3 | PHP mặc định chỉ nhận tệp tối đa 2MB (`upload_max_filesize`) | Ảnh mượn / trả từ 2 đến 5MB bị từ chối nếu chưa chỉnh `php.ini`. README đã ghi cách chỉnh | Chung | Đã ghi README |
| 4 | Gọi API trực tiếp bằng công cụ với dữ liệu không phải UTF-8 trả lỗi 500 thay vì 422 | Không xảy ra khi dùng giao diện, vì trình duyệt luôn gửi UTF-8 | B, C | Ưu tiên thấp |
| 5 | Phần Nâng cao chưa làm: popup mượn / trả, nhiều ảnh, popup xem ảnh lớn, Export CSV, batch | Theo kế hoạch thuộc T5 và là tùy chọn | A, B, C | T5 |
| 6 | No15 Hồ sơ, Tổng quan hôm nay | Thuộc T5 | A, C | T5 |
