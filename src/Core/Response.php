<?php
namespace App\Core;

class Response {
    public static function json(bool $success, string $message, mixed $data = null, int $statusCode = 200): void {
        if (ob_get_length()) ob_clean();
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function databaseError(\PDOException $e, string $contextMessage = 'Kesalahan database'): void {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            self::json(false, "{$contextMessage}: data duplikat sudah ada", null, 409);
        }
        if ($driverCode === 1451) {
            self::json(false, "{$contextMessage}: data masih direferensikan oleh data lain", null, 409);
        }
        if ($driverCode === 1452) {
            self::json(false, "{$contextMessage}: referensi ID terkait tidak ditemukan", null, 400);
        }
        self::json(false, "{$contextMessage}: " . $e->getMessage(), null, 500);
    }
}
