# database/

| Tệp | Nội dung | Phụ trách |
|---|---|---|
| `schema.sql` | Tạo DB `final_course` + 8 bảng theo mục DB của đề. Cả nhóm review ở buổi làm chung 1. | Chung (C chốt) |
| `seed/01_admins_users.sql` | admins + users | A |
| `seed/02_device_types.sql` | device_types (mã loại, `max_hours`) | C |
| `seed/03_classrooms_devices.sql` | classrooms, devices, device_images | B |
| `seed/04_transactions.sql` | transactions, transaction_images | C |

Mỗi người chỉ sửa tệp seed của mình, nhờ vậy khi merge không bị xung đột.

## Chạy

```bash
mysql -u root < database/schema.sql
for f in database/seed/*.sql; do mysql -u root final_course < "$f"; done
```

Hoặc dùng phpMyAdmin → Import, theo đúng thứ tự `schema.sql` rồi đến `01` → `04`. Phải giữ thứ tự này vì các bảng có khóa ngoại.

## Dữ liệu mẫu tối thiểu cần có

Dữ liệu dưới đây để test và để demo luồng nghiệm thu. **Không được viết cứng dữ liệu trên giao diện.**

- **A:** có 1–2 admin (`admin001`…), user ở cả 3 trạng thái 0/1/2, user có `reset_requested = 1`, và 1 user `status = 0` có `created` lùi quá 25 giờ (để test batch). Mật khẩu mẫu ghi vào README gốc để làm tài khoản demo. Trong SQL chỉ lưu **mã băm**, không lưu mật khẩu gốc. Admin: tạo mã bằng `php -r "echo password_hash('matkhau', PASSWORD_BCRYPT);"`. User: dùng `password_hash()`.
- **C (loại):** khoảng 4–5 loại, ví dụ MC Máy chiếu 8h, LT Laptop 72h, LO Loa 8h, MI Micro 8h.
- **B:** phòng học ở đủ 4 tòa A5/T3/T4/T5; mỗi loại vài thiết bị (`MC0001`…), có thiết bị `available_flag = 0`. Ảnh mẫu đặt tên `sample_*.jpg` trong `final-api/web/device/` vì `.gitignore` vẫn cho commit các tệp này.
- **C (mượn):** có lượt đang mượn, lượt **quá hạn** (`end_transaction_plan < NOW()`), lượt đã trả, và lượt của ít nhất 2 user khác nhau.
