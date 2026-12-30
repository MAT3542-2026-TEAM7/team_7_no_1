<?php
declare(strict_types=1);

// No1 — Khối QUÊN MẬT KHẨU (USER).
//
//   POST /app/controller/password_request.php {email}
//
// Chỉ ghi nhận yêu cầu (bật cờ users.reset_requested), KHÔNG gửi email.
// Admin bấm Reset mật khẩu ở màn hình Quản lý user (admin_users.php) thì mới gửi mật khẩu mới.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/password_request.php';

class PasswordRequestController
{
    // Cùng một câu cho mọi trường hợp: không để lộ email có tồn tại hay không.
    private const RECEIVED = 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.';

    // Chống gửi liên tục: cùng phiên gửi quá 5 lần trong 10 phút thì từ chối.
    private const LIMIT = 5;
    private const WINDOW_SECONDS = 600;

    private PasswordRequestModel $model;

    public function __construct(PasswordRequestModel $model)
    {
        $this->model = $model;
    }

    public function store(array $input): void
    {
        $email = validate_password_request($input);
        $this->throttle();

        // Chỉ user đang hoạt động (status = 1) mới được bật cờ; các trường hợp khác không làm gì.
        $this->model->markResetRequested($email);
        json_response(true, self::RECEIVED);
    }

    private function throttle(): void
    {
        auth_start_session();
        $now = time();
        $recent = array_values(array_filter(
            is_array($_SESSION['password_requests'] ?? null) ? $_SESSION['password_requests'] : [],
            fn ($time) => is_int($time) && $time > $now - self::WINDOW_SECONDS
        ));
        if (count($recent) >= self::LIMIT) {
            $_SESSION['password_requests'] = $recent;
            throw new ApiException(429, 'Vui lòng thử lại sau.');
        }
        $recent[] = $now;
        $_SESSION['password_requests'] = $recent;
    }
}

/**
 * Kiểm tra ô Email theo đặc tả (thông báo giữ nguyên câu chữ của đề).
 */
function validate_password_request(array $input): string
{
    $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
    if ($email === '') {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['email' => 'Hãy nhập email.']);
    }
    if (mb_strlen($email, 'UTF-8') > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['email' => 'Email không đúng định dạng.']);
    }
    return $email;
}

// Chạy khi gọi trực tiếp: /app/controller/password_request.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    $controller = new PasswordRequestController(new PasswordRequestModel(db()));
    $controller->store(read_json_body());
}
