<?php
declare(strict_types=1);

// No12 — [Admin] Quản lý user > tìm kiếm.
//
//   GET    /app/controller/admin_users.php?status=&q=&reset=1&page=&per_page=   danh sách
//   POST   /app/controller/admin_users.php {action: "lock" | "unlock" | "reset_password", id}
//   DELETE /app/controller/admin_users.php?id=
//
// Chỉ admin. Reset mật khẩu gửi email bằng app/common/mail.php; gửi lỗi thì rollBack.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/admin_users.php';

class AdminUsersController
{
    private AdminUsersModel $model;

    public function __construct(AdminUsersModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        $status = $query['status'] ?? '';
        if ($status !== '' && !in_array($status, ['0', '1', '2'], true)) {
            throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', ['status' => 'Trạng thái không hợp lệ.']);
        }
        $filters = [
            'status' => $status === '' ? null : (int) $status,
            'keyword' => search_keyword($query),
            'reset' => ($query['reset'] ?? '') === '1',
        ];

        // Mặc định 10 dòng / trang, chỉ cho chọn 10 hoặc 20.
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }

        json_response(true, 'Danh sách user.', $this->model->search($filters, $pagination));
    }

    /**
     * Khóa (1 → 2) hoặc mở khóa (2 → 1). Điều kiện UPDATE kèm status hiện tại để không xử lý trùng.
     * User bị khóa đang đăng nhập sẽ bị đăng xuất ở request kế tiếp (current_user() đọc lại status).
     */
    public function changeStatus(int $id, bool $lock): void
    {
        $user = $this->find($id);
        [$from, $to] = $lock ? [USER_STATUS_ACTIVE, USER_STATUS_LOCKED] : [USER_STATUS_LOCKED, USER_STATUS_ACTIVE];

        if (!$this->model->changeStatus($id, $from, $to)) {
            throw new ApiException(409, 'Trạng thái tài khoản đã thay đổi, vui lòng tải lại danh sách.');
        }
        json_response(true, ($lock ? 'Đã khóa tài khoản ' : 'Đã mở khóa tài khoản ') . $user['email'] . '.');
    }

    public function destroy(int $id): void
    {
        $user = $this->find($id);
        if ($this->model->hasOpenTransaction($id)) {
            throw new ApiException(409, 'User đang mượn thiết bị, không thể xóa.');
        }
        // Đã có lịch sử mượn: chỉ khóa, không xóa, để giữ lịch sử.
        if ($this->model->hasTransactions($id)) {
            throw new ApiException(409, 'User đã có lịch sử mượn, không thể xóa. Hãy khóa tài khoản để giữ lịch sử.');
        }

        $this->model->delete($id);
        delete_uploaded_image('avatar', $user['avatar']);
        json_response(true, 'Đã xóa tài khoản ' . $user['email'] . '.');
    }

    /**
     * Cấp lại mật khẩu cho user đang yêu cầu (reset_requested = 1):
     * sinh mật khẩu → UPDATE trong transaction → gửi email → commit; gửi lỗi thì rollBack.
     * Mật khẩu gốc chỉ nằm trong biến tạm để gửi email: không lưu DB, không ghi log, không trả về.
     */
    public function resetPassword(int $id): void
    {
        $user = $this->find($id);
        $password = generate_password();

        $this->model->beginTransaction();
        if (!$this->model->resetPassword($id, password_hash($password, PASSWORD_DEFAULT))) {
            $this->model->rollBack();
            throw new ApiException(409, 'Yêu cầu cấp lại mật khẩu này đã được xử lý.');
        }

        $body = "Xin chào {$user['name']},\n"
            . "Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.\n"
            . "Mật khẩu mới: {$password}\n"
            . "Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.\n"
            . "Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.";
        if (!send_mail($user['email'], '[Quản lý mượn trả thiết bị] Mật khẩu mới của bạn', $body)) {
            // Giữ nguyên mật khẩu cũ và cờ yêu cầu để admin thử lại.
            $this->model->rollBack();
            error_log('admin_users: không gửi được email mật khẩu mới cho user id ' . $id);
            throw new ApiException(500, 'Không gửi được email, vui lòng thử lại.');
        }
        $this->model->commit();

        json_response(true, 'Đã gửi mật khẩu mới tới ' . $user['email'] . '.');
    }

    private function find(int $id): array
    {
        $user = $this->model->find($id);
        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy user.');
        }
        return $user;
    }
}

/**
 * Mật khẩu ngẫu nhiên 10 ký tự, có đủ chữ hoa, chữ thường và số. Dùng random_int(), không dùng rand().
 */
function generate_password(int $length = 10): string
{
    $groups = ['ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz', '0123456789'];
    $all = implode('', $groups);

    $characters = [];
    foreach ($groups as $group) {
        $characters[] = $group[random_int(0, strlen($group) - 1)];
    }
    while (count($characters) < $length) {
        $characters[] = $all[random_int(0, strlen($all) - 1)];
    }
    // Trộn bằng random_int (Fisher–Yates) để 3 ký tự đầu không cố định nhóm.
    for ($i = count($characters) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$characters[$i], $characters[$j]] = [$characters[$j], $characters[$i]];
    }
    return implode('', $characters);
}

// Chạy khi gọi trực tiếp: /app/controller/admin_users.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_admin(); // chỉ admin; chưa đăng nhập → 401, đang là user → 403

    $method = require_method(['GET', 'POST', 'DELETE']);
    $controller = new AdminUsersController(new AdminUsersModel(db()));

    if ($method === 'GET') {
        $controller->index($_GET);
    }
    if ($method === 'DELETE') {
        $controller->destroy(positive_integer($_GET['id'] ?? null, 'id'));
    }

    $input = read_json_body();
    $id = positive_integer($input['id'] ?? null, 'id');
    switch ($input['action'] ?? '') {
        case 'lock':
            $controller->changeStatus($id, true);
            break;
        case 'unlock':
            $controller->changeStatus($id, false);
            break;
        case 'reset_password':
            $controller->resetPassword($id);
            break;
        default:
            throw new ApiException(400, 'Hành động không hợp lệ.', [
                'action' => 'Chỉ nhận "lock", "unlock" hoặc "reset_password".',
            ]);
    }
}
