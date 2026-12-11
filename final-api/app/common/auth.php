<?php
declare(strict_types=1);

// Đăng nhập và phân quyền phía server — dùng chung cho mọi API.
//
// Admin và user dùng session tách riêng: $_SESSION['admin'] và $_SESSION['user'].
// API của admin chỉ nhận $_SESSION['admin'], API của user chỉ nhận $_SESSION['user'].
//
// Cách dùng ở đầu một endpoint (sau api_init()):
//     $admin = require_admin();   // hoặc: $user = require_user();
// Chưa đăng nhập → 401, đăng nhập sai vai trò → 403 (Vue chuyển về màn hình Đăng nhập).

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';

const USER_STATUS_INACTIVE = 0; // Chưa kích hoạt
const USER_STATUS_ACTIVE = 1;   // Hoạt động
const USER_STATUS_LOCKED = 2;   // Bị khóa

/**
 * Mở session PHP (một lần cho mỗi request) với cookie an toàn.
 */
function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1'); // không nhận mã phiên do trình duyệt tự đặt
    session_name('NO1SESSID');
    session_set_cookie_params([
        'lifetime' => 0,      // cookie mất khi đóng trình duyệt
        'path' => '/',
        'httponly' => true,   // JavaScript không đọc được cookie phiên
        // localhost:5173 (Vue) và localhost:8000 (API) là cùng "site", nên Lax vẫn gửi cookie.
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Admin đang đăng nhập, hoặc null nếu chưa đăng nhập bằng tài khoản admin.
 */
function current_admin(): ?array
{
    auth_start_session();
    $admin = $_SESSION['admin'] ?? null;
    return is_array($admin) ? $admin : null;
}

/**
 * User đang đăng nhập, hoặc null.
 *
 * Mỗi lần gọi đều đọc lại users.status trong DB: nếu user đã bị khóa (status = 2) hoặc
 * bị xóa thì hủy phiên ngay, không đợi user tự đăng xuất.
 */
function current_user(): ?array
{
    auth_start_session();
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return null;
    }

    $statement = db()->prepare('SELECT status FROM users WHERE id = :id');
    $statement->execute(['id' => $user['id']]);
    $status = $statement->fetchColumn();

    if ($status === false || (int) $status !== USER_STATUS_ACTIVE) {
        auth_logout();
        return null;
    }
    return $user;
}

/**
 * Chỉ cho admin đi tiếp; trả về thông tin admin trong session.
 */
function require_admin(): array
{
    $admin = current_admin();
    if ($admin !== null) {
        return $admin;
    }
    if (current_user() !== null) {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng này.');
    }
    throw new ApiException(401, 'Vui lòng đăng nhập.');
}

/**
 * Chỉ cho user (status = 1) đi tiếp; trả về thông tin user trong session.
 */
function require_user(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }
    if (current_admin() !== null) {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng này.');
    }
    throw new ApiException(401, 'Vui lòng đăng nhập.');
}

/**
 * Ghi phiên đăng nhập của admin. Gọi sau khi đã kiểm tra mật khẩu.
 */
function auth_login_admin(array $admin): array
{
    auth_start_session();
    session_regenerate_id(true); // đổi mã phiên sau khi đăng nhập, chống chiếm phiên (session fixation)
    unset($_SESSION['user']);    // một phiên chỉ giữ một vai trò

    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'login_id' => $admin['login_id'],
        'role' => 'admin',
        'login_time' => date('Y-m-d H:i:s'),
    ];
    return $_SESSION['admin'];
}

/**
 * Ghi phiên đăng nhập của user. Gọi sau khi đã kiểm tra mật khẩu và status = 1.
 */
function auth_login_user(array $user): array
{
    auth_start_session();
    session_regenerate_id(true);
    unset($_SESSION['admin']);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'name' => $user['name'],
        'avatar' => $user['avatar'],
        'role' => 'user',
        'login_time' => date('Y-m-d H:i:s'),
    ];
    return $_SESSION['user'];
}

/**
 * Đăng xuất: xóa toàn bộ dữ liệu phiên và cookie phiên.
 */
function auth_logout(): void
{
    auth_start_session();
    $_SESSION = [];

    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $params['path'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}
