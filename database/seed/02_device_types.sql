SET NAMES utf8mb4;

-- Dữ liệu mẫu loại thiết bị. Chạy sau database/schema.sql.
INSERT INTO device_types (code, name, max_hours, description) VALUES
  ('MC', 'Máy chiếu', 8, 'Máy chiếu dùng cho giảng dạy và hội họp.'),
  ('LT', 'Laptop', 72, 'Laptop phục vụ công việc và giảng dạy.'),
  ('LO', 'Loa', 8, 'Loa di động dùng trong lớp học.'),
  ('MI', 'Micro', 8, 'Micro không dây dùng trong lớp học.'),
  ('CA', 'Camera', 24, 'Camera phục vụ ghi hình sự kiện.');
