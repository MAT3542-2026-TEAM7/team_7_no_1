<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user_devices.php';

class UserDevicesController
{
    public function __construct(private UserDevicesModel $model, private PDO $db) {}

    public function index(array $query, int $userId): void
    {
        $pagination = pagination_params(['page' => $query['page'] ?? 1, 'per_page' => $query['per_page'] ?? 10]);
        if (!in_array($pagination['per_page'], [10, 20], true)) throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', ['per_page' => 'Chỉ được chọn 10 hoặc 20 dòng mỗi trang.']);
        $statuses = array_filter(explode(',', (string) ($query['status'] ?? '')));
        if (array_diff($statuses, ['available', 'borrowed', 'mine'])) throw new ApiException(422, 'Bộ lọc chưa hợp lệ.', ['status' => 'Tình trạng không hợp lệ.']);
        json_response(true, 'Danh sách thiết bị.', $this->model->search($userId, search_keyword($query), $statuses, ($query['my_borrowing'] ?? '') === '1', $pagination));
    }

    public function borrowInfo(int $id): void
    {
        $device = $this->model->findDevice($id);
        if ($device === null || (int) $device['available_flag'] !== 1) throw new ApiException(404, 'Không tìm thấy thiết bị khả dụng.');
        unset($device['available_flag']);
        json_response(true, 'Thông tin mượn thiết bị.', ['device' => $device, 'classrooms' => $this->model->classrooms()]);
    }

    public function borrow(int $id, int $userId, array $input, array $files): void
    {
        $data = $this->validateBorrow($input, $files);
        if (!$this->model->classroomExists($data['classroom_id'])) throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['classroom_id' => 'Phòng học không tồn tại.']);
        $fileName = null;
        $this->db->beginTransaction();
        try {
            $device = $this->model->lockDevice($id);
            if ($device === null || (int) $device['available_flag'] !== 1 || $this->model->hasOpenBorrow($id)) {
                throw new ApiException(422, 'Thiết bị không còn khả dụng hoặc đã có người mượn.');
            }
            if ((strtotime($data['end']) - strtotime($data['start'])) > ((int) $device['max_hours'] * 3600)) {
                throw new ApiException(422, $device['device_type_name'] . ' chỉ được mượn tối đa ' . $device['max_hours'] . ' giờ.');
            }
            $transactionId = $this->model->createBorrow($id, $userId, $data);
            $fileName = $this->saveBorrowImage($files);
            $this->model->addImage($transactionId, 1, $fileName);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            delete_uploaded_image('borrow', $fileName);
            throw $exception;
        }
        json_response(true, 'Mượn thiết bị thành công.', ['transaction_id' => $transactionId], 201);
    }

    public function returnInfo(int $id, int $userId): void
    {
        $borrow = $this->model->myOpenBorrow($id, $userId);
        if ($borrow === null) throw new ApiException(404, 'Không tìm thấy lượt mượn của bạn cho thiết bị này.');
        json_response(true, 'Thông tin trả thiết bị.', $borrow);
    }

    public function returnDevice(int $id, int $userId, array $input, array $files): void
    {
        $note = is_string($input['return_note'] ?? null) ? trim($input['return_note']) : '';
        if (mb_strlen($note, 'UTF-8') > 1000) throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['return_note' => 'Ghi chú không quá 1000 ký tự.']);
        $this->validateBorrowImage($files);
        // Lấy cả lượt đã trả gần nhất để UPDATE bên dưới trả đúng lỗi khi gọi trả lần hai.
        $borrow = $this->model->myLatestBorrow($id, $userId);
        if ($borrow === null) throw new ApiException(404, 'Không tìm thấy lượt mượn của bạn cho thiết bị này.');
        $fileName = null;
        $this->db->beginTransaction();
        try {
            if (!$this->model->returnBorrow((int) $borrow['id'], $userId, $note === '' ? null : $note)) {
                throw new ApiException(422, 'Lượt mượn không tồn tại hoặc đã được trả.');
            }
            $fileName = $this->saveBorrowImage($files);
            $this->model->addImage((int) $borrow['id'], 2, $fileName);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            delete_uploaded_image('borrow', $fileName);
            throw $exception;
        }
        json_response(true, 'Trả thiết bị thành công.');
    }

    private function validateBorrow(array $input, array $files): array
    {
        $errors = []; $classroom = filter_var($input['classroom_id'] ?? null, FILTER_VALIDATE_INT); $start = $this->dateValue($input['start_transaction_plan'] ?? null); $end = $this->dateValue($input['end_transaction_plan'] ?? null); $note = is_string($input['borrow_note'] ?? null) ? trim($input['borrow_note']) : '';
        if ($classroom === false || $classroom < 1) $errors['classroom_id'] = 'Hãy chọn phòng học.';
        if ($start === null) $errors['start_transaction_plan'] = 'Hãy nhập thời gian bắt đầu.';
        if ($end === null) $errors['end_transaction_plan'] = 'Hãy nhập thời gian kết thúc.';
        if ($start !== null && $end !== null && strtotime($end) <= strtotime($start)) $errors['end_transaction_plan'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
        if (mb_strlen($note, 'UTF-8') > 1000) $errors['borrow_note'] = 'Ghi chú không quá 1000 ký tự.';
        try { $this->validateBorrowImage($files); } catch (ApiException $e) { $errors += $e->errors; }
        if ($errors !== []) throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        return ['classroom_id' => (int) $classroom, 'start' => $start, 'end' => $end, 'note' => $note === '' ? null : $note];
    }

    private function dateValue(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') return null;
        $date = DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $value);
        return $date !== false && $date->format('Y-m-d\\TH:i') === $value ? $date->format('Y-m-d H:i:s') : null;
    }
    private function validateBorrowImage(array $files): void
    {
        $file = is_array($files['image'] ?? null) ? $files['image'] : ['error' => UPLOAD_ERR_NO_FILE];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['image' => 'Hãy chọn ảnh.']);
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = is_file((string) ($file['tmp_name'] ?? '')) ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : false;
        if ($error !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5242880 || !in_array($extension, ['jpg', 'jpeg', 'png'], true) || !in_array($mime, ['image/jpeg', 'image/png'], true)) throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['image' => 'Ảnh phải là jpg, jpeg hoặc png và không vượt quá 5MB.']);
    }
    private function saveBorrowImage(array $files): string
    {
        $file = $files['image']; $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)); $dir = dirname(__DIR__, 2) . '/web/borrow';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
        $name = str_replace('.', '', uniqid('', true)) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
        return $name;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init(); $user = require_user(); $method = require_method(['GET', 'POST']); $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null; $action = $_GET['action'] ?? ''; $controller = new UserDevicesController(new UserDevicesModel(db()), db());
    if ($method === 'GET' && $id === null && $action === '') $controller->index($_GET, (int) $user['id']);
    elseif ($id === null) throw new ApiException(422, 'Vui lòng cung cấp ID thiết bị.', ['id' => 'Vui lòng cung cấp ID thiết bị.']);
    elseif ($method === 'GET' && $action === 'borrow') $controller->borrowInfo($id);
    elseif ($method === 'GET' && $action === 'return') $controller->returnInfo($id, (int) $user['id']);
    elseif ($method === 'POST' && $action === 'borrow') $controller->borrow($id, (int) $user['id'], $_POST, $_FILES);
    elseif ($method === 'POST' && $action === 'return') $controller->returnDevice($id, (int) $user['id'], $_POST, $_FILES);
    else throw new ApiException(405, 'HTTP method not supported.');
}
