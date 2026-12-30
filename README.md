# Team 7 — No1 Quản lý mượn và trả thiết bị

Đồ án cuối kỳ: hệ thống cho giáo viên (user) mượn / trả thiết bị và cho admin quản lý phòng học, loại thiết bị, thiết bị, lịch sử mượn và tài khoản.
**Kiến trúc:** Vue 3 (`final-frontend`) gọi API PHP (`final-api`, xây trên bộ khung của giảng viên), dữ liệu lưu trong MySQL.

| Vai | Thành viên | MSSV | GitHub |
|---|---|---|---|
| A — Tài khoản & phân quyền | **Hoàng** | 22001584 | [hoangdoanhus](https://github.com/hoangdoanhus) |
| B — Phòng học, thiết bị & lịch sử (admin) | **Dũng** | 23001846 | [Terivn](https://github.com/Terivn) |
| C — Loại thiết bị & mượn / trả | **Phát** | 23001912 | [phatelab](https://github.com/phatelab) |

## Tài liệu

- [docs/KE_HOACH.md](docs/KE_HOACH.md): kế hoạch 5 tuần, mốc T2 / T4 / T5, checklist
- [docs/PHAN_CONG.md](docs/PHAN_CONG.md): bảng phân công A / B / C
- [docs/QUY_UOC.md](docs/QUY_UOC.md): quy ước Git, tên tệp, API, Vue
- [docs/CHECKLIST_T4.md](docs/CHECKLIST_T4.md): checklist mốc T4 theo A / B / C, kết quả kiểm thử, lỗi còn lại

Đề bài gồm đặc tả `No1_muon_tra_thiet_bi.md`, giao diện mẫu `No1_muon_tra_thiet_bi.html` và bảng chia việc `assigne_list.md`. Đây là tài liệu của giảng viên nên không đưa lên repo. Mỗi thành viên đặt bản sao vào `docs/de-bai/` trên máy mình; thư mục này đã có trong `.gitignore`.

## Cấu trúc

```
final-api/          API PHP (bộ khung giảng viên + phần nhóm viết)
  app/common/       db.php, api.php (khung) · auth.php, mail.php, upload.php (nhóm)
  app/controller/   endpoint
  app/model/        truy vấn DB
  web/              ảnh upload: avatar/, device/, borrow/
  batch/            chương trình cron (Nâng cao)
final-frontend/     Vue 3.5 + Vite + vue-router
database/           schema.sql + seed/ (dữ liệu mẫu)
docs/               kế hoạch, phân công, quy ước (de-bai/ chỉ có trên máy từng người)
```

## Cài và chạy

Yêu cầu: PHP 8.6.x, MySQL/MariaDB, Node 26.14.0 (xem `.nvmrc`).

```bash
# 1) Tạo DB và nạp dữ liệu mẫu
mysql -u root < database/schema.sql
for f in database/seed/*.sql; do mysql -u root final_course < "$f"; done

# 2) Chạy API (cửa sổ terminal 1)
cd final-api
php -S localhost:8000

# 3) Chạy giao diện (cửa sổ terminal 2)
cd final-frontend
npm install
npm run dev          # mở http://localhost:5173
```

> Luôn mở bằng `localhost` ở cả hai phía, không dùng `127.0.0.1`, để cookie đăng nhập hoạt động.

Trong `php.ini` cần bật `extension=pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (gửi email qua TLS), và đặt `upload_max_filesize = 8M`, `post_max_size = 16M`. Mặc định PHP chỉ nhận tệp tối đa 2MB, trong khi ảnh lúc mượn / trả được phép tới 5MB.

### Cấu hình gửi email

Đăng ký tài khoản (email kích hoạt) và Reset mật khẩu (email mật khẩu mới) gửi email thật qua SMTP.

1. Sao chép `final-api/app/common/config.local.example.php` thành `config.local.php` trong cùng thư mục.
2. Với Gmail: bật xác minh 2 bước, tạo **App Password** rồi điền vào `username`, `password`, `from_email`.
3. `frontend_url` là địa chỉ giao diện Vue, dùng để tạo link kích hoạt (mặc định `http://localhost:5173`).

`config.local.php` đã nằm trong `.gitignore`, **không commit** tệp này. Gửi email lỗi thì xem log của `php -S`: lỗi được ghi kèm phản hồi của máy chủ SMTP.

## Tài khoản demo

Ô "Người dùng" ở màn hình Đăng nhập nhận email (user) hoặc login id (admin).

| Tài khoản | Mật khẩu | Ghi chú |
|---|---|---|
| `admin001` | `admin123` | Admin |
| `admin002` | `admin123` | Admin chưa kích hoạt, không đăng nhập được |
| `user01@example.com`, `user02@example.com` | `teacher123` | User hoạt động |
| `user03@example.com` | `teacher123` | User hoạt động, đang yêu cầu cấp lại mật khẩu |
| `user04@example.com` | `teacher123` | User bị khóa |
| `user05@example.com` | `teacher123` | User chưa kích hoạt, link kích hoạt còn hạn |
| `user06@example.com` | `teacher123` | User chưa kích hoạt quá 24 giờ |
