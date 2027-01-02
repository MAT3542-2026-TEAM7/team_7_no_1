<?php
declare(strict_types=1);

// No8–No10 — [Admin] Thiết bị: tìm kiếm, đăng ký, sửa, xóa.
//
//   GET    /app/controller/devices.php                         → danh sách + bộ lọc
//          params: q, device_type_id, available=0,1, borrow_status=borrowed,free, page, per_page (10|20)
//   GET    /app/controller/devices.php?id=5                    → dữ liệu màn sửa (chỉ khi thiết bị đang rảnh)
//   GET    /app/controller/devices.php?types=1                 → loại thiết bị kèm gợi ý mã kế tiếp (cho ô chọn)
//   POST   /app/controller/devices.php                         → đăng ký; ...?mode=validate → chỉ kiểm tra
//          FormData: code, device_type_id, name, description, available_flag, images[] (tối đa 10 ảnh)
//   POST   /app/controller/devices.php?id=5                    → cập nhật; ...?mode=validate → chỉ kiểm tra
//          thêm delete_image_ids[] (id ảnh cũ cần xóa)
//   DELETE /app/controller/devices.php?id=5                    → xóa
//
// Chỉ admin. Chưa đăng nhập → 401, sai quyền → 403.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/devices.php';

class DeviceController
{
    private const HAS_HISTORY_MESSAGE = 'Thiết bị đã có lịch sử mượn, không thể xóa. Hãy bỏ chọn Khả dụng để ngừng cho mượn.';

    private DeviceModel $model;

    public function __construct(DeviceModel $model)
    {
        $this->model = $model;
    }

    public function types(): void
    {
        json_response(true, 'Danh sách loại thiết bị.', ['items' => $this->model->allTypes()]);
    }

    public function index(array $query): void
    {
        $typeId = $this->type_filter($query);
        $keyword = search_keyword($query);
        $available = $this->available_filter($query['available'] ?? '');
        $borrowStatus = $this->borrow_status_filter($query['borrow_status'] ?? '');
        $pagination = $this->pagination_params($query);
        json_response(
            true,
            'Danh sách thiết bị.',
            $this->model->search($typeId, $keyword, $available, $borrowStatus, $pagination)
        );
    }

