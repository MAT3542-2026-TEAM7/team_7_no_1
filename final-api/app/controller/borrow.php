<?php
declare(strict_types=1);

// No17–No18 — [User] Thiết bị > mượn / trả.
//
//   GET  /app/controller/borrow.php?id=5&action=borrow  → dữ liệu màn MƯỢN (thiết bị, ảnh, người mượn, phòng học)
//   POST /app/controller/borrow.php?id=5&action=borrow  → mượn (FormData: classroom_id, start_transaction_plan,
//                                                          end_transaction_plan, borrow_note, image)
//   GET  /app/controller/borrow.php?id=5&action=return  → dữ liệu màn TRẢ (lượt mượn đang mở của tôi)
//   POST /app/controller/borrow.php?id=5&action=return  → trả (FormData: return_note, image)
//
// id là devices.id. Chỉ user (chưa đăng nhập → 401, admin → 403).
// Người mượn luôn lấy từ session, không nhận user_id từ request.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/borrow.php';

class BorrowController
{
    private const NO_DEVICE = 'Không xác định được thiết bị được chọn.';
    private const NOT_AVAILABLE = 'Thiết bị không còn khả dụng hoặc đã có người mượn.';
    private const NO_BORROW = 'Không tìm thấy lượt mượn của bạn cho thiết bị này.';
    private const ALREADY_RETURNED = 'Lượt mượn không tồn tại hoặc đã được trả.';
    private const IMAGE_REQUIRED = 'Hãy chụp / chọn ít nhất 1 ảnh thiết bị.';
    private const IMAGE_INVALID = 'Ảnh phải là jpg, jpeg, png và không quá 5MB.';
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;

    public function __construct(private BorrowModel $model, private PDO $db)
    {
    }

    public function borrowInfo(int $deviceId, array $user): void
    {
        $device = $this->availableDevice($deviceId);
        json_response(true, 'Thông tin mượn thiết bị.', [
            'device' => $device,
            'borrower_name' => $user['name'],
            'classrooms' => $this->model->classrooms(),
        ]);
    }

    public function borrow(int $deviceId, int $userId, array $input, array $files): void
    {
        $device = $this->availableDevice($deviceId);
        $data = $this->validateBorrow($input, $files, $device);

        $fileName = null;
        $this->db->beginTransaction();
        try {
            // Khóa dòng thiết bị: hai người bấm Mượn cùng lúc thì người sau phải chờ, rồi thấy lượt mượn của người trước.
            $locked = $this->model->lockDevice($deviceId);
            if ($locked === null || (int) $locked['available_flag'] !== 1 || $this->model->hasOpenBorrow($deviceId)) {
                throw new ApiException(409, self::NOT_AVAILABLE);
            }
            $transactionId = $this->model->createBorrow($deviceId, $userId, $data);
            $fileName = $this->saveImage($files['image']);
            $this->model->addImage($transactionId, 1, $fileName);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            delete_uploaded_image('borrow', $fileName);
            throw $exception;
        }
        json_response(true, 'Mượn thiết bị thành công.', ['transaction_id' => $transactionId], 201);
    }

    public function returnInfo(int $deviceId, int $userId): void
    {
        $borrow = $this->model->myOpenBorrow($deviceId, $userId);
        if ($borrow === null) {
            throw new ApiException(404, self::NO_BORROW);
        }
        json_response(true, 'Thông tin trả thiết bị.', $borrow);
    }

    public function returnDevice(int $deviceId, int $userId, array $input, array $files): void
    {
        $errors = [];
        $note = is_string($input['return_note'] ?? null) ? trim($input['return_note']) : '';
        if (mb_strlen($note, 'UTF-8') > 1000) {
            $errors['return_note'] = 'Không nhập quá 1000 ký tự.';
        }
        $imageError = $this->imageError($files);
        if ($imageError !== null) {
            $errors['image'] = $imageError;
        }
        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        }

        // Lấy lượt mượn gần nhất của mình (kể cả đã trả) để lần trả thứ hai nhận đúng câu báo của đề ở bước UPDATE.
        $borrow = $this->model->myLatestBorrow($deviceId, $userId);
        if ($borrow === null) {
            throw new ApiException(404, self::NO_BORROW);
        }

