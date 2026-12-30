# Kế hoạch thực hiện — Team 7 · No1 Quản lý mượn và trả thiết bị

> Đề: đặc tả `No1_muon_tra_thiet_bi.md` · Phân công: [PHAN_CONG.md](PHAN_CONG.md) · Quy ước: [QUY_UOC.md](QUY_UOC.md)
> Lập ngày 06/12/2026. Đánh dấu `[x]` khi xong, nhờ vậy tệp này cũng dùng làm checklist khi nộp T4/T5.

## 1. Mốc thời gian

| Mốc | Hạn nộp | Nộp |
|---|---|---|
| **Checkpoint đầu** | Trong tuần 1 | Link repo GitHub (public) + nhánh chính `main` |
| **T2** (~20%) | **23:59 CN 20/12/2026** | Mã nguồn, SQL + dữ liệu mẫu, bảng phân công, demo chức năng T2 |
| **T4** (+~55%) | **23:59 CN 03/01/2027** | Bản PHP + Vue đã ghép, SQL cập nhật, checklist theo A/B/C, danh sách lỗi còn lại |
| **T5** (~25% còn lại) | **23:59 CN 10/01/2027** | Mã nguồn cuối, SQL/dữ liệu mẫu, hướng dẫn cài/chạy + tài khoản demo, checklist BB/NC, kết quả kiểm thử, báo cáo cuối kỳ, đóng góp từng người |
| **Vấn đáp** | Sáng thứ Năm **14/01/2027**, phòng máy | Hỏi – đáp về đồ án và phần code của từng người |

Thầy xem bài trực tiếp trên GitHub, repo để public. Mọi thứ cần nộp (mã nguồn, SQL, tài liệu, báo cáo) đều nằm trong repo. Trước 23:59 chủ nhật của mỗi mốc, nhánh `main` phải có đủ phần của mốc đó.

**Nguyên tắc:**

1. **Nộp đúng và đủ, không làm thừa.** Nhánh `main` (nhánh thầy xem) chỉ nhận đúng phần của mốc đang nộp, và chỉ merge từ `develop` vào lúc chốt mốc (xem [QUY_UOC.md](QUY_UOC.md)).
2. **Bắt buộc (BB) trước, Nâng cao (NC) sau.** Chỉ làm NC khi BB của mình đã xong và đã ghép vào nhánh chung. NC nằm ở T5 và là tùy chọn.
3. **Mỗi chức năng đến hạn** phải chạy được từ Vue qua PHP xuống DB, kiểm tra quyền phía server, và dùng dữ liệu mẫu trong DB (không viết cứng trên giao diện).

Ở phần BB, các mục NC sau được thay bằng bản đơn giản hơn (theo `assigne_list.md`):

| NC | BB làm thay bằng |
|---|---|
| Popup mượn / trả | **Route Vue riêng** (`/user/devices/:id/borrow`, `/return`) |
| Nhiều ảnh (thiết bị, ảnh mượn / trả) | **1 ảnh** (vẫn lưu vào `device_images` / `transaction_images`, 1 dòng) |
| Popup xem ảnh lớn | Ảnh thường hiển thị trong trang |
| Export CSV, batch cron | Không có |

## 2. Lịch theo tuần

Ký hiệu người phụ trách: **(A) = Hoàng**, **(B) = Dũng**, **(C) = Phát**; **(Chung)** là việc cả nhóm làm.

### Tuần 1 · 07–13/12 · Khởi động, bắt đầu phần T2

**Buổi làm chung 1–2 (Chung):**

- [x] Chốt vai: Hoàng = A, Dũng = B, Phát = C.
- [ ] Mỗi người cài môi trường: PHP **8.6.x**, MySQL/MariaDB, Node **26.14.0**, Git. Clone repo, chạy được `php -S localhost:8000` (trong `final-api`) và `npm run dev` (trong `final-frontend`)
- [ ] Cả nhóm review `database/schema.sql` (C chốt). Import vào máy từng người
- [x] Mỗi người viết tệp seed của mình (`database/seed/01`–`04`, xem [database/README.md](../database/README.md))
- [ ] Đọc và thống nhất [QUY_UOC.md](QUY_UOC.md): định dạng API, luồng 3 bước, upload, tên tệp
- [ ] Đưa repo lên GitHub (public), gửi thầy link repo và nhánh `main`

**Việc cá nhân:**

