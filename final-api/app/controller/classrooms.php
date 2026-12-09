<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/classrooms.php';

class ClassroomController
{
    private const BUILDINGS = ['A5', 'T3', 'T4', 'T5'];

    private ClassroomModel $model;

    public function __construct(ClassroomModel $model)
    {
        $this->model = $model;
    }

    public function index(array $query): void
    {
        $building = $this->building_filter($query['building'] ?? '');
        $keyword = search_keyword($query);
        $pagination = $this->pagination_params($query);
        json_response(true, 'Danh sách phòng học.', $this->model->search($building, $keyword, $pagination));
    }

    public function show(int $id): void
    {
        $item = $this->model->find($id);
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }
        json_response(true, 'Phòng học đã tải.', $item);
    }

    public function store(array $input, array $files): void
    {
        $avatarFile = $this->avatar_file($files);
        $values = $this->validate_classroom($input, $avatarFile, true, null);

        if ($this->is_validate_mode()) {
            json_response(true, 'Dữ liệu hợp lệ.', $values);
        }

        $avatar = save_image_upload($avatarFile, 'avatar', 'avatar', 'Avatar', true);
        try {
            $item = $this->model->create(['avatar' => $avatar] + $values);
        } catch (Throwable $exception) {
            delete_uploaded_image('avatar', $avatar);
            throw $exception;
        }
        json_response(true, 'Bạn đã đăng ký thành công phòng học.', $item, 201);
    }

    public function update(int $id, array $input, array $files): void
    {
        $existing = $this->model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $avatarFile = $this->avatar_file($files);
        $values = $this->validate_classroom($input, $avatarFile, false, $id);

        if ($this->is_validate_mode()) {
            $values['avatar'] = $existing['avatar'];
            json_response(true, 'Dữ liệu hợp lệ.', $values);
        }

        $newAvatar = save_image_upload($avatarFile, 'avatar', 'avatar', 'Avatar', false);
        $values['avatar'] = $newAvatar ?? $existing['avatar'];

        try {
            $item = $this->model->update($id, $values);
        } catch (Throwable $exception) {
            if ($newAvatar !== null) {
                delete_uploaded_image('avatar', $newAvatar);
            }
            throw $exception;
        }

        if ($newAvatar !== null) {
            delete_uploaded_image('avatar', $existing['avatar']);
        }
        json_response(true, 'Bạn đã cập nhật thành công phòng học.', $item);
    }

    public function destroy(int $id): void
    {
        $existing = $this->model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }
        if ($this->model->hasTransactions($id)) {
            throw new ApiException(409, 'Phòng học đã có lịch sử mượn thiết bị, không thể xóa.');
        }

        $this->model->delete($id);
        delete_uploaded_image('avatar', $existing['avatar']);
        json_response(true, 'Đã xóa phòng học.');
    }

    private function validate_classroom(
        array $input,
        array $avatarFile,
        bool $avatarRequired,
        ?int $exceptId
    ): array {
        $errors = [];
        $values = ['name' => '', 'building' => '', 'description' => ''];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên phòng học.';
        } elseif (mb_strlen($name, 'UTF-8') > 100) {
            $errors['name'] = 'Không nhập quá 100 ký tự.';
        } elseif ($this->model->nameExists($name, $exceptId)) {
            $errors['name'] = 'Tên phòng học đã tồn tại.';
        }
        $values['name'] = $name;

        $building = is_string($input['building'] ?? null) ? trim($input['building']) : '';
        if ($building === '') {
            $errors['building'] = 'Hãy chọn tòa nhà.';
        } elseif (!in_array($building, self::BUILDINGS, true)) {
            $errors['building'] = 'Tòa nhà không hợp lệ.';
        }
        $values['building'] = $building;

        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        if ($description === '') {
            $errors['description'] = 'Hãy nhập mô tả chi tiết.';
        } elseif (mb_strlen($description, 'UTF-8') > 1000) {
            $errors['description'] = 'Không nhập quá 1000 ký tự.';
        }
        $values['description'] = $description;

        try {
            image_upload_extension($avatarFile, 'avatar', 'Avatar', $avatarRequired);
        } catch (ApiException $exception) {
            $errors = array_merge($errors, $exception->errors);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        }
        return $values;
    }

    private function building_filter(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !in_array($value, self::BUILDINGS, true)) {
            throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', [
                'building' => 'Tòa nhà không hợp lệ.',
            ]);
        }
        return $value;
    }

    private function pagination_params(array $query): array
    {
        // Màn phòng học mặc định 10 dòng / trang và chỉ cho chọn 10 hoặc 20.
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }
        return $pagination;
    }

    private function avatar_file(array $files): array
    {
        $file = $files['avatar'] ?? null;
        return is_array($file) ? $file : ['error' => UPLOAD_ERR_NO_FILE];
    }

    private function is_validate_mode(): bool
    {
        $mode = $_GET['mode'] ?? '';
        if ($mode === '') {
            return false;
        }
        if ($mode !== 'validate') {
            throw new ApiException(422, 'Chế độ gửi dữ liệu không hợp lệ.', [
                'mode' => 'Chỉ hỗ trợ mode=validate.',
            ]);
        }
        return true;
    }
}

/**
 * Kiểm tra quyền admin ngay đầu mỗi yêu cầu.
 *
 * TODO(B): khi auth.php của A đã merge vào develop, xóa nhánh dự phòng bên dưới.
 * Kế hoạch (mục 3) cho phép tạm bỏ kiểm tra quyền trong lúc chờ để không ngồi chờ nhau.
 */
function classrooms_require_admin(): void
{
    $authFile = __DIR__ . '/../common/auth.php';
    if (is_file($authFile)) {
        require_once $authFile;
    }
    if (function_exists('require_admin')) {
        require_admin();
        return;
    }
    error_log('classrooms.php: chưa có app/common/auth.php, tạm bỏ qua kiểm tra quyền admin.');
}

// Chạy khi gọi trực tiếp: /app/controller/classrooms.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    classrooms_require_admin();

    $method = require_method(['GET', 'POST', 'DELETE']);
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;

    if ($method === 'DELETE' && $id === null) {
        throw new ApiException(422, 'Thiếu ID phòng học.', ['id' => 'Vui lòng cung cấp ID.']);
    }

    $controller = new ClassroomController(new ClassroomModel(db()));
    switch ($method) {
        case 'GET':
            $id === null ? $controller->index($_GET) : $controller->show($id);
            break;
        case 'POST':
            if ($id === null) {
                $controller->store($_POST, $_FILES);
            } else {
                $controller->update($id, $_POST, $_FILES);
            }
            break;
        case 'DELETE':
            $controller->destroy($id);
            break;
    }
}
