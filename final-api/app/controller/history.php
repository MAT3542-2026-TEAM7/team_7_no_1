<?php
declare(strict_types=1);

// No11 — [Admin] Thiết bị > Lịch sử mượn.
//
//   GET /app/controller/history.php
//       params: q (mã hoặc tên thiết bị), borrower (tên hoặc email người mượn), page, per_page (10|20)
//
// Chỉ admin. Chưa đăng nhập → 401, sai quyền → 403.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/history.php';

class HistoryController
{
    private HistoryModel $model;

    public function __construct(HistoryModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        $deviceKeyword = search_keyword($query);
        $borrowerKeyword = $this->borrower_keyword($query);
        $pagination = $this->pagination_params($query);
        json_response(
            true,
            'Lịch sử mượn.',
            $this->model->search($deviceKeyword, $borrowerKeyword, $pagination)
        );
    }

    private function borrower_keyword(array $query): string
    {
        $value = $query['borrower'] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 100) {
            throw new ApiException(422, 'Từ khóa người mượn không hợp lệ.', [
                'borrower' => 'Từ khóa người mượn tối đa 100 ký tự.',
            ]);
        }
        return trim($value);
    }

    private function pagination_params(array $query): array
    {
        // Màn lịch sử mượn mặc định 10 dòng / trang và chỉ cho chọn 10 hoặc 20.
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }
        return $pagination;
    }
}

// Chạy khi gọi trực tiếp: /app/controller/history.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_admin(); // chỉ admin; chưa đăng nhập → 401, đang là user → 403
    require_method(['GET']);

    $controller = new HistoryController(new HistoryModel(db()));
    $controller->index($_GET);
}
