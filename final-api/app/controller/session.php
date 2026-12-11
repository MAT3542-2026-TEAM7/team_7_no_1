<?php
declare(strict_types=1);

// No1 — Đăng nhập / đăng xuất / phiên hiện tại.
//
//   GET  /app/controller/session.php                          → thông tin người đang đăng nhập
//   POST /app/controller/session.php {action: "login", login, password}
//   POST /app/controller/session.php {action: "logout"}

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/session.php';

class SessionController
{
    // Thông báo chung khi sai: không để lộ tài khoản có tồn tại hay thuộc bảng nào.
    private const WRONG_LOGIN = 'Tài khoản hoặc mật khẩu không đúng.';

    private SessionModel $model;

    public function __construct(SessionModel $model)
    {
        $this->model = $model;
    }

    /**
     * Phiên hiện tại (header dùng để hiện avatar, tên, thời gian đăng nhập).
     */
    public function show(): void
    {
        $account = current_admin() ?? current_user();
        if ($account === null) {
            throw new ApiException(401, 'Vui lòng đăng nhập.');
        }
        json_response(true, 'Phiên đăng nhập hiện tại.', $account);
    }

    /**
     * Đăng nhập chung cho user và admin, theo đúng thứ tự trong đặc tả:
     *   1. Luôn tìm bảng users trước (theo email).
     *   2. Có user: kiểm tra mật khẩu rồi đến status. Sai mật khẩu thì dừng, không thử bảng admins.
     *   3. Không có user: tìm bảng admins (login_id, actived_flag = 1) và kiểm tra mật khẩu.
     */
    public function login(array $input): void
    {
        ['login' => $login, 'password' => $password] = validate_login($input);

        // Bước 1–2: bảng users
        $user = $this->model->findUserByEmail($login);
        if ($user !== null) {
            if (!password_verify($password, $user['password'])) {
                $this->fail(self::WRONG_LOGIN);
            }
            $status = (int) $user['status'];
            if ($status === USER_STATUS_INACTIVE) {
                $this->fail('Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
            }
            if ($status === USER_STATUS_LOCKED) {
                $this->fail('Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            }
            if ($status !== USER_STATUS_ACTIVE) {
                $this->fail(self::WRONG_LOGIN);
            }

            $session = auth_login_user($user);
            $this->model->updateLastLogin((int) $user['id']);
            json_response(true, 'Đăng nhập thành công.', $session);
        }

        // Bước 3: bảng admins (mật khẩu lưu bằng password_hash(..., PASSWORD_BCRYPT))
        $admin = $this->model->findActiveAdmin($login);
        if ($admin === null || !password_verify($password, $admin['password'])) {
            $this->fail(self::WRONG_LOGIN);
        }
        json_response(true, 'Đăng nhập thành công.', auth_login_admin($admin));
    }

    public function logout(): void
    {
        auth_logout();
        json_response(true, 'Đã đăng xuất.');
    }

    /**
     * Đăng nhập thất bại: lỗi hiển thị phía trên ô "Người dùng".
     */
    private function fail(string $message): never
    {
        throw new ApiException(401, $message, ['login' => $message]);
    }
}

/**
 * Kiểm tra biểu mẫu đăng nhập theo đặc tả No1 (thông báo giữ nguyên câu chữ của đề).
 */
function validate_login(array $input): array
{
    $login = is_string($input['login'] ?? null) ? trim($input['login']) : '';
    // Mật khẩu không trim: khoảng trắng cũng là một phần của mật khẩu.
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';

    $errors = [];
    if ($login === '') {
        $errors['login'] = 'Hãy nhập login id';
    } elseif (mb_strlen($login, 'UTF-8') < 4) {
        $errors['login'] = 'Hãy nhập login id tối thiểu 4 ký tự';
    }

    if ($password === '') {
        $errors['password'] = 'Hãy nhập password';
    } elseif (mb_strlen($password, 'UTF-8') < 6) {
        $errors['password'] = 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đăng nhập.', $errors);
    }
    return ['login' => $login, 'password' => $password];
}

// Chạy khi gọi trực tiếp: /app/controller/session.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    $controller = new SessionController(new SessionModel(db()));

    if ($method === 'GET') {
        $controller->show();
    }

    $input = read_json_body();
    switch ($input['action'] ?? '') {
        case 'login':
            $controller->login($input);
            break;
        case 'logout':
            $controller->logout();
            break;
        default:
            throw new ApiException(400, 'Hành động không hợp lệ.', ['action' => 'Chỉ nhận "login" hoặc "logout".']);
    }
}
