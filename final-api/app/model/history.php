<?php
declare(strict_types=1);

// Model lịch sử mượn: chỉ truy vấn DB, không đọc $_GET và không xuất JSON.
class HistoryModel
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm kiếm lượt mượn: thiết bị LIKE code/name, người mượn LIKE name/email.
     * Sắp xếp id DESC và phân trang; ảnh lấy ảnh đầu tiên (sort_order nhỏ nhất) theo từng loại.
     */
    public function search(string $deviceKeyword, string $borrowerKeyword, array $pagination): array
    {
        [$from, $where, $params] = $this->queryParts($deviceKeyword, $borrowerKeyword);

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT t.id, d.code AS device_code, d.name AS device_name, '
            . '(SELECT ti.file_name FROM transaction_images ti WHERE ti.transaction_id = t.id '
            . ' AND ti.type = 1 ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS borrow_image, '
            . '(SELECT ti.file_name FROM transaction_images ti WHERE ti.transaction_id = t.id '
            . ' AND ti.type = 2 ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS return_image, '
            . 'u.name AS borrower_name, u.email AS borrower_email, c.name AS classroom_name, '
            . 't.start_transaction_plan, t.end_transaction_plan, t.returned_date'
            . $from . $where . ' ORDER BY t.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'normalize'], $statement->fetchAll()),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    /**
     * Dựng FROM / WHERE / tham số dùng chung cho danh sách (history.php) và Export CSV.
     *
     * @return array{0: string, 1: string, 2: array<string, string>}
     */
    protected function queryParts(string $deviceKeyword, string $borrowerKeyword): array
    {
        $conditions = [];
        $params = [];

        if ($deviceKeyword !== '') {
            $pattern = '%' . $this->escapeLike($deviceKeyword) . '%';
            $conditions[] = "(d.code LIKE :device_code ESCAPE '!' OR d.name LIKE :device_name ESCAPE '!')";
            $params['device_code'] = $pattern;
            $params['device_name'] = $pattern;
        }

        if ($borrowerKeyword !== '') {
            $pattern = '%' . $this->escapeLike($borrowerKeyword) . '%';
            $conditions[] = "(u.name LIKE :borrower_name ESCAPE '!' OR u.email LIKE :borrower_email ESCAPE '!')";
            $params['borrower_name'] = $pattern;
            $params['borrower_email'] = $pattern;
        }

        $from = ' FROM transactions t '
            . 'JOIN devices d ON d.id = t.device_id '
            . 'JOIN users u ON u.id = t.user_id '
            . 'JOIN classrooms c ON c.id = t.classroom_id';
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        return [$from, $where, $params];
    }

    private function escapeLike(string $keyword): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        foreach (['borrow_image', 'return_image', 'returned_date'] as $field) {
            if ($row[$field] === null || $row[$field] === '') {
                $row[$field] = null;
            }
        }
        return $row;
    }
}
