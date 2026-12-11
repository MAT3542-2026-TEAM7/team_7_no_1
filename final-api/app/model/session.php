<?php
declare(strict_types=1);

// Truy vấn phục vụ đăng nhập. Model chỉ làm việc với DB: không đọc $_POST, không trả JSON.
class SessionModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm user theo email (ô "Người dùng" của user là email).
     */
    public function findUserByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, password, name, avatar, status FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Tìm admin đã kích hoạt theo login_id (ô "Người dùng" của admin là login_id).
     */
    public function findActiveAdmin(string $loginId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, login_id, password FROM admins WHERE login_id = :login_id AND actived_flag = 1'
        );
        $statement->execute(['login_id' => $loginId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Ghi lại lần đăng nhập gần nhất của user.
     */
    public function updateLastLogin(int $userId): void
    {
        $statement = $this->db->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
        $statement->execute(['id' => $userId]);
    }
}
