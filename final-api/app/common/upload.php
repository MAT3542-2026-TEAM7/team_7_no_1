<?php
declare(strict_types=1);

// Tệp dùng chung cho avatar (user, phòng học), ảnh thiết bị và ảnh mượn / trả.
// Chỉ trả về TÊN TỆP; DB không lưu đường dẫn. Tệp nằm trong final-api/web/<thư mục>.

const UPLOAD_MAX_IMAGE_BYTES = 2097152; // 2 MB
const UPLOAD_ALLOWED_IMAGES = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
];

/**
 * Kiểm tra một tệp ảnh tải lên mà không di chuyển tệp.
 * Trả về phần mở rộng (đã viết thường) hoặc null khi không bắt buộc và không có tệp.
 * Ném ApiException 422 với lỗi gắn vào đúng trường để controller hiển thị.
 */
function image_upload_extension(array $file, string $field, string $label, bool $required = true): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
                $field => 'Hãy chọn ' . mb_strtolower($label, 'UTF-8') . '.',
            ]);
        }
        return null;
    }

    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
            $field => $label . ' không vượt quá 2MB.',
        ]);
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
            $field => 'Tải ' . mb_strtolower($label, 'UTF-8') . ' lên thất bại, vui lòng thử lại.',
        ]);
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_IMAGE_BYTES) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [
            $field => $label . ' không vượt quá 2MB.',
        ]);
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $invalidMessage = $label . ' phải là ảnh jpg, jpeg, png hoặc gif.';
    if (!isset(UPLOAD_ALLOWED_IMAGES[$extension])) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [$field => $invalidMessage]);
    }

    // Kiểm tra MIME thật, không tin đuôi tệp do trình duyệt gửi lên.
    $temporaryName = (string) ($file['tmp_name'] ?? '');
    $mime = is_file($temporaryName) ? (new finfo(FILEINFO_MIME_TYPE))->file($temporaryName) : false;
    if (!is_string($mime) || UPLOAD_ALLOWED_IMAGES[$extension] !== $mime) {
        throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', [$field => $invalidMessage]);
    }

    return $extension;
}

/**
 * Kiểm tra rồi lưu ảnh vào final-api/web/<thư mục> với tên mới bằng uniqid().
 * Trả về tên tệp mới, hoặc null khi ảnh không bắt buộc và người dùng không chọn.
 */
function save_image_upload(
    array $file,
    string $folder,
    string $field,
    string $label,
    bool $required = true
): ?string {
    $folder = trim($folder, '/');
    if (!in_array($folder, ['avatar', 'device', 'borrow'], true)) {
        throw new InvalidArgumentException('Thư mục upload không hợp lệ: ' . $folder);
    }

    $extension = image_upload_extension($file, $field, $label, $required);
    if ($extension === null) {
        return null;
    }

    $targetDirectory = dirname(__DIR__, 2) . '/web/' . $folder;
    if (!is_dir($targetDirectory)
        && !mkdir($targetDirectory, 0775, true)
        && !is_dir($targetDirectory)
    ) {
        error_log('Không tạo được thư mục upload: ' . $targetDirectory);
        throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
    }

    $fileName = str_replace('.', '', uniqid('', true)) . '.' . $extension;
    $targetPath = $targetDirectory . '/' . $fileName;
    if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $targetPath)) {
        error_log('Không di chuyển được tệp upload: ' . $targetPath);
        throw new ApiException(500, 'Không lưu được tệp, vui lòng thử lại.');
    }

    return $fileName;
}

/**
 * Xóa một ảnh đã lưu (dùng khi cập nhật ảnh mới hoặc ghi DB thất bại).
 * Chỉ nhận tên tệp, không nhận đường dẫn, để tránh xóa ngoài thư mục cho phép.
 */
function delete_uploaded_image(string $folder, ?string $fileName): void
{
    $folder = trim($folder, '/');
    if (!in_array($folder, ['avatar', 'device', 'borrow'], true) || $fileName === null || $fileName === '') {
        return;
    }
    if (basename($fileName) !== $fileName) {
        return;
    }
    // Ảnh mẫu trong seed được nhiều bản ghi dùng chung, không xóa theo một bản ghi.
    if (str_starts_with($fileName, 'sample_')) {
        return;
    }

    $path = dirname(__DIR__, 2) . '/web/' . $folder . '/' . $fileName;
    if (is_file($path)) {
        unlink($path);
    }
}
