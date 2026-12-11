# Quy ước làm việc chung

## 1. Git

```
main      ← chỉ chứa bản NỘP theo mốc (nhánh thầy xem). Không push thẳng.
develop   ← nhánh tích hợp hằng ngày
feature/<A|B|C>-noXX-<mô-tả>   ← mỗi chức năng một nhánh, tách từ develop
```

- Repo để **public**, thầy chấm trực tiếp trên GitHub. Hạn mỗi mốc là **23:59 chủ nhật**: trước giờ đó phải merge xong vào `main` và gắn tag.
- Tạo nhánh: `git switch develop && git pull && git switch -c feature/B-no02-classroom-search`
- Xong thì push nhánh và tạo **Pull Request vào `develop`**. Người review theo review chéo: **A review C, B review A, C review B**. Chỉ merge khi đã được duyệt.
- Đến mốc nộp: tạo PR `develop` → `main` chứa **đúng phần của mốc đó**, rồi gắn tag `t2` / `t4` / `t5`. Làm trước phần của mốc sau thì cứ để ở nhánh feature, chưa merge.
- Commit message ghi số màn hình ở đầu, ví dụ: `[No02] API tìm kiếm phòng học`, `[No17] Kiểm tra max_hours khi mượn`
- Pull `develop` mỗi ngày trước khi code. PR nên nhỏ (1 màn hình hoặc 1 phần màn hình).
- **Không commit:** `final-api/app/common/config.local.php` (mật khẩu SMTP), `node_modules/`, ảnh người dùng upload. `.gitignore` đã chặn sẵn các tệp này. Repo là public nên đây là điều bắt buộc: mật khẩu email đã lên GitHub thì coi như lộ, phải đổi ngay.

## 2. Ai sở hữu tệp nào

Chỉ người sở hữu được sửa tệp đó. Nếu cần thay đổi tệp của người khác, nhắn người đó.

| Tệp / thư mục | Người sở hữu |
|---|---|
| `final-api/app/common/db.php`, `api.php`, `app/controller/common.php`, `announcement.*` | Bộ khung của thầy. **Không viết lại.** Hàm validate của mình đặt trong controller của mình, không dồn vào `common.php` |
| `final-api/app/common/auth.php`, `mail.php`, `config.local.example.php` | A |
| `final-api/app/common/upload.php` | B |
| `database/schema.sql` | C chốt (muốn sửa thì báo cả nhóm) |
| `database/seed/01_admins_users.sql` · `02_device_types.sql` · `03_classrooms_devices.sql` · `04_transactions.sql` | A · C · B · C |
| `final-frontend/src/services/api.js` | C |
| Header Vue (`src/components/AppHeader.vue`) | B |
| CSS chung `final-frontend/src/assets/main.css` (import trong `main.js`) | Cả nhóm dùng chung. Thêm hoặc sửa thì báo cả nhóm |
| `final-frontend/src/router/routes-a.js` / `routes-b.js` / `routes-c.js` | A / B / C |

### Tên endpoint và route

Mỗi endpoint là một tệp controller (đúng kiểu mẫu `announcement.php`) cùng một tệp model trùng tên trong `app/model/`.

| Màn | Route Vue | Endpoint `final-api/app/controller/` | Người |
|---|---|---|---|
| No1 Đăng nhập / đăng xuất / phiên | `/login`, `/admin`, `/user` | `session.php` | A |
| No1 Quên mật khẩu | (khối trong `/login`) | `password_request.php` | A |
| No12 Quản lý user | `/admin/users` | `admin_users.php` | A |
| No13 Đăng ký · No14 Kích hoạt | `/register` · `/activate?token=` | `register.php` · `activate.php` | A |
| No15 Hồ sơ | `/user/profile` | `profile.php` | A |
| No2–4 Phòng học | `/admin/classrooms`, `/new`, `/:id/edit` | `classrooms.php` | B |
| No8–10 Thiết bị | `/admin/devices`, `/new`, `/:id/edit` | `devices.php` | B |
| No11 Lịch sử mượn | `/admin/history` | `history.php` (NC: `history_csv.php`) | B |
| No5–7 Loại thiết bị | `/admin/device-types`, `/new`, `/:id/edit` | `device_types.php` | C |
| No16 Thiết bị (user) | `/user/devices` | `user_devices.php` | C |
| No17–18 Mượn / Trả | `/user/devices/:id/borrow`, `/user/devices/:id/return` | `borrow.php` | C |
| Tổng quan hôm nay | (khối trong `/admin`) | `dashboard.php` | C |
| Batch (NC) | — | `final-api/batch/delete_inactive_users.php` (A), `remind_overdue.php` (C) | |

## 3. Quy ước API (PHP)

