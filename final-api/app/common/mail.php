<?php
declare(strict_types=1);

// Gửi email bằng SMTP thật (Gmail hoặc máy chủ SMTP khác) — dùng chung cho cả nhóm.
//
// Cách dùng:
//     if (!send_mail($email, $subject, $body)) { ... báo lỗi, rollBack ... }
//
// Thông tin máy chủ và mật khẩu nằm trong config.local.php (không commit), xem config.local.example.php.
// Nội dung email là văn bản thường UTF-8. Lỗi chi tiết chỉ ghi vào error_log(), không trả ra màn hình.

/**
 * Cấu hình riêng của máy (config.local.php). Chưa có tệp thì trả về mảng rỗng.
 */
function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $file = __DIR__ . '/config.local.php';
    $loaded = is_file($file) ? require $file : [];
    $config = is_array($loaded) ? $loaded : [];
    return $config;
}

/**
 * Địa chỉ một trang của giao diện Vue, ví dụ frontend_url('/activate?token=...').
 */
function frontend_url(string $path = ''): string
{
    $base = (string) (app_config()['frontend_url'] ?? 'http://localhost:5173');
    return rtrim($base, '/') . $path;
}

/**
 * Gửi một email văn bản thường. Trả về true khi máy chủ SMTP đã nhận thư.
 * Thất bại (chưa cấu hình, sai mật khẩu, mất mạng...) thì ghi error_log() và trả về false.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    $config = app_config()['mail'] ?? null;
    if (!is_array($config) || trim((string) ($config['host'] ?? '')) === '') {
        error_log('mail: chưa cấu hình máy chủ SMTP trong app/common/config.local.php');
        return false;
    }
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        error_log('mail: địa chỉ người nhận không hợp lệ');
        return false;
    }

    try {
        smtp_send($config, $to, $subject, $body);
        return true;
    } catch (Throwable $exception) {
        // Chỉ ghi phản hồi của máy chủ, không ghi lệnh đã gửi (lệnh AUTH có mật khẩu).
        error_log('mail: gửi tới ' . $to . ' thất bại: ' . $exception->getMessage());
        return false;
    }
}

/**
 * Gửi thư qua một phiên SMTP: kết nối → EHLO → (STARTTLS) → AUTH LOGIN → MAIL / RCPT / DATA → QUIT.
 */
function smtp_send(array $config, string $to, string $subject, string $body): void
{
    $host = trim((string) $config['host']);
    $port = (int) ($config['port'] ?? 587);
    $encryption = strtolower(trim((string) ($config['encryption'] ?? 'tls')));
    $username = (string) ($config['username'] ?? '');
    $fromEmail = trim((string) ($config['from_email'] ?? '')) ?: $username;
    $fromName = (string) ($config['from_name'] ?? '');
    if (filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
        throw new RuntimeException('from_email chưa đúng định dạng');
    }

    $context = stream_context_create(['ssl' => [
        'verify_peer' => true,          // luôn kiểm tra chứng chỉ của máy chủ
        'verify_peer_name' => true,
        'peer_name' => $host,
    ]]);
    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errorCode, $errorText, 15, STREAM_CLIENT_CONNECT, $context);
    if ($socket === false) {
        throw new RuntimeException("không kết nối được {$host}:{$port} ({$errorText})");
    }
    stream_set_timeout($socket, 15);

    try {
        smtp_read($socket, [220]);
        smtp_command($socket, 'EHLO localhost', [250]);

        if ($encryption === 'tls') {
            smtp_command($socket, 'STARTTLS', [220]);
            $method = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            if (stream_socket_enable_crypto($socket, true, $method) !== true) {
                throw new RuntimeException('không bật được TLS (kiểm tra openssl.cafile trong php.ini)');
            }
            smtp_command($socket, 'EHLO localhost', [250]);
        }

        if ($username !== '') {
            smtp_command($socket, 'AUTH LOGIN', [334]);
            smtp_command($socket, base64_encode($username), [334]);
            smtp_command($socket, base64_encode((string) ($config['password'] ?? '')), [235]);
        }

        smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_command($socket, 'DATA', [354]);
        smtp_write($socket, smtp_message($fromEmail, $fromName, $to, $subject, $body) . "\r\n.");
        smtp_read($socket, [250]);

        smtp_write($socket, 'QUIT'); // thư đã được nhận; không cần chờ phản hồi của QUIT
    } finally {
        fclose($socket);
    }
}

/**
 * Nội dung thư theo chuẩn MIME. Tiêu đề và tên người gửi mã hóa UTF-8 (=?UTF-8?B?...?=),
 * phần thân mã hóa base64 nên không có dòng nào bắt đầu bằng dấu chấm.
 */
function smtp_message(string $fromEmail, string $fromName, string $to, string $subject, string $body): string
{
    $from = $fromName === ''
        ? '<' . $fromEmail . '>'
        : mb_encode_mimeheader($fromName, 'UTF-8', 'B', "\r\n") . ' <' . $fromEmail . '>';
    $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
    $body = str_replace(["\r\n", "\r"], "\n", $body);
    $body = str_replace("\n", "\r\n", $body);

    $headers = [
        'Date: ' . date('r'),
        'From: ' . $from,
        'To: <' . $to . '>',
        'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n"),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
}

/**
 * Gửi một lệnh rồi kiểm tra mã phản hồi.
 */
function smtp_command($socket, string $command, array $expected): string
{
    smtp_write($socket, $command);
    return smtp_read($socket, $expected);
}

function smtp_write($socket, string $data): void
{
    if (fwrite($socket, $data . "\r\n") === false) {
        throw new RuntimeException('mất kết nối tới máy chủ SMTP');
    }
}

/**
 * Đọc một phản hồi (có thể nhiều dòng dạng "250-...", dòng cuối "250 ...") và kiểm tra mã.
 */
function smtp_read($socket, array $expected): string
{
    $reply = '';
    while (($line = fgets($socket, 1024)) !== false) {
        $reply .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }
    $code = (int) substr($reply, 0, 3);
    if (!in_array($code, $expected, true)) {
        $info = stream_get_meta_data($socket);
        $reason = $reply === '' ? ($info['timed_out'] ? 'hết thời gian chờ' : 'không có phản hồi') : trim($reply);
        throw new RuntimeException('máy chủ SMTP trả về: ' . $reason);
    }
    return $reply;
}
