<?php
declare(strict_types=1);

// Model No17–No18: chỉ truy vấn DB, không đọc $_GET/$_POST và không xuất JSON.
class BorrowModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Thiết bị kèm loại, số giờ mượn tối đa và các ảnh (sort_order tăng dần). */
    public function findDevice(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT d.id, d.code, d.name, d.available_flag, dt.name AS device_type_name, dt.max_hours'
            . ' FROM devices d JOIN device_types dt ON dt.id = d.device_type_id WHERE d.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['available_flag'] = (int) $row['available_flag'];
        $row['max_hours'] = (int) $row['max_hours'];
        $row['images'] = $this->deviceImages($row['id']);
        return $row;
    }

    public function classrooms(): array
    {
        $rows = $this->db->query('SELECT id, name, building FROM classrooms ORDER BY building, name, id')->fetchAll();
        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            return $row;
        }, $rows);
    }

    public function classroomExists(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM classrooms WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    /** Dùng trong transaction: SELECT ... FOR UPDATE khóa dòng thiết bị đến khi commit / rollBack. */
    public function lockDevice(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, available_flag FROM devices WHERE id = :id FOR UPDATE');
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
        $statement = $this->db->prepare(
            'INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note)'
            . ' VALUES (:device_id, :user_id, :classroom_id, :start, :end, :note)'
        );
        $statement->execute([
            'device_id' => $deviceId,
            'user_id' => $userId,
            'classroom_id' => $data['classroom_id'],
            'start' => $data['start'],
            'end' => $data['end'],
            'note' => $data['note'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** type 1 = ảnh lúc mượn, 2 = ảnh lúc trả. BB chỉ có 1 ảnh nên sort_order = 1. */
    public function addImage(int $transactionId, int $type, string $fileName): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO transaction_images (transaction_id, type, file_name, sort_order) VALUES (:id, :type, :file_name, 1)'
        );
        $statement->execute(['id' => $transactionId, 'type' => $type, 'file_name' => $fileName]);
    }

    /** Lượt mượn đang mở của user cho thiết bị, kèm thông tin hiển thị ở màn TRẢ. */
    public function myOpenBorrow(int $deviceId, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT t.id, t.start_transaction_plan, t.end_transaction_plan, t.borrow_note,'
            . ' d.id AS device_id, d.code, d.name, u.name AS borrower_name, c.name AS classroom_name'
            . ' FROM transactions t'
            . ' JOIN devices d ON d.id = t.device_id'
            . ' JOIN users u ON u.id = t.user_id'
            . ' JOIN classrooms c ON c.id = t.classroom_id'
            . ' WHERE t.device_id = :device_id AND t.user_id = :user_id AND t.returned_date IS NULL'
        );
        $statement->execute(['device_id' => $deviceId, 'user_id' => $userId]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['device_id'] = (int) $row['device_id'];
        $row['device_images'] = $this->deviceImages($row['device_id']);

        $images = $this->db->prepare(
            'SELECT file_name FROM transaction_images WHERE transaction_id = :id AND type = 1 ORDER BY sort_order, id'
        );
        $images->execute(['id' => $row['id']]);
        $row['borrow_images'] = $images->fetchAll(PDO::FETCH_COLUMN);
        return $row;
    }

    /** Lượt mượn gần nhất của user cho thiết bị, kể cả lượt đã trả. */
    public function myLatestBorrow(int $deviceId, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id FROM transactions WHERE device_id = :device_id AND user_id = :user_id ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['device_id' => $deviceId, 'user_id' => $userId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** Chỉ cập nhật được lượt của chính user và chưa trả; trả về false nếu không có dòng nào được cập nhật. */
    public function returnBorrow(int $transactionId, int $userId, ?string $note): bool
    {
        $statement = $this->db->prepare(
            'UPDATE transactions SET returned_date = NOW(), return_note = :note'
            . ' WHERE id = :id AND user_id = :user_id AND returned_date IS NULL'
        );
        $statement->execute(['id' => $transactionId, 'user_id' => $userId, 'note' => $note]);
        return $statement->rowCount() === 1;
    }

    private function deviceImages(int $deviceId): array
    {
        $statement = $this->db->prepare('SELECT file_name FROM device_images WHERE device_id = :id ORDER BY sort_order, id');
        $statement->execute(['id' => $deviceId]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
}
