<?php
declare(strict_types=1);

class ActivateModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Kích hoạt user có token này nếu còn hạn: status = 1, xóa token (dùng 1 lần), token_expired = NULL.
     * Trả về true khi có đúng 1 dòng được cập nhật.
     */
    public function activate(string $token): bool
    {
        $statement = $this->db->prepare(
            "UPDATE users SET status = 1, activation_token = '', token_expired = NULL
             WHERE activation_token = :token AND status = 0 AND token_expired >= NOW()"
        );
        $statement->execute(['token' => $token]);
        return $statement->rowCount() === 1;
    }

    /**
     * Có user chưa kích hoạt với token này nhưng đã quá hạn.
     */
    public function isExpired(string $token): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE activation_token = :token AND status = 0 AND token_expired < NOW()'
        );
        $statement->execute(['token' => $token]);
        return $statement->fetchColumn() !== false;
    }
}
