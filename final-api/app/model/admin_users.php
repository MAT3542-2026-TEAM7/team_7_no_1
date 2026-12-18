<?php
declare(strict_types=1);

class AdminUsersModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm user: trạng thái (=), từ khóa (LIKE email hoặc tên), chỉ user đang yêu cầu reset.
     * Sắp xếp theo ngày đăng ký giảm dần, có phân trang.
     */
    public function search(array $filters, array $pagination): array
    {
        $conditions = [];
        $params = [];

        if ($filters['status'] !== null) {
            $conditions[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        if ($filters['keyword'] !== '') {
            // Escape ký tự đại diện để % và _ do người dùng nhập được hiểu là ký tự thường.
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['keyword']) . '%';
            $conditions[] = "(email LIKE :keyword_email ESCAPE '!' OR name LIKE :keyword_name ESCAPE '!')";
            $params['keyword_email'] = $pattern;
            $params['keyword_name'] = $pattern;
        }
        if ($filters['reset']) {
            $conditions[] = 'reset_requested = 1';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM users' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT id, email, name, avatar, status, reset_requested, created FROM users'
            . $where . ' ORDER BY created DESC, id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, email, name, avatar, status, reset_requested FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Đổi trạng thái khi status hiện tại đúng là $from. Trả về false nếu đã có người xử lý trước.
     */
    public function changeStatus(int $id, int $from, int $to): bool
    {
        $statement = $this->db->prepare('UPDATE users SET status = :to WHERE id = :id AND status = :from');
        $statement->execute(['id' => $id, 'from' => $from, 'to' => $to]);
        return $statement->rowCount() === 1;
    }

    public function hasOpenTransaction(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM transactions WHERE user_id = :id AND returned_date IS NULL LIMIT 1');
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function hasTransactions(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM transactions WHERE user_id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * Đặt mật khẩu mới và tắt cờ yêu cầu. Chỉ khớp khi cờ còn bật:
     * không cập nhật được dòng nào nghĩa là đã có admin khác xử lý.
     */
    public function resetPassword(int $id, string $passwordHash): bool
    {
        $statement = $this->db->prepare(
            'UPDATE users SET password = :password, reset_requested = 0 WHERE id = :id AND reset_requested = 1'
        );
        $statement->execute(['id' => $id, 'password' => $passwordHash]);
        return $statement->rowCount() === 1;
    }

    public function beginTransaction(): void
    {
        $this->db->beginTransaction();
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function rollBack(): void
    {
        $this->db->rollBack();
    }
}
