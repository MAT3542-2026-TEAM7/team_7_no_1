<?php
declare(strict_types=1);

// Model thiết bị: chỉ truy vấn DB, không đọc $_GET/$_POST và không xuất JSON.
class DeviceModel
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Danh sách loại thiết bị cho ô chọn ở No8 / No9 / No10, kèm gợi ý mã thiết bị
     * kế tiếp của từng loại (mã loại + số lớn nhất + 1).
     * Tạm đọc bảng device_types trong model của B; khi C thêm GET device_types.php?all=1
     * có thể chuyển sang endpoint đó.
     */
    public function allTypes(): array
    {
        $rows = $this->db->query(
            'SELECT id, code, name, max_hours FROM device_types ORDER BY code ASC'
        )->fetchAll();
        $codes = $this->db->query('SELECT code FROM devices')->fetchAll(PDO::FETCH_COLUMN);

        $types = [];
        foreach ($rows as $row) {
            $types[] = [
                'id' => (int) $row['id'],
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'max_hours' => (int) $row['max_hours'],
                'next_code' => $this->nextCode((string) $row['code'], $codes),
            ];
        }
        return $types;
    }

    /**
     * Tìm kiếm thiết bị: từ khóa LIKE code/name/description, loại so sánh bằng,
     * khả dụng IN (...), tình trạng mượn theo EXISTS / NOT EXISTS.
     * Sắp xếp id DESC và phân trang.
     */
    public function search(
        ?int $typeId,
        string $keyword,
        array $available,
        array $borrowStatus,
        array $pagination
    ): array {
        $conditions = [];
        $params = [];

        if ($typeId !== null) {
            $conditions[] = 'd.device_type_id = :device_type_id';
            $params['device_type_id'] = $typeId;
        }

        if ($keyword !== '') {
            // Escape ký tự đại diện; mỗi cột một placeholder vì native prepare không dùng lại tên.
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = "(d.code LIKE :keyword_code ESCAPE '!' OR d.name LIKE :keyword_name ESCAPE '!'"
                . " OR d.description LIKE :keyword_description ESCAPE '!')";
            $params['keyword_code'] = $pattern;
            $params['keyword_name'] = $pattern;
            $params['keyword_description'] = $pattern;
        }

        if ($available !== []) {
            $placeholders = [];
            foreach (array_values($available) as $index => $value) {
                $placeholder = 'available_' . $index;
                $placeholders[] = ':' . $placeholder;
                $params[$placeholder] = $value;
            }
            $conditions[] = 'd.available_flag IN (' . implode(', ', $placeholders) . ')';
        }

        // Chọn cả hai hoặc không chọn tình trạng nào thì không lọc theo tình trạng mượn.
        if (count($borrowStatus) === 1) {
            $conditions[] = $borrowStatus[0] === 'borrowed'
                ? 'EXISTS (SELECT 1 FROM transactions t WHERE t.device_id = d.id AND t.returned_date IS NULL)'
                : 'NOT EXISTS (SELECT 1 FROM transactions t WHERE t.device_id = d.id AND t.returned_date IS NULL)';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM devices d' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT d.id, d.code, d.name, d.description, d.available_flag, '
            . 'd.device_type_id AS type_id, dt.code AS type_code, dt.name AS type_name, '
            . '(SELECT di.file_name FROM device_images di WHERE di.device_id = d.id '
            . ' ORDER BY di.sort_order ASC, di.id ASC LIMIT 1) AS image, '
            . 'EXISTS (SELECT 1 FROM transactions t WHERE t.device_id = d.id AND t.returned_date IS NULL) AS is_borrowed, '
            . 'd.created, d.updated '
            . 'FROM devices d JOIN device_types dt ON dt.id = d.device_type_id'
            . $where . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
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
            'SELECT d.id, d.code, d.name, d.description, d.available_flag, '
            . 'd.device_type_id AS type_id, dt.code AS type_code, dt.name AS type_name, '
            . 'EXISTS (SELECT 1 FROM transactions t WHERE t.device_id = d.id AND t.returned_date IS NULL) AS is_borrowed, '
            . 'd.created, d.updated '
            . 'FROM devices d JOIN device_types dt ON dt.id = d.device_type_id WHERE d.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        $images = $this->db->prepare(
            'SELECT id, file_name, sort_order FROM device_images WHERE device_id = :id ORDER BY sort_order ASC, id ASC'
        );
        $images->execute(['id' => $id]);
        $item = $this->normalize($row);
        $item['images'] = array_map(static fn (array $image): array => [
            'id' => (int) $image['id'],
            'file_name' => (string) $image['file_name'],
            'sort_order' => (int) $image['sort_order'],
        ], $images->fetchAll());
        $item['image'] = $item['images'][0]['file_name'] ?? null;
        return $item;
    }

    public function findType(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, code, name FROM device_types WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'name' => (string) $row['name'],
        ];
    }

    /**
     * Kiểm tra trùng mã thiết bị; khi sửa thì bỏ qua chính bản ghi $excludeId.
     */
    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM devices WHERE code = :code';
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $excludeId;
        }
        $statement = $this->db->prepare($sql . ' LIMIT 1');
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    public function hasTransactions(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM transactions WHERE device_id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function isBorrowed(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM transactions WHERE device_id = :id AND returned_date IS NULL LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() !== false;
    }

    public function create(array $data): array
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'INSERT INTO devices (code, device_type_id, name, description, available_flag) '
                . 'VALUES (:code, :device_type_id, :name, :description, :available_flag)'
            );
            $statement->execute([
                'code' => $data['code'],
                'device_type_id' => $data['device_type_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'available_flag' => $data['available_flag'],
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->insertImages($id, $data['images'], 0);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
        return $this->find($id);
    }

    /**
     * Cập nhật thiết bị. Khóa dòng devices trước khi kiểm tra lại tình trạng mượn
     * để hai yêu cầu đồng thời không thể vừa mượn vừa sửa một thiết bị.
     *
     * Ảnh có id trong $data['delete_image_ids'] bị xóa khỏi DB (trả tên tệp trong deleted_files
     * để controller xóa tệp sau khi commit). Ảnh mới trong $data['images'] được thêm vào cuối
     * với sort_order = sort_order lớn nhất còn lại + 1.
     */
    public function update(int $id, array $data): array
    {
        $deletedFiles = [];
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM devices WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) {
                throw new ApiException(404, 'Không tìm thấy thiết bị.');
            }

            $borrowed = $this->db->prepare(
                'SELECT 1 FROM transactions WHERE device_id = :id AND returned_date IS NULL LIMIT 1'
            );
            $borrowed->execute(['id' => $id]);
            if ($borrowed->fetchColumn() !== false) {
                throw new ApiException(409, 'Thiết bị đang được mượn, không thể sửa.');
            }

            $statement = $this->db->prepare(
                'UPDATE devices SET code = :code, device_type_id = :device_type_id, name = :name, '
                . 'description = :description, available_flag = :available_flag, updated = CURRENT_TIMESTAMP '
                . 'WHERE id = :id'
            );
            $statement->execute([
                'code' => $data['code'],
                'device_type_id' => $data['device_type_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'available_flag' => $data['available_flag'],
                'id' => $id,
            ]);

            $images = $this->db->prepare(
                'SELECT id, file_name, sort_order FROM device_images WHERE device_id = :id '
                . 'ORDER BY sort_order ASC, id ASC FOR UPDATE'
            );
            $images->execute(['id' => $id]);
            $deleteIds = array_map('intval', $data['delete_image_ids'] ?? []);
            $deletedIds = [];
            $maxSortOrder = 0;
            foreach ($images->fetchAll() as $image) {
                $imageId = (int) $image['id'];
                if (in_array($imageId, $deleteIds, true)) {
                    $deletedIds[] = $imageId;
                    $deletedFiles[] = (string) $image['file_name'];
                    continue;
                }
                $maxSortOrder = max($maxSortOrder, (int) $image['sort_order']);
            }

            if ($deletedIds !== []) {
                $placeholders = implode(', ', array_fill(0, count($deletedIds), '?'));
                $delete = $this->db->prepare(
                    'DELETE FROM device_images WHERE device_id = ? AND id IN (' . $placeholders . ')'
                );
                $delete->execute(array_merge([$id], $deletedIds));
            }

            $this->insertImages($id, $data['images'] ?? [], $maxSortOrder);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        return ['item' => $this->find($id), 'deleted_files' => $deletedFiles];
    }

    /**
     * Thêm các ảnh mới vào cuối danh sách ảnh của thiết bị.
     *
     * @param string[] $fileNames
     */
    private function insertImages(int $deviceId, array $fileNames, int $maxSortOrder): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO device_images (device_id, file_name, sort_order) '
            . 'VALUES (:device_id, :file_name, :sort_order)'
        );
        $sortOrder = $maxSortOrder;
        foreach (array_values($fileNames) as $fileName) {
            $sortOrder++;
            $insert->execute([
                'device_id' => $deviceId,
                'file_name' => $fileName,
                'sort_order' => $sortOrder,
            ]);
        }
    }

    /**
     * Xóa thiết bị; device_images tự xóa theo khóa ngoại ON DELETE CASCADE.
     */
    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM devices WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    /**
     * Gợi ý mã kế tiếp: mã loại + (số lớn nhất trong các mã cùng loại + 1), 4 chữ số.
     */
    private function nextCode(string $typeCode, array $codes): ?string
    {
        $max = 0;
        foreach ($codes as $code) {
            if (!is_string($code) || strlen($code) !== 6 || substr($code, 0, 2) !== $typeCode) {
                continue;
            }
            $number = substr($code, 2);
            if (!ctype_digit($number)) {
                continue;
            }
            $max = max($max, (int) $number);
        }
        $next = $max + 1;
        if ($next > 9999) {
            return null;
        }
        return $typeCode . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['type_id'] = (int) $row['type_id'];
        $row['available_flag'] = (int) $row['available_flag'];
        $row['is_borrowed'] = (bool) $row['is_borrowed'];
        if (array_key_exists('image', $row)) {
            $row['image'] = $row['image'] === null || $row['image'] === '' ? null : (string) $row['image'];
        }
        return $row;
    }
}