    public function show(int $id): void
    {
        $item = $this->model->find($id);
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }
        if ($item['is_borrowed']) {
            throw new ApiException(409, 'Thiết bị đang được mượn, không thể sửa.');
        }
        json_response(true, 'Thiết bị đã tải.', $item);
    }

    public function store(array $input, array $files): void
    {
        $newFiles = uploaded_files($files, 'images');
        $values = $this->validate_device($input, null, $newFiles);

        if ($this->is_validate_mode()) {
            json_response(true, 'Dữ liệu hợp lệ.', $values);
        }

        $savedImages = [];
        try {
            foreach ($newFiles as $file) {
                $image = save_image_upload($file, 'device', 'images', 'Ảnh thiết bị', true);
                if ($image !== null) {
                    $savedImages[] = $image;
                }
            }
            $item = $this->model->create($values + ['images' => $savedImages]);
        } catch (Throwable $exception) {
            foreach ($savedImages as $image) {
                delete_uploaded_image('device', $image);
            }
            throw $this->duplicate_or_rethrow($exception);
        }
        json_response(true, 'Bạn đã đăng ký thành công thiết bị.', $item, 201);
    }

    public function update(int $id, array $input, array $files): void
    {
        $existing = $this->model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }
        if ($existing['is_borrowed']) {
            throw new ApiException(409, 'Thiết bị đang được mượn, không thể sửa.');
        }

        $newFiles = uploaded_files($files, 'images');
        $deleteImageIds = $this->delete_image_ids($input, $existing);
        $values = $this->validate_device($input, $existing, $newFiles, $deleteImageIds);

        if ($this->is_validate_mode()) {
            $values['image'] = $existing['image'];
            json_response(true, 'Dữ liệu hợp lệ.', $values);
        }

        $savedImages = [];
        try {
            foreach ($newFiles as $file) {
                $image = save_image_upload($file, 'device', 'images', 'Ảnh thiết bị', true);
                if ($image !== null) {
                    $savedImages[] = $image;
                }
            }
            $result = $this->model->update($id, $values + [
                'images' => $savedImages,
                'delete_image_ids' => $deleteImageIds,
            ]);
        } catch (Throwable $exception) {
            foreach ($savedImages as $image) {
                delete_uploaded_image('device', $image);
            }
            throw $this->duplicate_or_rethrow($exception);
        }

        foreach ($result['deleted_files'] as $oldImage) {
            delete_uploaded_image('device', $oldImage);
        }
        json_response(true, 'Bạn đã cập nhật thành công thiết bị.', $result['item']);
    }

    public function destroy(int $id): void
    {
        $existing = $this->model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }
        if ($this->model->hasTransactions($id)) {
            throw new ApiException(409, self::HAS_HISTORY_MESSAGE);
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $exception) {
            // Có thể có lượt mượn được tạo sau khi kiểm tra; khóa ngoại RESTRICT chặn xóa.
            if ($exception->getCode() === '23000') {
                throw new ApiException(409, self::HAS_HISTORY_MESSAGE);
            }
            throw $exception;
        }
        foreach ($existing['images'] as $image) {
            delete_uploaded_image('device', $image['file_name']);
        }
        json_response(true, 'Đã xóa thiết bị.');
    }

    /**
     * Validate dữ liệu No9 (đăng ký) / No10 (sửa). Trả về mảng giá trị đã làm sạch;
     * ném ApiException 422 kèm lỗi đúng câu thông báo của đề.
     *
     * @param array<int, array> $newFiles danh sách tệp mới đã chuẩn hóa từ $_FILES
     * @param int[] $deleteImageIds id ảnh cũ được chọn xóa (chỉ khi sửa)
     */
    private function validate_device(array $input, ?array $existing, array $newFiles, array $deleteImageIds = []): array
    {
        $errors = [];
        $values = [
            'code' => '',
            'device_type_id' => null,
            'name' => '',
            'description' => '',
            'available_flag' => 1,
        ];

        // 1) Mã thiết bị: bắt buộc, đúng 6 ký tự chữ in hoa / số, không trùng.
        $code = is_string($input['code'] ?? null) ? trim($input['code']) : '';
        if ($code === '') {
            $errors['code'] = 'Hãy nhập mã thiết bị.';
        } elseif (mb_strlen($code, 'UTF-8') !== 6) {
            $errors['code'] = 'Mã thiết bị phải đủ 6 ký tự.';
        } elseif (!preg_match('/^[A-Z0-9]{6}$/', $code)) {
            $errors['code'] = 'Mã thiết bị chỉ gồm chữ in hoa và số.';
        }
        $values['code'] = $code;

        // 2) Loại thiết bị: bắt buộc, phải có trong device_types.
        $typeId = null;
        $type = null;
        $typeRaw = $input['device_type_id'] ?? null;
        if ($typeRaw === null || (is_string($typeRaw) && trim($typeRaw) === '')) {
            $errors['device_type_id'] = 'Hãy chọn loại thiết bị.';
        } elseif (
            (!is_int($typeRaw) && !is_string($typeRaw))
            || filter_var($typeRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
        ) {
            $errors['device_type_id'] = 'Loại thiết bị không hợp lệ.';
        } else {
            $typeId = (int) $typeRaw;
            $type = $this->model->findType($typeId);
            if ($type === null) {
                $errors['device_type_id'] = 'Loại thiết bị không hợp lệ.';
                $typeId = null;
            }
        }
        $values['device_type_id'] = $typeId;

        // 2 ký tự đầu của mã thiết bị phải là mã loại.
        if ($type !== null && !isset($errors['code']) && substr($code, 0, 2) !== $type['code']) {
            $errors['code'] = 'Mã thiết bị phải bắt đầu bằng mã loại ' . $type['code'] . '.';
        }

        // 1) Mã thiết bị không trùng (khi sửa loại trừ chính bản ghi đang sửa).
        if (!isset($errors['code']) && $this->model->codeExists($code, $existing['id'] ?? null)) {
            $errors['code'] = 'Mã thiết bị đã tồn tại.';
        }

        // 3) Tên thiết bị: bắt buộc, tối đa 100 ký tự.
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên thiết bị.';
        } elseif (!mb_check_encoding($name, 'UTF-8')) {
            $errors['name'] = 'Tên thiết bị không hợp lệ.';
        } elseif (mb_strlen($name, 'UTF-8') > 100) {
            $errors['name'] = 'Không nhập quá 100 ký tự.';
        }
        $values['name'] = $name;

        // 4) Mô tả thêm: bắt buộc, tối đa 1000 ký tự.
        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        if ($description === '') {
            $errors['description'] = 'Hãy nhập mô tả chi tiết.';
        } elseif (!mb_check_encoding($description, 'UTF-8')) {
            $errors['description'] = 'Mô tả thêm không hợp lệ.';
        } elseif (mb_strlen($description, 'UTF-8') > 1000) {
            $errors['description'] = 'Không nhập quá 1000 ký tự.';
        }
        $values['description'] = $description;

        // 5) Khả dụng: không bắt buộc, mặc định chọn (1).
        $availableRaw = array_key_exists('available_flag', $input) ? $input['available_flag'] : '1';
        $available = is_bool($availableRaw)
            ? $availableRaw
            : filter_var($availableRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($available === null) {
            $errors['available_flag'] = 'Giá trị Khả dụng không hợp lệ.';
        } else {
            $values['available_flag'] = $available ? 1 : 0;
        }

        // 6) Ảnh thiết bị: bắt buộc còn ít nhất 1 ảnh (ảnh cũ giữ lại + ảnh mới),
        // tối đa 10 ảnh, mỗi ảnh jpg / jpeg / png / gif và không quá 2MB.
        $keptExisting = 0;
        if ($existing !== null) {
            foreach ($existing['images'] as $image) {
                if (!in_array($image['id'], $deleteImageIds, true)) {
                    $keptExisting++;
                }
            }
        }
        $remaining = $keptExisting + count($newFiles);
        if ($remaining > 10) {
            $errors['images'] = 'Chỉ được tối đa 10 ảnh.';
        } elseif ($remaining === 0) {
            $errors['images'] = 'Hãy chọn ít nhất 1 ảnh thiết bị.';
        } else {
            foreach ($newFiles as $file) {
                try {
                    image_upload_extension($file, 'images', 'Ảnh thiết bị', true);
                } catch (ApiException $exception) {
                    // Đề gộp chung một câu cho ảnh sai định dạng hoặc quá dung lượng.
                    $errors['images'] = 'Ảnh phải là jpg, jpeg, png, gif và không quá 2MB.';
                    break;
                }
            }
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        }
        return $values;
    }

    private function duplicate_or_rethrow(Throwable $exception): Throwable
    {
        if ($exception instanceof PDOException && $exception->getCode() === '23000') {
            return new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
                'code' => 'Mã thiết bị đã tồn tại.',
            ]);
        }
        return $exception;
    }

    /**
     * Đọc danh sách id ảnh cũ được chọn xóa; id không thuộc thiết bị đang sửa thì bỏ qua.
     *
     * @return int[]
     */
    private function delete_image_ids(array $input, array $existing): array
    {
        $raw = $input['delete_image_ids'] ?? [];
        if ($raw === null || $raw === '') {
            return [];
        }
        if (!is_array($raw)) {
            $raw = [$raw];
        }

        $existingIds = array_map(static fn (array $image): int => $image['id'], $existing['images']);
        $ids = [];
        foreach ($raw as $value) {
            if (
                (!is_int($value) && !is_string($value))
                || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            ) {
                throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
                    'images' => 'Ảnh thiết bị không hợp lệ.',
                ]);
            }
            $imageId = (int) $value;
            if (in_array($imageId, $existingIds, true)) {
                $ids[] = $imageId;
            }
        }
        return array_values(array_unique($ids));
    }

    private function type_filter(array $query): ?int
    {
        $value = $query['device_type_id'] ?? '';
        if ($value === '' || $value === null) {
            return null;
        }
        if (
            (!is_string($value) && !is_int($value))
            || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
        ) {
            throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', [
                'device_type_id' => 'Loại thiết bị không hợp lệ.',
            ]);
        }
        return (int) $value;
    }

    /**
     * Đọc giá trị chọn nhiều từ query: dạng mảng (available[]=1) hoặc chuỗi cách nhau bởi dấu phẩy.
     */
    private function multi_values(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_array($value)) {
            return array_values($value);
        }
        if (!is_string($value)) {
            return [''];
        }
        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $item): bool => $item !== ''
        ));
    }

    private function available_filter(mixed $value): array
    {
        $flags = [];
        foreach ($this->multi_values($value) as $item) {
            $flag = is_string($item) ? trim($item) : $item;
            if ($flag !== '0' && $flag !== '1' && $flag !== 0 && $flag !== 1) {
                throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', [
                    'available' => 'Giá trị Khả dụng không hợp lệ.',
                ]);
            }
            $flags[] = (int) $flag;
        }
        return array_values(array_unique($flags));
    }

    private function borrow_status_filter(mixed $value): array
    {
        $statuses = [];
        foreach ($this->multi_values($value) as $item) {
            if ($item !== 'borrowed' && $item !== 'free') {
                throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', [
                    'borrow_status' => 'Tình trạng mượn không hợp lệ.',
                ]);
            }
            $statuses[] = $item;
        }
        return array_values(array_unique($statuses));
    }

    private function pagination_params(array $query): array
    {
        // Màn thiết bị mặc định 10 dòng / trang và chỉ cho chọn 10 hoặc 20.
        $query['per_page'] = $query['per_page'] ?? 10;
        $pagination = pagination_params($query);
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.',
            ]);
        }
        return $pagination;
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

// Chạy khi gọi trực tiếp: /app/controller/devices.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_admin(); // chỉ admin; chưa đăng nhập → 401, đang là user → 403

    $method = require_method(['GET', 'POST', 'DELETE']);
    $id = isset($_GET['id']) && $_GET['id'] !== '' ? positive_integer($_GET['id'], 'id') : null;

    if ($method === 'DELETE' && $id === null) {
        throw new ApiException(422, 'Thiếu ID thiết bị.', ['id' => 'Vui lòng cung cấp ID.']);
    }

    $controller = new DeviceController(new DeviceModel(db()));
    switch ($method) {
        case 'GET':
            if (isset($_GET['types']) && (string) $_GET['types'] === '1') {
                $controller->types();
            } elseif ($id === null) {
                $controller->index($_GET);
            } else {
                $controller->show($id);
            }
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
