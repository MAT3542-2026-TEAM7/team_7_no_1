<?php
declare(strict_types=1);

require_once __DIR__ . '/history.php';

// Model Export CSV lịch sử mượn: dùng cùng điều kiện lọc và sắp xếp với HistoryModel,
// nhưng lấy toàn bộ bản ghi (không phân trang) kèm ghi chú và số ảnh mỗi loại.
class HistoryCsvModel extends HistoryModel
{
    public function rows(string $deviceKeyword, string $borrowerKeyword): array
    {
        [$from, $where, $params] = $this->queryParts($deviceKeyword, $borrowerKeyword);

        $statement = $this->db->prepare(
            'SELECT d.code AS device_code, d.name AS device_name, '
            . 'u.email AS borrower_email, u.name AS borrower_name, c.name AS classroom_name, '
            . 't.start_transaction_plan, t.end_transaction_plan, t.returned_date, '
            . 't.borrow_note, t.return_note, '
            . '(SELECT COUNT(*) FROM transaction_images ti '
            . ' WHERE ti.transaction_id = t.id AND ti.type = 1) AS borrow_image_count, '
            . '(SELECT COUNT(*) FROM transaction_images ti '
            . ' WHERE ti.transaction_id = t.id AND ti.type = 2) AS return_image_count'
            . $from . $where . ' ORDER BY t.id DESC'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->execute();

        return array_map(static function (array $row): array {
            $row['borrow_image_count'] = (int) $row['borrow_image_count'];
            $row['return_image_count'] = (int) $row['return_image_count'];
            return $row;
        }, $statement->fetchAll());
    }
}
