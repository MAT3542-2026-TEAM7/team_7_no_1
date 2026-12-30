<?php
declare(strict_types=1);

// No16 — [User] Thiết bị > tìm kiếm.
//
//   GET /app/controller/user_devices.php
//       params: q, status=available,borrowed (chọn nhiều), my_borrowing=1, page, per_page (10|20)
//
// Chỉ user (chưa đăng nhập → 401, admin → 403). Mượn / trả nằm ở borrow.php.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user_devices.php';

class UserDevicesController
{
    public function __construct(private UserDevicesModel $model)
    {
    }

    public function index(array $query, int $userId): void
    {
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', ['per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.']);
        }

        $status = is_string($query['status'] ?? null) ? $query['status'] : '';
        $statuses = array_values(array_filter(array_map('trim', explode(',', $status)), static fn (string $item): bool => $item !== ''));
        if (array_diff($statuses, ['available', 'borrowed']) !== []) {
            throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', ['status' => 'Tình trạng không hợp lệ.']);
        }

        // "Thiết bị tôi đang mượn" lọc theo user trong session, không lấy user_id từ request.
        $onlyMine = ($query['my_borrowing'] ?? '') === '1';
        json_response(true, 'Danh sách thiết bị.', $this->model->search($userId, search_keyword($query), $statuses, $onlyMine, $pagination));
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $user = require_user();
    require_method(['GET']);

    $controller = new UserDevicesController(new UserDevicesModel(db()));
    $controller->index($_GET, (int) $user['id']);
}
