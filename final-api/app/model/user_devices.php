<?php
declare(strict_types=1);

// Model No16: chỉ truy vấn DB, không đọc $_GET và không xuất JSON.
class UserDevicesModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Thiết bị cho user: luôn lọc available_flag = 1 (thiết bị hỏng không hiện).
     * Tình trạng lấy từ lượt mượn đang mở (returned_date IS NULL); sắp xếp id DESC.
     */
    public function search(int $userId, string $keyword, array $statuses, bool $onlyMine, array $pagination): array
    {
        $conditions = ['d.available_flag = 1'];
        $params = [];

        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(d.code LIKE :code ESCAPE '!' OR d.name LIKE :name ESCAPE '!' OR d.description LIKE :description ESCAPE '!')";
            $params += ['code' => $pattern, 'name' => $pattern, 'description' => $pattern];
        }

        // Chọn cả hai hoặc không chọn ô nào thì không lọc theo tình trạng.
        if (count($statuses) === 1) {
            $conditions[] = $statuses[0] === 'available' ? 'open_tx.id IS NULL' : 'open_tx.id IS NOT NULL';
        }

        if ($onlyMine) {
            $conditions[] = 'open_tx.user_id = :mine';
            $params['mine'] = $userId;
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);
        $from = ' FROM devices d'
            . ' JOIN device_types dt ON dt.id = d.device_type_id'
            . ' LEFT JOIN transactions open_tx ON open_tx.device_id = d.id AND open_tx.returned_date IS NULL';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT d.id, d.code, d.name, dt.name AS device_type_name, dt.max_hours,'
            . ' (SELECT di.file_name FROM device_images di WHERE di.device_id = d.id ORDER BY di.sort_order, di.id LIMIT 1) AS image,'
            . ' open_tx.id AS transaction_id, open_tx.user_id AS borrower_id'
            . $from . $where . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map(fn (array $row): array => $this->normalize($row, $userId), $statement->fetchAll()),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    /** status: available (Đang rảnh), mine (Đang mượn (tôi)), borrowed (người khác đang mượn). */
    private function normalize(array $row, int $userId): array
    {
        $row['id'] = (int) $row['id'];
        $row['max_hours'] = (int) $row['max_hours'];
        $row['transaction_id'] = $row['transaction_id'] === null ? null : (int) $row['transaction_id'];
        if ($row['transaction_id'] === null) {
            $row['status'] = 'available';
        } else {
            $row['status'] = (int) $row['borrower_id'] === $userId ? 'mine' : 'borrowed';
        }
        unset($row['borrower_id']);
        return $row;
    }
}
