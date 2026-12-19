<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/device_types.php';

function validate_device_type(array $input, DeviceTypesModel $model, ?int $exceptId = null): array
{
    $errors = [];
    $code = isset($input['code']) && is_string($input['code']) ? trim($input['code']) : '';
    $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
    $description = isset($input['description']) && is_string($input['description']) ? trim($input['description']) : '';
    $maxHours = $input['max_hours'] ?? null;

    if ($code === '') {
        $errors['code'] = 'Hãy nhập mã loại.';
    } elseif (!preg_match('/^[A-Z]{2}$/', $code)) {
        $errors['code'] = 'Mã loại phải gồm đúng 2 chữ in hoa.';
    }
    if ($name === '') {
        $errors['name'] = 'Hãy nhập tên loại.';
    } elseif (mb_strlen($name, 'UTF-8') > 50) {
        $errors['name'] = 'Không nhập quá 50 ký tự.';
    }
    if ($maxHours === null || (is_string($maxHours) && trim($maxHours) === '')) {
        $errors['max_hours'] = 'Hãy nhập số giờ mượn tối đa.';
    } elseif (filter_var($maxHours, FILTER_VALIDATE_INT) === false || (int) $maxHours < 1 || (int) $maxHours > 168) {
        $errors['max_hours'] = 'Số giờ phải là số nguyên từ 1 đến 168 (7 ngày).';
    }
    if (mb_strlen($description, 'UTF-8') > 500) {
        $errors['description'] = 'Không nhập quá 500 ký tự.';
    }

    if (!isset($errors['code']) && !isset($errors['name'])) {
        foreach ($model->existsByCodeOrName($code, $name, $exceptId) as $duplicate) {
            if ($duplicate['code'] === $code) {
                $errors['code'] = 'Mã loại đã tồn tại.';
            }
            if ($duplicate['name'] === $name) {
                $errors['name'] = 'Tên loại đã tồn tại.';
            }
        }
    }
    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin nhập.', $errors);
    }
    return ['code' => $code, 'name' => $name, 'max_hours' => (int) $maxHours, 'description' => $description === '' ? null : $description];
}

class DeviceTypesController
{
    public function __construct(private DeviceTypesModel $model)
    {
    }

    public function index(array $query): void
    {
        if (($query['all'] ?? '') === '1') {
            json_response(true, 'Đã tải toàn bộ loại thiết bị.', $this->model->all());
        }
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin nhập.', ['per_page' => 'Số dòng mỗi trang chỉ có thể là 10 hoặc 20.']);
        }
        json_response(true, 'Đã tải danh sách loại thiết bị.', $this->model->search(search_keyword($query), $pagination));
    }

    public function show(int $id): void
    {
        $item = $this->model->findById($id);
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
        }
        json_response(true, 'Đã tải loại thiết bị.', $item);
    }

    public function update(int $id, array $input, bool $validateOnly): void
    {
        $existing = $this->model->findById($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
        }
        $data = validate_device_type($input, $this->model, $id);
        if ($existing['device_count'] > 0 && $data['code'] !== $existing['code']) {
            throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin nhập.', ['code' => 'Không thể sửa mã loại khi đã có thiết bị.']);
        }
        if ($validateOnly) {
            json_response(true, 'Thông tin hợp lệ.', $data);
        }
        try {
            $item = $this->model->update($id, $data, $existing['device_count'] === 0);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin nhập.');
            }
            throw $exception;
        }
        json_response(true, 'Cập nhật loại thiết bị thành công.', $item);
    }

    public function store(array $input, bool $validateOnly): void
    {
        $data = validate_device_type($input, $this->model);
        if ($validateOnly) {
            json_response(true, 'Thông tin hợp lệ.', $data);
        }
        // Hàm validate kiểm tra trùng ngay trước khi INSERT.
        try {
            $item = $this->model->create($data);
        } catch (PDOException $exception) {
            // Chỉ mục unique là lớp bảo vệ cuối cùng khi hai yêu cầu đến đồng thời.
            if ($exception->getCode() === '23000') {
                $duplicates = $this->model->existsByCodeOrName($data['code'], $data['name']);
                $errors = [];
                foreach ($duplicates as $duplicate) {
                    if ($duplicate['code'] === $data['code']) {
                        $errors['code'] = 'Mã loại đã tồn tại.';
                    }
                    if ($duplicate['name'] === $data['name']) {
                        $errors['name'] = 'Tên loại đã tồn tại.';
                    }
                }
                throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin nhập.', $errors);
            }
            throw $exception;
        }
        json_response(true, 'Đăng ký loại thiết bị thành công.', $item, 201);
    }

    public function destroy(int $id): void
    {
        if ($this->model->countDevices($id) > 0) {
            throw new ApiException(422, 'Loại thiết bị đang có thiết bị, không thể xóa.');
        }
        try {
            $deleted = $this->model->delete($id);
        } catch (PDOException $exception) {
            // Có thể có thiết bị được thêm sau khi đếm; vẫn giữ thông báo nghiệp vụ.
            if ($exception->getCode() === '23000') {
                throw new ApiException(422, 'Loại thiết bị đang có thiết bị, không thể xóa.');
            }
            throw $exception;
        }
        if (!$deleted) {
            throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
        }
        json_response(true, 'Đã xóa loại thiết bị.');
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_admin();
    $method = require_method(['GET', 'POST', 'DELETE']);
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $controller = new DeviceTypesController(new DeviceTypesModel(db()));
    if ($method === 'GET') {
        $id === null ? $controller->index($_GET) : $controller->show($id);
    } elseif ($method === 'POST') {
        $id === null
            ? $controller->store(read_json_body(), ($_GET['mode'] ?? '') === 'validate')
            : $controller->update($id, read_json_body(), ($_GET['mode'] ?? '') === 'validate');
    } else {
        if ($id === null) {
            throw new ApiException(422, 'Vui lòng cung cấp ID loại thiết bị.', ['id' => 'Vui lòng cung cấp ID loại thiết bị.']);
        }
        $controller->destroy($id);
    }
}
