<?php
namespace App\Core;

class Request {
    public static function json(): array {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Decode JSON request body safely into an associative array.
     */
    public static function jsonBody(): array {
        return self::json();
    }

    /**
     * Extract limit and offset from query parameters (supports page+limit or offset+limit).
     */
    public static function pagination(int $defaultLimit = 50, int $maxLimit = 500): array {
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : $defaultLimit;
        $limit = $limit > 0 ? min($limit, $maxLimit) : $defaultLimit;

        if (isset($_GET['offset'])) {
            $offset = max(0, (int) $_GET['offset']);
        } elseif (isset($_GET['page'])) {
            $page = max(1, (int) $_GET['page']);
            $offset = ($page - 1) * $limit;
        } else {
            $offset = 0;
        }

        return [$limit, $offset];
    }

    /**
     * Resolve positive integer ID from path param, request body, or query string.
     */
    public static function resolveId(int|string|null $pathId, array $body = [], array $bodyKeys = ['id']): int {
        if ($pathId !== null && $pathId !== '') {
            return ctype_digit((string) $pathId) ? (int) $pathId : 0;
        }
        foreach ($bodyKeys as $key) {
            if (isset($body[$key]) && is_numeric($body[$key])) {
                return (int) $body[$key];
            }
        }
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            return (int) $_GET['id'];
        }
        return 0;
    }
}
