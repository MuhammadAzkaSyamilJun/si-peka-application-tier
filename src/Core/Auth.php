<?php
namespace App\Core;

class Auth {
    private static function getSecret(): string {
        return (string) ($_ENV['JWT_SECRET'] ?? $_ENV['APP_SECRET'] ?? $_ENV['APP_KEY'] ?? 'sipeka-secret-key-2026');
    }

    public static function generateToken(array $user): string {
        $idUser = (int) ($user['id'] ?? $user['id_user'] ?? 0);
        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'sub'       => $idUser,
            'id_user'   => $idUser,
            'username'  => (string) ($user['username'] ?? ''),
            'nama_role' => (string) ($user['nama_role'] ?? ''),
            'akses_kas' => (bool) ($user['akses_kas'] ?? false),
            'iat'       => time(),
            'exp'       => time() + 86400,
        ]));
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", self::getSecret(), true)
        );
        return "{$header}.{$payload}.{$signature}";
    }

    public static function issueToken(array $user): string {
        return self::generateToken($user);
    }

    public static function parseToken(?string $token): ?array {
        if ($token === null || trim($token) === '') {
            return null;
        }
        $parts = explode('.', trim($token));
        if (count($parts) === 3) {
            [$header, $payload, $signature] = $parts;
            $expected = self::base64UrlEncode(
                hash_hmac('sha256', "{$header}.{$payload}", self::getSecret(), true)
            );
            if (!hash_equals($expected, $signature)) {
                return null;
            }
            $decoded = json_decode(self::base64UrlDecode($payload), true);
            if (!is_array($decoded)) {
                return null;
            }
            if (isset($decoded['exp']) && (int) $decoded['exp'] < time()) {
                return null;
            }
            return $decoded;
        }
        if (count($parts) === 2) {
            [$b64, $sig] = $parts;
            $expected = hash_hmac('sha256', $b64, self::getSecret());
            if (!hash_equals($expected, $sig)) {
                return null;
            }
            $decoded = json_decode(self::base64UrlDecode($b64), true);
            if (!is_array($decoded) || (isset($decoded['exp']) && (int) $decoded['exp'] < time())) {
                return null;
            }
            return $decoded;
        }
        return null;
    }

    public static function decodeBearerToken(): ?array {
        return self::parseToken(self::getBearerToken());
    }

    public static function getBearerToken(): ?string {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        if ($authHeader === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $authHeader = (string) $value;
                    break;
                }
            }
        }

        if ($authHeader !== null && preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    public static function requireKasAccess(): void {
        // 1. Cek Bearer token jika dikirim (misal dari hasil login)
        $token = self::getBearerToken();
        if ($token !== null) {
            $claims = self::parseToken($token);
            if ($claims !== null) {
                if (!empty($claims['akses_kas'])) {
                    return;
                }
                Response::json(false, 'Akses ditolak: Modul Kas khusus Panitia/Bendahara (akses_kas = FALSE)', null, 403);
            }
        }

        // 2. Fallback cek header X-Akses-Kas (digunakan oleh Java client ApiClient)
        $aksesKas = $_SERVER['HTTP_X_AKSES_KAS'] ?? null;

        if ($aksesKas === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'X-Akses-Kas') === 0) {
                    $aksesKas = $value;
                    break;
                }
            }
        }

        $normalized = strtolower(trim((string) ($aksesKas ?? '0')));
        if ($normalized !== '1' && $normalized !== 'true') {
            Response::json(false, 'Akses ditolak: Modul Kas khusus Panitia/Bendahara (akses_kas = FALSE)', null, 403);
        }
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