- [x] (A) `app/common/auth.php`: `require_admin()`, `require_user()` (đọc lại `users.status` mỗi request). Xong **giữa tuần 1**, vì mọi API đều cần
- [x] (A) API đăng nhập / đăng xuất / lấy phiên hiện tại. Đăng nhập theo đúng thứ tự: tìm bảng `users` trước rồi mới đến `admins`
- [x] (A) Màn hình Đăng nhập (Vue)
- [x] (C) `final-frontend/src/services/api.js`: gọi API, gửi kèm cookie, chuyển về `/login` khi nhận 401/403. Làm ngay buổi 1 vì cả nhóm cần
- [x] (C) Seed `device_types` cho B dùng. No5 Loại thiết bị > tìm kiếm (API + Vue)
- [x] (B) Seed `classrooms` / `devices` cho C dùng. No2 Phòng học > tìm kiếm (API + Vue, lọc tòa nhà + từ khóa, phân trang 10/20, xóa có kiểm tra ràng buộc)

### Tuần 2 · 14–20/12 · Hoàn thành T2 → nộp trước 23:59 CN 20/12

- [x] (A) Khung TRANG CHỦ (ADMIN) và TRANG CHỦ (USER), có menu đúng quyền. Thử đăng nhập bằng tài khoản mẫu
- [x] (B) `app/common/upload.php`: kiểm tra đuôi tệp + MIME thật, đặt tên `uniqid()`. Header Vue: avatar tròn, tên, menu con (thời gian đăng nhập, My Profile, Logout)
- [x] (B) No3 Phòng học > Đăng ký: 3 bước NHẬP → XÁC NHẬN → HOÀN TẤT, upload avatar
- [x] (C) No6 Loại thiết bị > Đăng ký: mã 2 chữ in hoa không trùng, giờ mượn tối đa 1–168
- [ ] (A) Gửi thử email bằng SMTP thật để phát hiện lỗi cấu hình sớm (chưa cần ghép vào màn hình nào)
- [x] (Chung) Thử quyền phía server: chưa đăng nhập gọi API, user gọi API admin, admin gọi API user. Tất cả phải bị chặn
- [x] (Chung) Merge `develop` → `main`, gắn tag `t2`, nộp, demo

### Tuần 3 · 21–27/12 · T4 phần 1

- [x] (A) `app/common/mail.php` dùng SMTP thật (mật khẩu nằm trong `config.local.php`, không commit). **Xong đầu tuần**
- [x] (A) No13 Đăng ký + email kích hoạt. No14 Kích hoạt email. Khối QUÊN MẬT KHẨU (chỉ bật cờ `reset_requested`, không gửi email)
- [x] (B) No4 Phòng học > Sửa. No8 Thiết bị > tìm kiếm (lọc loại, khả dụng, tình trạng mượn)
- [x] (B) No9 Thiết bị > Đăng ký: mã theo loại, gợi ý mã tiếp theo, 1 ảnh
- [x] (C) No7 Loại thiết bị > Sửa (không cho sửa mã khi loại đã có thiết bị). No16 [User] Thiết bị > tìm kiếm (checkbox "tôi đang mượn")
- [x] (C) No17 Mượn: trong transaction, `SELECT … FOR UPDATE`, kiểm tra `max_hours`, 1 ảnh

### Tuần 4 · 28/12–03/01 · T4 phần 2 + tích hợp → nộp trước 23:59 CN 03/01 (lưu ý nghỉ Tết dương lịch 01/01)

- [x] (A) No12 Quản lý user: khóa, mở khóa, xóa, Reset mật khẩu + email (rollBack nếu gửi email lỗi)
- [x] (B) No10 Thiết bị > Sửa (đổi ảnh). No11 Lịch sử mượn (lọc, phân trang)
- [x] (C) No18 Trả (`UPDATE … WHERE user_id = :me AND returned_date IS NULL`)
- [x] (C) Thử các nghiệp vụ khó: 2 trình duyệt cùng mượn 1 thiết bị, mượn vượt giờ tối đa, gọi API trả thiết bị của người khác, trả 2 lần
- [x] (Chung) Viết checklist theo A/B/C và danh sách lỗi còn lại ([CHECKLIST_T4.md](CHECKLIST_T4.md)). Merge vào `main`, tag `t4`, nộp

### Tuần 5 · 04–10/01 · T5 → nộp trước 23:59 CN 10/01

- [ ] (A) No15 Hồ sơ: sửa tên, avatar, tự giới thiệu, đổi mật khẩu
- [ ] (C) Tổng quan hôm nay trên TRANG CHỦ (ADMIN): 4 thẻ số liệu + bảng tối đa 5 lượt quá hạn
- [ ] (Chung) Kiểm thử toàn hệ thống theo luồng nghiệm thu: thiết bị → mượn → trả → lịch sử / tổng quan. Ghi kết quả kiểm thử
- [ ] (Chung) Hoàn thiện README (cài/chạy, tài khoản demo), báo cáo cuối kỳ, bảng đóng góp từng người
- [ ] (Chung) Merge vào `main`, tag `t5`, nộp
- NC, tùy chọn, chỉ làm khi BB đã ổn:
  - [ ] (A) Batch xóa user chưa kích hoạt
  - [ ] (B) Nhiều ảnh (No9), xóa / thêm từng ảnh (No10), Export CSV (No11)
  - [ ] (C) Popup mượn / trả, nhiều ảnh lúc mượn, batch nhắc trả quá hạn

