<?php
declare(strict_types=1);

// Model chỉ truy vấn DB; không đọc $_GET/$_POST và không xuất JSON.
class ClassroomModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm kiếm phòng học: tòa nhà so sánh chính xác, từ khóa LIKE trên name/description.
     * Kết quả sắp xếp id DESC và có phân trang.
     */
    public function search(?string $building, string $keyword, array $pagination): array
    {
        $conditions = [];
        $params = [];

        if ($building !== null && $building !== '') {
            $conditions[] = 'building = :building';
            $params['building'] = $building;
        }

        if ($keyword !== '') {
            // Escape ký tự đại diện để % và _ do người dùng nhập được hiểu là ký tự thường.
            // MySQL không cho dùng lại cùng một named placeholder trong câu lệnh native,
            // nên tách thành hai tham số cho name và description.
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(name LIKE :keyword_name ESCAPE '!' OR description LIKE :keyword_description ESCAPE '!')";
            $params['keyword_name'] = $pattern;
            $params['keyword_description'] = $pattern;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM classrooms' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT id, name, avatar, description, building, created, updated FROM classrooms'
            . $where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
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

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, avatar, description, building, created, updated FROM classrooms WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    /** Danh sách gọn cho ô chọn phòng học ở màn mượn / trả. */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, name, building FROM classrooms ORDER BY building ASC, name ASC'
        );
        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            return $row;
        }, $statement->fetchAll());
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM classrooms WHERE name = :name';
        $params = ['name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    public function hasTransactions(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM transactions WHERE classroom_id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO classrooms (name, avatar, description, building) '
            . 'VALUES (:name, :avatar, :description, :building)'
        );
        $statement->execute([
            'name' => $data['name'],
            'avatar' => $data['avatar'],
            'description' => $data['description'],
            'building' => $data['building'],
        ]);
        return $this->find((int) $this->db->lastInsertId());
    }

    public function update(int $id, array $data): ?array
    {
        $statement = $this->db->prepare(
            'UPDATE classrooms SET name = :name, avatar = :avatar, description = :description, '
            . 'building = :building, updated = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute([
            'name' => $data['name'],
            'avatar' => $data['avatar'],
            'description' => $data['description'],
            'building' => $data['building'],
            'id' => $id,
        ]);
        // Không suy ra 404 từ rowCount(): lưu lại giá trị không đổi có thể trả về 0.
        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM classrooms WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        return $row;
    }
}
