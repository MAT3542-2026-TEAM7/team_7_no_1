<?php
declare(strict_types=1);

class UserDevicesModel
{
    public function __construct(private PDO $db) {}

    public function search(int $userId, string $keyword, array $statuses, bool $onlyMine, array $pagination): array
    {
        $conditions = ['d.available_flag = 1'];
        $params = [];
        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(d.code LIKE :code ESCAPE '!' OR d.name LIKE :name ESCAPE '!' OR d.description LIKE :description ESCAPE '!')";
            $params += ['code' => $pattern, 'name' => $pattern, 'description' => $pattern];
        }
        if ($onlyMine) {
            $conditions[] = 'open_tx.user_id = :mine';
            $params['mine'] = $userId;
        }
        if ($statuses !== []) {
            $parts = [];
            foreach ($statuses as $index => $status) {
                if ($status === 'available') $parts[] = 'open_tx.id IS NULL';
                if ($status === 'borrowed') $parts[] = 'open_tx.id IS NOT NULL';
                if ($status === 'mine') {
                    $parts[] = 'open_tx.user_id = :status_mine';
                    $params['status_mine'] = $userId;
                }
            }
            if ($parts !== []) $conditions[] = '(' . implode(' OR ', $parts) . ')';
        }
        $where = ' WHERE ' . implode(' AND ', $conditions);
        $from = ' FROM devices d INNER JOIN device_types dt ON dt.id = d.device_type_id '
            . 'LEFT JOIN transactions open_tx ON open_tx.device_id = d.id AND open_tx.returned_date IS NULL';
        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $statement = $this->db->prepare('SELECT d.id, d.code, d.name, d.description, dt.name AS device_type_name, dt.max_hours, '
            . 'open_tx.id AS transaction_id, open_tx.user_id AS borrower_id' . $from . $where . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) $statement->bindValue(':' . $key, $value);
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();
        return ['items' => array_map(fn($row) => $this->normalizeDevice($row, $userId), $statement->fetchAll()), 'pagination' => [
            'page' => $pagination['page'], 'per_page' => $pagination['per_page'], 'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
        ]];
    }

    public function findDevice(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT d.id, d.code, d.name, d.description, d.available_flag, dt.name AS device_type_name, dt.max_hours '
            . 'FROM devices d JOIN device_types dt ON dt.id = d.device_type_id WHERE d.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function classrooms(): array
    {
        return $this->db->query('SELECT id, name, building FROM classrooms ORDER BY building, name, id')->fetchAll();
    }

    public function classroomExists(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM classrooms WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function lockDevice(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT d.id, d.available_flag, dt.name AS device_type_name, dt.max_hours FROM devices d JOIN device_types dt ON dt.id = d.device_type_id WHERE d.id = :id FOR UPDATE');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function hasOpenBorrow(int $deviceId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM transactions WHERE device_id = :id AND returned_date IS NULL LIMIT 1 FOR UPDATE');
        $statement->execute(['id' => $deviceId]);
        return $statement->fetchColumn() !== false;
    }

    public function createBorrow(int $deviceId, int $userId, array $data): int
    {
        $statement = $this->db->prepare('INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note) VALUES (:device_id, :user_id, :classroom_id, :start, :end, :note)');
        $statement->execute(['device_id' => $deviceId, 'user_id' => $userId, 'classroom_id' => $data['classroom_id'], 'start' => $data['start'], 'end' => $data['end'], 'note' => $data['note']]);
        return (int) $this->db->lastInsertId();
    }

    public function addImage(int $transactionId, int $type, string $fileName): void
    {
        $statement = $this->db->prepare('INSERT INTO transaction_images (transaction_id, type, file_name, sort_order) VALUES (:id, :type, :file_name, 1)');
        $statement->execute(['id' => $transactionId, 'type' => $type, 'file_name' => $fileName]);
    }

    public function myOpenBorrow(int $deviceId, int $userId): ?array
    {
        $statement = $this->db->prepare('SELECT t.id, t.classroom_id, t.start_transaction_plan, t.end_transaction_plan, t.borrow_note, d.code, d.name, dt.name AS device_type_name FROM transactions t JOIN devices d ON d.id = t.device_id JOIN device_types dt ON dt.id = d.device_type_id WHERE t.device_id = :device_id AND t.user_id = :user_id AND t.returned_date IS NULL');
        $statement->execute(['device_id' => $deviceId, 'user_id' => $userId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** Finds the latest borrow of this user, including an already returned one for the double-return guard. */
    public function myLatestBorrow(int $deviceId, int $userId): ?array
    {
        $statement = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :device_id AND user_id = :user_id ORDER BY id DESC LIMIT 1');
        $statement->execute(['device_id' => $deviceId, 'user_id' => $userId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function returnBorrow(int $transactionId, int $userId, ?string $note): bool
    {
        $statement = $this->db->prepare('UPDATE transactions SET returned_date = NOW(), return_note = :note WHERE id = :id AND user_id = :user_id AND returned_date IS NULL');
        $statement->execute(['id' => $transactionId, 'user_id' => $userId, 'note' => $note]);
        return $statement->rowCount() === 1;
    }

    private function normalizeDevice(array $row, int $userId): array
    {
        $row['id'] = (int) $row['id']; $row['max_hours'] = (int) $row['max_hours'];
        $row['transaction_id'] = $row['transaction_id'] === null ? null : (int) $row['transaction_id'];
        $row['status'] = $row['transaction_id'] === null ? 'available' : ((int) $row['borrower_id'] === $userId ? 'mine' : 'borrowed');
        unset($row['borrower_id']); return $row;
    }
}
