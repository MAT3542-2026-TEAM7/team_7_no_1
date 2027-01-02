<?php
declare(strict_types=1);

// No11 (NC) — [Admin] Thiết bị > Lịch sử mượn > Export CSV.
//
//   GET /app/controller/history_csv.php
//       params: q (mã hoặc tên thiết bị), borrower (tên hoặc email người mượn)
//       Xuất TẤT CẢ bản ghi thỏa bộ lọc (không phân trang), sắp xếp giống history.php.
//
// Chỉ admin. Chưa đăng nhập → 401, sai quyền → 403.

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/history_csv.php';

class HistoryCsvController
{
    private const HEADERS = [
        'STT',
        'Mã thiết bị',
        'Tên thiết bị',
        'Email người mượn',
        'Tên người mượn',
        'Phòng học',
        'Bắt đầu dự kiến',
        'Kết thúc dự kiến',
        'Thời điểm trả',
        'Ghi chú lúc mượn',
        'Ghi chú lúc trả',
        'Số ảnh lúc mượn',
        'Số ảnh lúc trả',
    ];

    public function __construct(private HistoryCsvModel $model)
    {
    }

    public function export(array $query): void
    {
        $deviceKeyword = search_keyword($query);
        $borrowerKeyword = $this->borrower_keyword($query);
        $rows = $this->model->rows($deviceKeyword, $borrowerKeyword);

        $fileName = 'borrow_history_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $output = fopen('php://output', 'w');
        if ($output === false) {
            throw new ApiException(500, 'Không xuất được tệp CSV.');
        }

        // UTF-8 BOM để Excel hiển thị đúng tiếng Việt.
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, self::HEADERS, ',', '"', '');
        foreach ($rows as $index => $row) {
            fputcsv($output, $this->csvRow($index + 1, $row), ',', '"', '');
        }
        fclose($output);
        exit;
    }

    /**
     * @return array<int, int|string>
     */
    private function csvRow(int $stt, array $row): array
    {
        return [
            $stt,
            $this->safeCell((string) $row['device_code']),
            $this->safeCell((string) $row['device_name']),
            $this->safeCell((string) $row['borrower_email']),
            $this->safeCell((string) $row['borrower_name']),
            $this->safeCell((string) $row['classroom_name']),
            $this->safeCell($this->formatDate($row['start_transaction_plan'])),
            $this->safeCell($this->formatDate($row['end_transaction_plan'])),
            $this->safeCell($this->formatDate($row['returned_date'])),
            $this->safeCell((string) ($row['borrow_note'] ?? '')),
            $this->safeCell((string) ($row['return_note'] ?? '')),
            (int) $row['borrow_image_count'],
            (int) $row['return_image_count'],
        ];
    }

    /**
     * Định dạng ngày giờ Y-m-d H:i; chưa trả (NULL) trả về chuỗi rỗng.
     */
    private function formatDate(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
        return $date === false ? '' : $date->format('Y-m-d H:i');
    }

    /**
     * Chống CSV injection: ô bắt đầu bằng =, +, - hoặc @ thì thêm dấu ' ở đầu.
     */
    private function safeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }
        return $value;
    }

    private function borrower_keyword(array $query): string
    {
        $value = $query['borrower'] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 100) {
            throw new ApiException(422, 'Từ khóa người mượn không hợp lệ.', [
                'borrower' => 'Từ khóa người mượn tối đa 100 ký tự.',
            ]);
        }
        return trim($value);
    }
}

// Chạy khi gọi trực tiếp: /app/controller/history_csv.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_admin(); // chỉ admin; chưa đăng nhập → 401, đang là user → 403
    require_method(['GET']);

    $controller = new HistoryCsvController(new HistoryCsvModel(db()));
    $controller->export($_GET);
}
