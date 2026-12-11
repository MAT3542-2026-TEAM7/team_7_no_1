-- =====================================================================
-- Seed 01 — A (Hoàng): admins, users
-- Chạy ngay sau schema.sql (DB mới). ID ghi rõ để seed lượt mượn (04) tham chiếu ổn định.
--
-- Tài khoản demo (cột password chỉ lưu mã băm bcrypt, không lưu mật khẩu gốc):
--   admin001 / admin123              admin đã kích hoạt
--   admin002 / admin123              admin chưa kích hoạt (actived_flag = 0) → không đăng nhập được
--   user01…user06@example.com / teacher123
--     user01, user02, user03         Hoạt động (user03 đang yêu cầu cấp lại mật khẩu)
--     user04                         Bị khóa
--     user05                         Chưa kích hoạt, đăng ký 2 giờ trước (link còn hạn)
--     user06                         Chưa kích hoạt, đăng ký 25 giờ trước (batch xóa phải xóa user này)
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- admins: mật khẩu = password_hash('admin123', PASSWORD_BCRYPT)
-- ---------------------------------------------------------------------
INSERT INTO admins (id, login_id, password, actived_flag) VALUES
  (1, 'admin001', '$2y$12$CkJIsCWD4P3aa3K5Dqim/.NkoQ5U4AvnfMKkE1GS3T1qBeRL438Ni', 1),
  (2, 'admin002', '$2y$12$bhClSJopOPXNJA.Gb1rvZOwJMbWHEXodQTQPNcyRs6UUjzlIUzSQu', 0);

-- ---------------------------------------------------------------------
-- users: mật khẩu = password_hash('teacher123', PASSWORD_DEFAULT)
-- ---------------------------------------------------------------------
INSERT INTO users
  (id, email, password, name, avatar, introduction, status,
   activation_token, token_expired, last_login, reset_requested, reset_requested_at, created)
VALUES
  (1, 'user01@example.com', '$2y$12$MUDY/B/eT5tbP5YE30bDZuIzBmFefqiCeyNASirp5wyOaey43Lamq',
   'Nguyễn Văn An', '', 'Giáo viên Toán, phụ trách các lớp khối 10.', 1,
   '', NULL, NOW() - INTERVAL 1 DAY, 0, NULL, NOW() - INTERVAL 30 DAY),

  (2, 'user02@example.com', '$2y$12$sIaoH/T0LdmGyISq5DFMdOmKNtqIYFoftQjDeKRG9sXia1CPWWRyO',
   'Trần Văn Hoa', '', 'Giáo viên Tin học, thường dùng máy chiếu và laptop.', 1,
   '', NULL, NOW() - INTERVAL 3 HOUR, 0, NULL, NOW() - INTERVAL 20 DAY),

  (3, 'user03@example.com', '$2y$12$ZQh2Zf09E1nU5ao3TBCPx.HAHetlgpb1hQAhSJ6siwaKfqC2C.mUu',
   'Lê Văn Dung', '', 'Giáo viên Vật lý.', 1,
   '', NULL, NOW() - INTERVAL 5 DAY, 1, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 15 DAY),

  (4, 'user04@example.com', '$2y$12$EcV6cSNg8QtIdFOirZunRO8iEDvoOgqPASYEV.uiR2YcfCPqH1gkC',
   'Phạm Thị Minh', '', 'Giáo viên Ngữ văn.', 2,
   '', NULL, NOW() - INTERVAL 10 DAY, 0, NULL, NOW() - INTERVAL 25 DAY),

  (5, 'user05@example.com', '$2y$12$dVf3O2mSlmyAVn7R7SAKyOTD57ve9vD1XPyQn5yC2HepuoJhb0xH.',
   'Hoàng Thị Hải', '', NULL, 0,
   '37a04814461cd6a36931beca61d48b4c5da2fbbcaf708bffc51340f1a94570e3',
   NOW() + INTERVAL 22 HOUR, NULL, 0, NULL, NOW() - INTERVAL 2 HOUR),

  (6, 'user06@example.com', '$2y$12$reaulU3cT1ccUcuW2wMKquHJ1qN4XScgpxsIcbF3VyQat1qU2BUD2',
   'Vũ Thị Cường', '', NULL, 0,
   '6947b284512c9d99a403596b6bdc2ea29a36a74cfb20ea4e90ff36a3808cb014',
   NOW() - INTERVAL 1 HOUR, NULL, 0, NULL, NOW() - INTERVAL 25 HOUR);
