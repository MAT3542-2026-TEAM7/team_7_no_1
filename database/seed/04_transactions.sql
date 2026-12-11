-- Dữ liệu mẫu giao dịch. Chạy sau 01_admins_users.sql và 03_classrooms_devices.sql.
-- Cần tối thiểu hai user do seed 01 tạo ra và các thiết bị MC0001, LT0001, LO0001.
SET @user_one := (SELECT id FROM users ORDER BY id ASC LIMIT 1);
SET @user_two := (SELECT id FROM users WHERE id <> @user_one ORDER BY id ASC LIMIT 1);
SET @classroom := (SELECT id FROM classrooms ORDER BY id ASC LIMIT 1);
SET @projector := (SELECT id FROM devices WHERE code = 'MC0001' LIMIT 1);
SET @laptop := (SELECT id FROM devices WHERE code = 'LT0001' LIMIT 1);
SET @speaker := (SELECT id FROM devices WHERE code = 'LO0001' LIMIT 1);

-- Đang mượn, chưa quá hạn.
INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note)
VALUES (@projector, @user_one, @classroom, DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), 'Đang sử dụng cho tiết học.');

-- Đang mượn và quá hạn: end_transaction_plan < NOW().
INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note)
VALUES (@laptop, @user_two, @classroom, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Cần trả lại sau khi hoàn thành báo cáo.');

-- Đã trả.
INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note, returned_date, return_note)
VALUES (@speaker, @user_one, @classroom, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 4 HOUR), 'Dùng cho buổi sinh hoạt.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 3 HOUR), 'Thiết bị hoạt động bình thường.');
