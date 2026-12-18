<?php
declare(strict_types=1);

// No14 — [User] Kích hoạt email.
//
//   GET /app/controller/activate.php?token=...
//
// Link trong email trỏ tới trang Vue /activate?token=..., trang đó gọi API này rồi hiển thị 1 trong 3 trường hợp:
//   200 thành công · 404 không hợp lệ / đã dùng · 410 hết hạn. Không cần đăng nhập.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/activate.php';

class ActivateController
{
    private ActivateModel $model;

    public function __construct(ActivateModel $model)
    {
        $this->model = $model;
    }

    public function activate(array $query): void
    {
        $token = is_string($query['token'] ?? null) ? $query['token'] : '';

        // Token hợp lệ luôn là 64 ký tự hex (bin2hex(random_bytes(32))). Kiểm tra trước để không bao giờ
        // khớp với activation_token rỗng của tài khoản đã kích hoạt.
        if (preg_match('/^[0-9a-f]{64}$/', $token) === 1) {
            // UPDATE có điều kiện còn hạn và status = 0: token chỉ dùng được 1 lần, kể cả khi bấm 2 lần cùng lúc.
            if ($this->model->activate($token)) {
                json_response(true, 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.');
            }
            if ($this->model->isExpired($token)) {
                throw new ApiException(410, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');
            }
        }
        throw new ApiException(404, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
    }
}

// Chạy khi gọi trực tiếp: /app/controller/activate.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $controller = new ActivateController(new ActivateModel(db()));
    $controller->activate($_GET);
}