        $fileName = null;
        $this->db->beginTransaction();
        try {
            if (!$this->model->returnBorrow((int) $borrow['id'], $userId, $note === '' ? null : $note)) {
                throw new ApiException(409, self::ALREADY_RETURNED);
            }
            $fileName = $this->saveImage($files['image']);
            $this->model->addImage((int) $borrow['id'], 2, $fileName);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            delete_uploaded_image('borrow', $fileName);
            throw $exception;
        }
        json_response(true, 'Trả thiết bị thành công.');
    }

    /** Thiết bị phải tồn tại và khả dụng; user không được thao tác với thiết bị đang hỏng. */
    private function availableDevice(int $deviceId): array
    {
        $device = $this->model->findDevice($deviceId);
        if ($device === null || $device['available_flag'] !== 1) {
            throw new ApiException(404, self::NO_DEVICE);
        }
        unset($device['available_flag']);
        return $device;
    }

    private function validateBorrow(array $input, array $files, array $device): array
    {
        $errors = [];

        $classroom = filter_var($input['classroom_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($classroom === false || !$this->model->classroomExists($classroom)) {
            $errors['classroom_id'] = 'Hãy chọn phòng học.';
        }

        $start = $this->dateValue($input['start_transaction_plan'] ?? null);
        if ($start === null) {
            $errors['start_transaction_plan'] = 'Hãy nhập thời gian bắt đầu.';
        }

        $end = $this->dateValue($input['end_transaction_plan'] ?? null);
        if ($end === null) {
            $errors['end_transaction_plan'] = 'Hãy nhập thời gian kết thúc.';
        } elseif ($start !== null) {
            $seconds = $end->getTimestamp() - $start->getTimestamp();
            if ($seconds <= 0) {
                $errors['end_transaction_plan'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
            } elseif ($seconds > $device['max_hours'] * 3600) {
                $errors['end_transaction_plan'] = $device['device_type_name'] . ' chỉ được mượn tối đa ' . $device['max_hours'] . ' giờ.';
            }
        }

        $note = is_string($input['borrow_note'] ?? null) ? trim($input['borrow_note']) : '';
        if (mb_strlen($note, 'UTF-8') > 1000) {
            $errors['borrow_note'] = 'Không nhập quá 1000 ký tự.';
        }

        $imageError = $this->imageError($files);
        if ($imageError !== null) {
            $errors['image'] = $imageError;
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        }
        return [
            'classroom_id' => (int) $classroom,
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
            'note' => $note === '' ? null : $note,
        ];
    }

    /** Ô datetime-local gửi dạng 2026-12-31T08:00 (có thể kèm giây). */
    private function dateValue(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return $date;
            }
        }
        return null;
    }

    /**
     * Ảnh chụp thiết bị (BB: 1 ảnh): bắt buộc, jpg / jpeg / png, tối đa 5MB.
     * Kiểm tra cả đuôi tệp và MIME thật bằng finfo. Trả về câu lỗi, hoặc null nếu hợp lệ.
     */
    private function imageError(array $files): ?string
    {
        $file = is_array($files['image'] ?? null) ? $files['image'] : ['error' => UPLOAD_ERR_NO_FILE];
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return self::IMAGE_REQUIRED;
        }
        // Tệp vượt upload_max_filesize của php.ini cũng rơi vào đây (UPLOAD_ERR_INI_SIZE).
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return self::IMAGE_INVALID;
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $size = (int) ($file['size'] ?? 0);
        if (
            !in_array($extension, ['jpg', 'jpeg', 'png'], true)
            || !in_array($mime, ['image/jpeg', 'image/png'], true)
            || $size <= 0
            || $size > self::MAX_IMAGE_SIZE
        ) {
            return self::IMAGE_INVALID;
        }
        return null;
    }

    /** Lưu ảnh vào web/borrow với tên mới (uniqid), trả về tên tệp để ghi transaction_images. */
    private function saveImage(array $file): string
    {
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $dir = dirname(__DIR__, 2) . '/web/borrow';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
        }
        $name = str_replace('.', '', uniqid('', true)) . '.' . $extension;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
        }
        return $name;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $user = require_user();
    $method = require_method(['GET', 'POST']);
    if (!isset($_GET['id']) || $_GET['id'] === '') {
        throw new ApiException(422, 'Vui lòng cung cấp ID thiết bị.', ['id' => 'Vui lòng cung cấp ID thiết bị.']);
    }
    $id = positive_integer($_GET['id'], 'id');
    $action = $_GET['action'] ?? '';
    $userId = (int) $user['id'];
    $controller = new BorrowController(new BorrowModel(db()), db());

    if ($action === 'borrow') {
        $method === 'GET' ? $controller->borrowInfo($id, $user) : $controller->borrow($id, $userId, $_POST, $_FILES);
    } elseif ($action === 'return') {
        $method === 'GET' ? $controller->returnInfo($id, $userId) : $controller->returnDevice($id, $userId, $_POST, $_FILES);
    } else {
        throw new ApiException(400, 'Thao tác không hợp lệ.');
    }
}
