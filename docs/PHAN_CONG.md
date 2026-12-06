# Bảng phân công — Team 7 · No1 Quản lý mượn và trả thiết bị

Theo bảng chia việc `assigne_list.md` của giảng viên. Điểm khối lượng: Dễ = 1 · Vừa = 2 · Khó = 3. **BB** = Bắt buộc, **NC** = Nâng cao (tùy chọn, làm ở T5).

| Vai | Thành viên | MSSV | GitHub | BB | NC | Review chéo phần của |
|---|---|---|---|---|---|---|
| **A** — Tài khoản & phân quyền | **Hoàng** | 22001584 | [hoangdoanhus](https://github.com/hoangdoanhus) | 10 | 1 | C |
| **B** — Phòng học, thiết bị & lịch sử (admin) | **Dũng** | 23001846 | [Terivn](https://github.com/Terivn) | 8 | 3 | A |
| **C** — Loại thiết bị & mượn / trả | **Phát** | 23001912 | [phatelab](https://github.com/phatelab) | 9 | 4 | B |

## A (Hoàng) — Tài khoản & phân quyền

| Màn hình | BB | NC | Mốc |
|---|---|---|---|
| No1 Login + Home (đăng nhập gộp, 2 trang chủ, khối quên mật khẩu) | 3 | | T2: đăng nhập / đăng xuất, quyền, khung trang chủ · T4: quên mật khẩu |
| No12 [Admin] Quản lý user (khóa / mở khóa / xóa / reset mật khẩu + email) | 2 | | T4 |
| No13 [User] Đăng ký + email kích hoạt | 2 | | T4 |
| No14 [User] Kích hoạt email | 1 | | T4 |
| No15 [User] Hồ sơ (tên, avatar, tự giới thiệu, đổi mật khẩu) | 2 | | T5 |
| _BATCH Xóa user chưa kích hoạt (cron)_ | | 1 | NC: T5 |
| **Tệp dùng chung:** `app/common/auth.php` (T2), `app/common/mail.php` (T4) | | | |

## B (Dũng) — Phòng học, thiết bị & lịch sử (admin)

| Màn hình | BB | NC | Mốc |
|---|---|---|---|
| No2 [Admin] Phòng học > tìm kiếm | 1 | | T2 |
| No3 [Admin] Phòng học > Đăng ký | 1 | | T2 |
| No4 [Admin] Phòng học > Sửa | 1 | | T4 |
| No8 [Admin] Thiết bị > tìm kiếm (lọc loại, khả dụng, tình trạng mượn) | 2 | | T4 |
| No9 [Admin] Thiết bị > Đăng ký (mã theo loại, 1 ảnh). NC: nhiều ảnh | 1 | 1 | BB: T4 · NC: T5 |
| No10 [Admin] Thiết bị > Sửa (đổi ảnh). NC: xóa / thêm từng ảnh | 1 | 1 | BB: T4 · NC: T5 |
| No11 [Admin] Thiết bị > Lịch sử mượn (lọc, phân trang). NC: Export CSV | 1 | 1 | BB: T4 · NC: T5 |
| **Tệp dùng chung:** `app/common/upload.php`, header Vue (avatar + menu con) | | | |

## C (Phát) — Loại thiết bị & mượn / trả

| Màn hình | BB | NC | Mốc |
|---|---|---|---|
| No5 [Admin] Loại thiết bị > tìm kiếm | 1 | | T2 |
| No6 [Admin] Loại thiết bị > Đăng ký (mã 2 chữ, giờ mượn tối đa) | 1 | | T2 |
| No7 [Admin] Loại thiết bị > Sửa | 1 | | T4 |
| No16 [User] Thiết bị > tìm kiếm (checkbox "tôi đang mượn") | 2 | | T4 |
| No17 [User] Thiết bị > mượn (giờ tối đa theo loại, chống mượn trùng, 1 ảnh). NC: popup, nhiều ảnh | 2 | 1 | BB: T4 · NC: T5 |
| No18 [User] Thiết bị > trả. NC: popup | 1 | 1 | BB: T4 · NC: T5 |
| Tổng quan hôm nay trên TRANG CHỦ (ADMIN) (đang mượn, quá hạn trả) | 1 | | T5 |
| _BATCH Nhắc trả thiết bị quá hạn (cron, email, chống gửi lặp)_ | | 2 | NC: T5 |
| **Tệp dùng chung:** `database/schema.sql` (chốt), `final-frontend/src/services/api.js` | | | |

> Cách chia tệp dùng chung: A giữ các tệp liên quan đến tài khoản; B nhận 2 tệp vì phần BB của B ít điểm nhất (8 điểm).