- Dùng đúng định dạng JSON của bộ khung: `{ success, code, message, data, errors }`. Lỗi validate trả **422** kèm `errors: { "tên_trường": "câu thông báo đúng như đề" }`.
- Đầu mỗi endpoint: gọi `api_init()`, rồi kiểm tra quyền ngay (`require_admin()` / `require_user()`) trước mọi xử lý khác. Chưa đăng nhập trả **401**, sai quyền trả **403**.
- Session tách riêng `$_SESSION['admin']` và `$_SESSION['user']`. Đăng nhập thành công thì gọi `session_regenerate_id(true)`.
- **Mật khẩu:** cả hai bảng đều lưu bằng `password_hash()` và kiểm tra bằng `password_verify()`. Riêng bảng `admins` ghi rõ `password_hash($mk, PASSWORD_BCRYPT)`, vì cột `password` chỉ dài `varchar(64)`. Mã bcrypt luôn dài 60 ký tự nên vừa cột; còn với `PASSWORD_DEFAULT`, mã có thể dài hơn nếu PHP đổi thuật toán mặc định. Không bao giờ lưu hay ghi log mật khẩu gốc.
- **Link kích hoạt (No13, No14):** email gửi link tới trang Vue `<FRONTEND_URL>/activate?token=…` (máy cá nhân: `http://localhost:5173/activate?token=…`). Trang này gọi `activate.php` rồi hiển thị một trong 3 trường hợp của No14: thành công, không hợp lệ, hết hạn. Link không trỏ thẳng vào tệp PHP như ví dụ trong đề, vì API chỉ trả JSON chứ không có giao diện. `FRONTEND_URL` khai báo trong `config.local.php`.
- Danh sách: `GET` kèm `page`, `per_page` (10 hoặc 20) và các bộ lọc. Trả về `{ items, pagination }` giống mẫu announcement, sắp xếp `id DESC`.
- **Luồng 3 bước NHẬP → XÁC NHẬN → HOÀN TẤT** (No3, 4, 6, 7, 9, 10, 13) dùng **1 component Vue** có biến `step`:
  1. Bấm **Xác nhận**: gửi `POST …?mode=validate`. PHP chỉ validate, không lưu. Có lỗi thì hiện dưới từng ô và giữ giá trị đã nhập.
  2. Bấm **Đăng ký / Cập nhật**: gửi lại toàn bộ dữ liệu (kể cả tệp). PHP **validate lại** (gồm kiểm tra trùng) rồi mới lưu, sau đó sang bước HOÀN TẤT.
  3. Bấm **Sửa lại**: quay về bước 1, giữ nguyên dữ liệu đã nhập.
- **Form có ảnh:** gửi `FormData` bằng **POST**, kể cả khi sửa (`POST …?id=5`), vì PHP không đọc `$_FILES` khi dùng PUT. Form không có ảnh gửi JSON như bộ khung (`read_json_body()`).
- **Ảnh:** kiểm tra đuôi tệp **và** MIME thật (`finfo`) cùng dung lượng. Lưu với tên mới `uniqid()`, DB chỉ lưu tên tệp. Thư mục: `web/avatar` (user, phòng học), `web/device`, `web/borrow`.
- **SQL:** luôn dùng prepared statement. Khi dùng LIKE, escape `%` và `_` như mẫu announcement. Thao tác nhiều bảng hoặc cần chống trùng thì dùng transaction (mượn: `SELECT … FOR UPDATE`).
- Không trả lỗi chi tiết của PHP/SQL ra màn hình; dùng `error_log()`. Bộ khung đã xử lý việc này.

## 4. Quy ước Vue

- Mọi lời gọi API đi qua `src/services/api.js`, với `credentials: 'include'` để gửi kèm cookie session.
- Chặn route ở router chỉ để giao diện dễ dùng hơn. **Kiểm tra quyền thật nằm ở PHP.**
- Không dùng `v-html` với dữ liệu người dùng nhập.
- Giao diện theo trang mẫu của đề. Lớp dùng chung (`.blk`, `.fr`/`.ctl`, `.btn`/`.btns`, `table.lst`, `.field-error`, `.alert`…) lấy từ `src/assets/main.css`; style chỉ một màn dùng thì viết trong `<style scoped>` của màn đó, không tạo thêm tệp CSS toàn cục.
- Thông báo lỗi lấy từ `errors` của API, hiển thị ngay trên / dưới ô nhập tương ứng.

## 5. Môi trường (yêu cầu chung của môn)

| Thành phần | Phiên bản |
|---|---|
| PHP | **8.6.x** (mốc 8.6.0) |
| Vue.js | **3.5.x** (mốc 3.5.47), đã ghim `~3.5.47` trong `package.json` |
| Node.js | **26.x LTS** (mốc 26.14.0), xem `.nvmrc` |
| MySQL | DB `final_course`, user `root`, mật khẩu rỗng (trùng với `db.php` của bộ khung, nên không ai phải sửa `db.php`) |

Nếu máy bạn bắt buộc phải khác cấu hình (ví dụ MySQL có mật khẩu): sửa `db.php` trên máy mình nhưng **không commit** thay đổi đó (`git update-index --assume-unchanged final-api/app/common/db.php`).
