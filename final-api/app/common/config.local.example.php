<?php
declare(strict_types=1);

// Mẫu cấu hình riêng từng máy. Sao chép thành config.local.php (cùng thư mục) rồi điền thông tin thật.
// config.local.php đã nằm trong .gitignore: KHÔNG commit tệp đó, vì repo để public.
//
// Gmail: bật xác minh 2 bước cho tài khoản, tạo "App Password" (16 ký tự) rồi điền vào 'password'.
// Không dùng mật khẩu đăng nhập Gmail.

return [
    // Địa chỉ giao diện Vue: dùng để tạo link kích hoạt trong email (No13).
    'frontend_url' => 'http://localhost:5173',

    'mail' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        // 'tls': STARTTLS (cổng 587) · 'ssl': mã hóa ngay từ đầu (cổng 465)
        // '': không mã hóa, chỉ dùng với máy chủ SMTP thử nghiệm chạy trên máy mình
        'encryption' => 'tls',
        'username' => '',          // ví dụ: ten.tai.khoan@gmail.com
        'password' => '',          // App Password
        'from_email' => '',        // thường trùng username
        'from_name' => 'Quản lý mượn trả thiết bị',
    ],
];
