<?php
declare(strict_types=1);

class DeviceTypesModel
{
    public function __construct(private PDO $db)
    {
    }

    public function search(string $keyword, array $pagination): array
    {
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
        $where = " WHERE dt.code LIKE :keyword_code ESCAPE '!' OR dt.name LIKE :keyword_name ESCAPE '!'";

        $count = $this->db->prepare('SELECT COUNT(*) FROM device_types dt' . $where);
        $count->execute(['keyword_code' => $pattern, 'keyword_name' => $pattern]);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated, '
            . 'COUNT(d.id) AS device_count FROM device_types dt '
            . 'LEFT JOIN devices d ON d.device_type_id = dt.id'
            . $where . ' GROUP BY dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated '
            . 'ORDER BY dt.id DESC LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':keyword_code', $pattern, PDO::PARAM_STR);
        $statement->bindValue(':keyword_name', $pattern, PDO::PARAM_STR);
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

    public function all(): array
    {
        $statement = $this->db->query('SELECT id, code, name, max_hours FROM device_types ORDER BY name, id');
        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['max_hours'] = (int) $row['max_hours'];
            return $row;
        }, $statement->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated, '
            . 'COUNT(d.id) AS device_count FROM device_types dt LEFT JOIN devices d ON d.device_type_id = dt.id '
            . 'WHERE dt.id = :id GROUP BY dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function existsByCodeOrName(string $code, string $name, ?int $exceptId = null): array
    {
        $sql = 'SELECT code, name FROM device_types WHERE (code = :code OR name = :name)';
        $params = ['code' => $code, 'name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO device_types (code, name, max_hours, description) VALUES (:code, :name, :max_hours, :description)'
        );
        $statement->execute($data);
        return $this->find((int) $this->db->lastInsertId());
    }

    public function update(int $id, array $data, bool $updateCode): ?array
    {
        $sql = 'UPDATE device_types SET name = :name, max_hours = :max_hours, description = :description';
        if ($updateCode) {
            $sql .= ', code = :code';
        }
        $sql .= ', updated = CURRENT_TIMESTAMP WHERE id = :id';
        $params = $data + ['id' => $id];
        if (!$updateCode) {
            unset($params['code']);
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM device_types WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function countDevices(int $id): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM devices WHERE device_type_id = :id');
        $statement->execute(['id' => $id]);
        return (int) $statement->fetchColumn();
    }

    private function find(int $id): array
    {
        $statement = $this->db->prepare(
            'SELECT dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated, '
            . 'COUNT(d.id) AS device_count FROM device_types dt LEFT JOIN devices d ON d.device_type_id = dt.id '
            . 'WHERE dt.id = :id GROUP BY dt.id, dt.code, dt.name, dt.max_hours, dt.description, dt.created, dt.updated'
        );
        $statement->execute(['id' => $id]);
        return $this->normalize($statement->fetch());
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['max_hours'] = (int) $row['max_hours'];
        $row['device_count'] = (int) $row['device_count'];
        return $row;
    }
}
