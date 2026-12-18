<?php
declare(strict_types=1);

// No13 — [User] Đăng ký tài khoản + email kích hoạt.
//
//   POST /app/controller/register.php?mode=validate   (FormData) bước NHẬP → XÁC NHẬN: chỉ kiểm tra
//   POST /app/controller/register.php                 (FormData) bước XÁC NHẬN → HOÀN TẤT: kiểm tra lại, lưu, gửi email
//
// Trường gửi lên: email, password, password_confirm, name, introduction, avatar (tệp, không bắt buộc).

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/register.php';

class RegisterController
{
    private RegisterModel $model;

    public function __construct(RegisterModel $model)
    {
        $this->model = $model;
    }

    public function store(array $input, array $files): void
    {
        $avatarFile = is_array($files['avatar'] ?? null) ? $files['avatar'] : ['error' => UPLOAD_ERR_NO_FILE];
        $values = $this->validate($input, $avatarFile);

        if ($this->is_validate_mode()) {
            // Không trả mật khẩu về giao diện.
            json_response(true, 'Dữ liệu hợp lệ.', [
                'email' => $values['email'],
                'name' => $values['name'],
                'introduction' => $values['introduction'],
            ]);
        }

        $avatar = save_image_upload($avatarFile, 'avatar', 'avatar', 'Avatar', false) ?? '';
        $token = bin2hex(random_bytes(32));
        try {
            $created = $this->model->create([
                'email' => $values['email'],
                'password' => password_hash($values['password'], PASSWORD_DEFAULT),
                'name' => $values['name'],
                'avatar' => $avatar,
                'introduction' => $values['introduction'] === '' ? null : $values['introduction'],
                'activation_token' => $token,
            ]);
        } catch (PDOException $exception) {
            delete_uploaded_image('avatar', $avatar);
            // Hai người cùng đăng ký một email cùng lúc: khóa UNIQUE của DB chặn người đến sau.
            if ($exception->getCode() === '23000') {
                throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', ['email' => 'Email đã được đăng ký.']);
            }
            throw $exception;
        }
        // Đã xóa tài khoản cũ chưa kích hoạt quá 1 ngày cùng email: xóa luôn avatar cũ.
        delete_uploaded_image('avatar', $created['old_avatar']);

        if (!send_mail($values['email'], '[Quản lý mượn trả thiết bị] Kích hoạt tài khoản', $this->activation_mail($values['name'], $token))) {
            // Gửi thất bại: xóa bản ghi vừa INSERT để user đăng ký lại được.
            $this->model->delete($created['id']);
            delete_uploaded_image('avatar', $avatar);
            error_log('register: không gửi được email kích hoạt, đã xóa user id ' . $created['id']);
            throw new ApiException(500, 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
        }

        json_response(true, 'Đăng ký thành công.', ['email' => $values['email']], 201);
    }

    /**
     * Kiểm tra dữ liệu phía server theo đặc tả No13 (thông báo giữ nguyên câu chữ của đề).
     */
    private function validate(array $input, array $avatarFile): array
    {
        $text = fn (string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $errors = [];

        $email = $text('email');
        if ($email === '') {
            $errors['email'] = 'Hãy nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 100) {
            $errors['email'] = 'Không nhập quá 100 ký tự.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng.';
        } elseif ($this->model->emailTaken($email)) {
            $errors['email'] = 'Email đã được đăng ký.';
        }

        // Mật khẩu không trim: khoảng trắng cũng là một phần của mật khẩu.
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $length = mb_strlen($password, 'UTF-8');
        if ($password === '') {
            $errors['password'] = 'Hãy nhập mật khẩu.';
        } elseif ($length < 8 || $length > 32) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        }

        $confirm = is_string($input['password_confirm'] ?? null) ? $input['password_confirm'] : '';
        if ($confirm === '') {
            $errors['password_confirm'] = 'Hãy nhập lại mật khẩu.';
        } elseif ($confirm !== $password) {
            $errors['password_confirm'] = 'Mật khẩu nhập lại không khớp.';
        }

        $name = $text('name');
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên hiển thị.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        }

        try {
            image_upload_extension($avatarFile, 'avatar', 'Avatar', false);
        } catch (ApiException $exception) {
            $errors += $exception->errors;
        }

        $introduction = $text('introduction');
        if (mb_strlen($introduction, 'UTF-8') > 1000) {
            $errors['introduction'] = 'Không nhập quá 1000 ký tự.';
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu chưa hợp lệ.', $errors);
        }
        return compact('email', 'password', 'name', 'introduction');
    }

    private function activation_mail(string $name, string $token): string
    {
        $link = frontend_url('/activate?token=' . $token);
        return "Xin chào {$name},\n"
            . "Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt "
            . "(hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):\n"
            . "{$link}\n"
            . "Nếu bạn không đăng ký, hãy bỏ qua email này.";
    }

    private function is_validate_mode(): bool
    {
        $mode = $_GET['mode'] ?? '';
        if ($mode !== '' && $mode !== 'validate') {
            throw new ApiException(422, 'Chế độ gửi dữ liệu không hợp lệ.', ['mode' => 'Chỉ hỗ trợ mode=validate.']);
        }
        return $mode === 'validate';
    }
}

// Chạy khi gọi trực tiếp: /app/controller/register.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    $controller = new RegisterController(new RegisterModel(db()));
    $controller->store($_POST, $_FILES);
}
