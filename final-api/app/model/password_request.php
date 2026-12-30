<?php
declare(strict_types=1);

class PasswordRequestModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Bật cờ yêu cầu cấp lại mật khẩu cho user đang hoạt động.
     * Đã có yêu cầu trước đó thì chỉ cập nhật thời điểm: vẫn chỉ là 1 yêu cầu.
     * Không có user / chưa kích hoạt / bị khóa: câu UPDATE không khớp dòng nào.
     */
    public function markResetRequested(string $email): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET reset_requested = 1, reset_requested_at = NOW()
             WHERE email = :email AND status = :status'
        );
        $statement->execute(['email' => $email, 'status' => USER_STATUS_ACTIVE]);
    }
}