### 11–13/01 · Ôn vấn đáp

Buổi vấn đáp chỉ có hỏi – đáp, không chạy demo, nên phần ôn tập trung vào việc hiểu và giải thích được code.

- [ ] Mỗi người giải thích được luồng Vue → PHP → DB của màn mình, chỗ kiểm tra quyền phía server, prepared statement, và phần khó nhất của mình: (A) password_hash / token / session, (B) upload + kiểm tra MIME, (C) transaction + `FOR UPDATE`
- [ ] Mỗi người nắm được luồng chung của cả hệ thống: đăng nhập → thiết bị → mượn → trả → lịch sử / tổng quan, và lý do của các quyết định thiết kế trong [QUY_UOC.md](QUY_UOC.md)
- [ ] Hỏi chéo trong nhóm: mỗi người đặt câu hỏi về phần của 2 người còn lại

## 3. Phụ thuộc: ai chờ ai

| Cần | Ai làm | Hạn | Ai dùng |
|---|---|---|---|
| `schema.sql` + seed | Chung (C chốt) | Buổi chung 1 | Tất cả |
| `src/services/api.js` | C | Buổi chung 1 | Tất cả màn Vue |
| `app/common/auth.php` | A | Giữa tuần 1 | Mọi API |
| Seed `device_types` | C | Buổi chung 1 | B (thiết bị) |
| Seed `classrooms`, `devices` | B | Tuần 1 | C (mượn / trả) |
| Seed `transactions` (có lượt quá hạn) | C | Tuần 1 | B (lịch sử), C (tổng quan) |
| `app/common/upload.php` | B | Tuần 2 | B (avatar phòng, ảnh thiết bị), A (avatar user), C (ảnh mượn / trả) |
| Header Vue | B | Tuần 2 | Tất cả màn |
| `app/common/mail.php` | A | Đầu tuần 3 | A (đăng ký, reset), C (batch nhắc trả, NC) |
| Danh sách loại thiết bị cho form thiết bị | C (`device_types.php`) | Tuần 2 | B (No8, No9) |
| Chỗ đặt khối "Tổng quan hôm nay" trong trang chủ admin | A tạo chỗ, C làm component | T5 | — |

Đến hạn mà phần mình cần chưa có thì **không ngồi chờ**: tạm viết code giả (ví dụ tạm bỏ qua kiểm tra quyền, dùng dữ liệu SQL mẫu), rồi thay bằng bản thật khi có. Phải báo cả nhóm trong ngày.

## 4. Định nghĩa "xong" cho một màn hình

- [ ] Chạy được Vue → PHP → DB với dữ liệu mẫu trong DB
- [ ] API kiểm tra quyền ngay đầu file: chưa đăng nhập / sai quyền thì bị chặn (thử bằng cách gọi thẳng API)
- [ ] PHP validate đủ các điều kiện của đề, **đúng câu thông báo lỗi tiếng Việt**, giữ lại giá trị đã nhập
- [ ] Mọi câu SQL dùng prepared statement; các ràng buộc khi xóa (đã có lịch sử mượn…) báo đúng câu trong đề
- [ ] PR vào `develop` đã được người review chéo duyệt (A review C, B review A, C review B)

## 5. Rủi ro và cách xử lý

| Rủi ro | Cách xử lý |
|---|---|
| Đăng nhập xong nhưng API vẫn báo "chưa đăng nhập" (cookie session không được gửi) | Vue gọi `fetch(..., { credentials: 'include' })`. Mở cả Vue và API bằng **`localhost`**, không trộn với `127.0.0.1` |
| Email thật không gửi được (Gmail chặn) | Dùng App Password của Gmail (cần bật xác minh 2 bước). A thử ngay tuần 2 |
| Upload ảnh khi sửa không nhận được tệp | PHP không đọc `$_FILES` với PUT, nên form có ảnh luôn gửi `POST` (sửa: `POST …?id=`) |
| Giờ PHP và giờ MySQL lệch nhau (quá hạn, hạn token tính sai) | PHP dùng Asia/Ho_Chi_Minh. Kiểm tra `SELECT NOW()` có khớp giờ máy không. So sánh thời gian nên làm thống nhất ở một phía (ví dụ dùng `NOW()` trong SQL) |
| Merge bị xung đột | Mỗi người chỉ sửa tệp mình sở hữu (xem [QUY_UOC.md](QUY_UOC.md)). Pull `develop` mỗi ngày, PR nhỏ |
| Máy chưa có PHP 8.6 / MySQL / Node 26 | Cài xong trong tuần 1, trước buổi làm chung 2 |
| Làm NC khi BB chưa xong | NC chỉ bắt đầu sau khi BB của mình đã merge vào `develop` và test xong |
