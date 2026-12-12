-- =====================================================================
-- Seed 03 — B (Dũng): classrooms, devices, device_images
-- Chạy sau schema.sql và 02_device_types.sql.
--
-- Khối INSERT IGNORE device_types ở đầu chỉ để tệp này chạy được độc lập
-- khi 02_device_types.sql của C chưa merge; nếu 02 đã chạy trước thì giữ
-- nguyên dữ liệu của C (mã loại là UNIQUE).
--
-- Ảnh mẫu nằm trong final-api/web/avatar (sample_room_*.jpg) và
-- final-api/web/device (sample_*.jpg); DB chỉ lưu tên tệp.
-- Chạy trên DB mới (schema.sql vừa import) để tránh trùng phòng học.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- device_types (dự phòng khi chưa có seed 02 của C)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO device_types (code, name, max_hours, description) VALUES
  ('MC', 'Máy chiếu', 8,  'Máy chiếu cầm tay cho phòng học.'),
  ('LT', 'Laptop',    72, 'Laptop phục vụ giảng dạy.'),
  ('LO', 'Loa kéo',   8,  'Loa kéo không dây.'),
  ('MI', 'Micro',     8,  'Micro không dây.');

-- ---------------------------------------------------------------------
-- classrooms: đủ 4 tòa nhà A5 / T3 / T4 / T5
-- ---------------------------------------------------------------------
INSERT INTO classrooms (name, avatar, description, building) VALUES
  ('Phòng thực hành 1',  'sample_room_1.jpg', 'Phòng 40 chỗ, có máy chiếu.', 'A5'),
  ('Phòng học 2',        'sample_room_2.jpg', 'Phòng 50 chỗ, có máy chiếu.', 'T3'),
  ('Phòng học 3',        'sample_room_3.jpg', 'Phòng 60 chỗ, có máy chiếu.', 'T4'),
  ('Phòng thực hành 4',  'sample_room_4.jpg', 'Phòng 70 chỗ, có máy chiếu.', 'T5'),

  ('Phòng học 5',        'sample_room_1.jpg', 'Phòng 80 chỗ, có máy chiếu.', 'A5'),
  ('Phòng học 6',        'sample_room_2.jpg', 'Phòng 40 chỗ, có máy chiếu.', 'T3'),
  ('Phòng thực hành 7',  'sample_room_3.jpg', 'Phòng 50 chỗ, có máy chiếu.', 'T4'),
  ('Phòng học 8',        'sample_room_4.jpg', 'Phòng 60 chỗ, có máy chiếu.', 'T5'),

  ('Phòng học 9',        'sample_room_1.jpg', 'Phòng 70 chỗ, có máy chiếu.', 'A5'),
  ('Phòng thực hành 10', 'sample_room_2.jpg', 'Phòng 80 chỗ, có máy chiếu.', 'T3'),
  ('Phòng học 11',       'sample_room_3.jpg', 'Phòng 40 chỗ, có máy chiếu.', 'T4'),
  ('Phòng học 12',       'sample_room_4.jpg', 'Phòng 50 chỗ, có máy chiếu.', 'T5'),

  ('Phòng thực hành 13', 'sample_room_1.jpg', 'Phòng 60 chỗ, có máy chiếu.', 'A5'),
  ('Phòng học 14',       'sample_room_2.jpg', 'Phòng 70 chỗ, có máy chiếu.', 'T3'),
  ('Phòng học 15',       'sample_room_3.jpg', 'Phòng 80 chỗ, có máy chiếu.', 'T4'),
  ('Phòng thực hành 16', 'sample_room_4.jpg', 'Phòng 40 chỗ, có máy chiếu.', 'T5');

-- ---------------------------------------------------------------------
-- devices: mỗi loại vài thiết bị, có thiết bị đang hỏng (available_flag = 0)
-- ---------------------------------------------------------------------
INSERT INTO devices (code, device_type_id, name, description, available_flag) VALUES
  ('MC0001', (SELECT id FROM device_types WHERE code = 'MC'), 'Máy chiếu Epson 01', 'Máy chiếu độ phân giải 1024x768, kèm dây HDMI.', 1),
  ('MC0002', (SELECT id FROM device_types WHERE code = 'MC'), 'Máy chiếu Epson 02', 'Máy chiếu độ phân giải 1024x768, kèm dây HDMI.', 1),
  ('MC0003', (SELECT id FROM device_types WHERE code = 'MC'), 'Máy chiếu Sony 03',  'Máy chiếu độ phân giải 1280x800, kèm dây HDMI.', 1),
  ('MC0004', (SELECT id FROM device_types WHERE code = 'MC'), 'Máy chiếu Sony 04',  'Máy chiếu đang hỏng bóng đèn, chờ sửa.', 0),

  ('LT0001', (SELECT id FROM device_types WHERE code = 'LT'), 'Laptop Dell 01',  'Dell Latitude, cài sẵn Office và trình duyệt.', 1),
  ('LT0002', (SELECT id FROM device_types WHERE code = 'LT'), 'Laptop Dell 02',  'Dell Latitude, cài sẵn Office và trình duyệt.', 1),
  ('LT0003', (SELECT id FROM device_types WHERE code = 'LT'), 'Laptop HP 03',    'HP ProBook, cài sẵn Office và trình duyệt.', 1),
  ('LT0004', (SELECT id FROM device_types WHERE code = 'LT'), 'Laptop HP 04',    'HP ProBook đang mất sạc, chờ bổ sung.', 0),

  ('LO0001', (SELECT id FROM device_types WHERE code = 'LO'), 'Loa kéo 01', 'Loa kéo Bluetooth 40W, kèm micro.', 1),
  ('LO0002', (SELECT id FROM device_types WHERE code = 'LO'), 'Loa kéo 02', 'Loa kéo Bluetooth 40W, kèm micro.', 1),
  ('LO0003', (SELECT id FROM device_types WHERE code = 'LO'), 'Loa kéo 03', 'Loa kéo Bluetooth 60W, kèm micro.', 1),

  ('MI0001', (SELECT id FROM device_types WHERE code = 'MI'), 'Micro không dây 01', 'Micro không dây kèm bộ thu.', 1),
  ('MI0002', (SELECT id FROM device_types WHERE code = 'MI'), 'Micro không dây 02', 'Micro không dây kèm bộ thu.', 1),
  ('MI0003', (SELECT id FROM device_types WHERE code = 'MI'), 'Micro không dây 03', 'Micro bị rè, đang chờ kiểm tra.', 0);

-- ---------------------------------------------------------------------
-- device_images: bản BB chỉ cần 1 ảnh / thiết bị
-- ---------------------------------------------------------------------
INSERT INTO device_images (device_id, file_name, sort_order)
SELECT id, 'sample_MC.jpg', 1 FROM devices WHERE code LIKE 'MC%';
INSERT INTO device_images (device_id, file_name, sort_order)
SELECT id, 'sample_LT.jpg', 1 FROM devices WHERE code LIKE 'LT%';
INSERT INTO device_images (device_id, file_name, sort_order)
SELECT id, 'sample_LO.jpg', 1 FROM devices WHERE code LIKE 'LO%';
INSERT INTO device_images (device_id, file_name, sort_order)
SELECT id, 'sample_MI.jpg', 1 FROM devices WHERE code LIKE 'MI%';
