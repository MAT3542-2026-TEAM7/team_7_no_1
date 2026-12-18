<?php
declare(strict_types=1);

class RegisterModel
{
    // Tài khoản chưa kích hoạt quá 1 ngày coi như đã hết hạn (batch sẽ xóa); cùng email được đăng ký lại.
    private const EXPIRED_INACTIVE = 'status = 0 AND created < NOW() - INTERVAL 1 DAY';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Email đã có người dùng, trừ tài khoản chưa kích hoạt quá 1 ngày (cho đăng ký lại).
     */
    public function emailTaken(string $email): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = :email AND NOT (' . self::EXPIRED_INACTIVE . ')'
        );
        $statement->execute(['email' => $email]);
        return $statement->fetchColumn() !== false;
    }

    /**
     * Thêm user mới (status = 0, token kích hoạt hạn 24 giờ) trong một transaction.
     * Nếu cùng email có tài khoản cũ chưa kích hoạt quá 1 ngày thì xóa tài khoản đó trước.
     * Trả về id mới và tên avatar của tài khoản cũ (để controller xóa tệp).
     */
    public function create(array $values): array
    {
        $this->db->beginTransaction();
        try {
            $old = $this->db->prepare(
                'SELECT id, avatar FROM users WHERE email = :email AND ' . self::EXPIRED_INACTIVE . ' FOR UPDATE'
            );
            $old->execute(['email' => $values['email']]);
            $oldUser = $old->fetch() ?: null;
            if ($oldUser !== null) {
                $delete = $this->db->prepare('DELETE FROM users WHERE id = :id');
                $delete->execute(['id' => $oldUser['id']]);
            }

            $insert = $this->db->prepare(
                'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired)
                 VALUES (:email, :password, :name, :avatar, :introduction, 0, :activation_token, NOW() + INTERVAL 24 HOUR)'
            );
            $insert->execute($values);
            $id = (int) $this->db->lastInsertId();

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return ['id' => $id, 'old_avatar' => $oldUser['avatar'] ?? null];
    }

    /**
     * Xóa user vừa đăng ký (dùng khi gửi email kích hoạt thất bại).
     */
    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id AND status = 0');
        $statement->execute(['id' => $id]);
    }
}
