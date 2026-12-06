-- =====================================================================
-- No1 — Quản lý mượn và trả thiết bị : CẤU TRÚC CSDL
-- Nguồn: đặc tả No1_muon_tra_thiet_bi.md của giảng viên, mục "DB" (8 bảng).
-- Tên DB "final_course" khớp với final-api/app/common/db.php của bộ khung.
-- Tệp chạy lại được nhiều lần (DROP rồi CREATE) — SẼ XÓA SẠCH DỮ LIỆU CŨ.
-- Dữ liệu mẫu: database/seed/*.sql (xem database/README.md).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS final_course
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE final_course;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS transaction_images, transactions, device_images, devices,
                     device_types, classrooms, users, admins;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- admins: tạo sẵn bằng SQL, không có màn hình đăng ký
-- ---------------------------------------------------------------------
CREATE TABLE admins (
  id                   INT(10)      NOT NULL AUTO_INCREMENT,
  login_id             VARCHAR(20)  NOT NULL,
  password             VARCHAR(64)  NOT NULL,
  actived_flag         INT(1)       NOT NULL DEFAULT 1 COMMENT '0: Chưa kích hoạt; 1: Đã kích hoạt',
  reset_password_token VARCHAR(100) NULL,
  updated              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_login_id (login_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- users: giáo viên tự đăng ký
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                 INT(10)      NOT NULL AUTO_INCREMENT,
  email              VARCHAR(100) NOT NULL COMMENT 'Dùng để đăng nhập',
  password           VARCHAR(255) NOT NULL COMMENT 'password_hash(); không lưu mật khẩu gốc',
  name               VARCHAR(50)  NOT NULL COMMENT 'Tên hiển thị',
  avatar             VARCHAR(250) NOT NULL DEFAULT '' COMMENT 'Tên tệp trong web/avatar; rỗng = ảnh mặc định',
  introduction       TEXT         NULL     COMMENT 'Tự giới thiệu',
  status             INT(1)       NOT NULL DEFAULT 0 COMMENT '0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa',
  activation_token   VARCHAR(64)  NOT NULL DEFAULT '' COMMENT 'bin2hex(random_bytes(32)); rỗng sau khi kích hoạt',
  token_expired      DATETIME     NULL     COMMENT 'Hạn link kích hoạt = thời điểm đăng ký + 24 giờ',
  last_login         DATETIME     NULL     COMMENT 'Lần đăng nhập gần nhất',
  reset_requested    INT(1)       NOT NULL DEFAULT 0 COMMENT '1: đang yêu cầu cấp lại mật khẩu; 0: không',
  reset_requested_at DATETIME     NULL     COMMENT 'Thời điểm yêu cầu cấp lại mật khẩu gần nhất',
  updated            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm đăng ký (batch dùng trường này)',
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_activation_token (activation_token),
  KEY idx_users_status_created (status, created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- classrooms
-- ---------------------------------------------------------------------
CREATE TABLE classrooms (
  id          INT(10)      NOT NULL AUTO_INCREMENT,
  name        VARCHAR(250) NOT NULL,
  avatar      VARCHAR(250) NOT NULL DEFAULT '' COMMENT 'Tên tệp ảnh đại diện; không lưu đường dẫn',
  description TEXT         NOT NULL,
  building    CHAR(10)     NOT NULL COMMENT 'Mã tòa nhà: A5, T3, T4, T5',
  updated     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_classrooms_building (building)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- device_types
-- ---------------------------------------------------------------------
CREATE TABLE device_types (
  id          INT(10)      NOT NULL AUTO_INCREMENT,
  code        CHAR(2)      NOT NULL COMMENT 'Mã loại = 2 ký tự đầu của mã thiết bị',
  name        VARCHAR(50)  NOT NULL COMMENT 'Tên loại',
  max_hours   INT(3)       NOT NULL DEFAULT 8 COMMENT 'Số giờ mượn tối đa của 1 lượt (1–168)',
  description VARCHAR(500) NULL,
  updated     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_device_types_code (code),
  UNIQUE KEY uq_device_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- devices
-- ---------------------------------------------------------------------
CREATE TABLE devices (
  id             INT(10)      NOT NULL AUTO_INCREMENT,
  code           CHAR(6)      NOT NULL COMMENT '6 ký tự chữ in hoa / số, vd MC0001',
  device_type_id INT(10)      NOT NULL COMMENT 'device_types.id',
  name           VARCHAR(250) NOT NULL,
  description    TEXT         NOT NULL,
  available_flag INT(1)       NOT NULL DEFAULT 1 COMMENT '1: Khả dụng; 0: Đang hỏng (không cho mượn)',
  updated        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_devices_code (code),
  KEY idx_devices_type (device_type_id),
  -- Mặc định RESTRICT: không xóa được loại còn thiết bị (PHP vẫn phải tự kiểm tra và báo lỗi theo đề)
  CONSTRAINT fk_devices_type FOREIGN KEY (device_type_id) REFERENCES device_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- device_images
-- ---------------------------------------------------------------------
CREATE TABLE device_images (
  id         INT(10)      NOT NULL AUTO_INCREMENT,
  device_id  INT(10)      NOT NULL COMMENT 'devices.id',
  file_name  VARCHAR(250) NOT NULL COMMENT 'Tên tệp trong web/device',
  sort_order INT(3)       NOT NULL DEFAULT 1 COMMENT 'Ảnh nhỏ nhất là ảnh đại diện',
  created    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_device_images_device (device_id, sort_order),
  -- Xóa thiết bị thì tự xóa bản ghi ảnh; tệp trong web/device PHP phải tự xóa
  CONSTRAINT fk_device_images_device FOREIGN KEY (device_id) REFERENCES devices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- transactions: mỗi dòng là 1 lượt mượn; returned_date IS NULL = đang mượn
-- ---------------------------------------------------------------------
CREATE TABLE transactions (
  id                     INT(10)  NOT NULL AUTO_INCREMENT,
  device_id              INT(10)  NOT NULL COMMENT 'devices.id',
  user_id                INT(10)  NOT NULL COMMENT 'users.id — giáo viên mượn',
  classroom_id           INT(10)  NOT NULL COMMENT 'classrooms.id — phòng sử dụng thiết bị',
  start_transaction_plan DATETIME NOT NULL COMMENT 'Bắt đầu dự kiến',
  end_transaction_plan   DATETIME NOT NULL COMMENT 'Kết thúc dự kiến',
  borrow_note            TEXT     NULL     COMMENT 'Ghi chú lúc mượn',
  returned_date          DATETIME NULL     COMMENT 'Thời điểm trả; NULL = đang mượn',
  return_note            TEXT     NULL     COMMENT 'Ghi chú lúc trả',
  reminded_at            DATETIME NULL     COMMENT 'Lần gần nhất batch gửi email nhắc trả (chống gửi lặp)',
  updated                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_device_open (device_id, returned_date),
  KEY idx_tx_user_open (user_id, returned_date),
  KEY idx_tx_classroom (classroom_id),
  KEY idx_tx_overdue (returned_date, end_transaction_plan),
  -- RESTRICT: không xóa được thiết bị / user / phòng học đã có lịch sử mượn (đúng nghiệp vụ của đề)
  CONSTRAINT fk_tx_device    FOREIGN KEY (device_id)    REFERENCES devices (id),
  CONSTRAINT fk_tx_user      FOREIGN KEY (user_id)      REFERENCES users (id),
  CONSTRAINT fk_tx_classroom FOREIGN KEY (classroom_id) REFERENCES classrooms (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- transaction_images: ảnh chụp lúc mượn (type 1) / lúc trả (type 2)
-- ---------------------------------------------------------------------
CREATE TABLE transaction_images (
  id             INT(10)      NOT NULL AUTO_INCREMENT,
  transaction_id INT(10)      NOT NULL COMMENT 'transactions.id',
  type           INT(1)       NOT NULL COMMENT '1: Ảnh chụp lúc mượn; 2: Ảnh chụp lúc trả',
  file_name      VARCHAR(250) NOT NULL COMMENT 'Tên tệp trong web/borrow',
  sort_order     INT(3)       NOT NULL DEFAULT 1 COMMENT 'Ảnh nhỏ nhất là ảnh đầu tiên',
  created        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_images (transaction_id, type, sort_order),
  CONSTRAINT fk_tx_images_tx FOREIGN KEY (transaction_id) REFERENCES transactions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
