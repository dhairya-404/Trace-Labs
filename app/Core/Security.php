<?php
declare(strict_types=1);

namespace Tracelabs\Core;

class Security
{
    private const SESSION_IDLE_TIMEOUT = 7200; // 2 hours
    private const COOKIE_SESSION_NAME = 'tl_sess';

    private static function sessionSecret(): string
    {
        $envSecret = getenv('APP_SECRET');
        if (is_string($envSecret) && strlen($envSecret) >= 32) {
            return $envSecret;
        }
        // Serverless instances need a stable, cryptographically random secret.
        // Never derive one from public project paths or identifiers.
        static $secret = null;
        if ($secret !== null) {
            return $secret;
        }
        $scope = (string)getenv('VERCEL_PROJECT_ID') . ':' . (string)getenv('VERCEL_ENV');
        $key = 'session_v2_' . hash('sha256', $scope);
        $db = Database::getConnection();
        $db->exec("CREATE TABLE IF NOT EXISTS app_runtime_secrets (secret_key VARCHAR(96) PRIMARY KEY, secret_value VARCHAR(128) NOT NULL)");
        $stmt = $db->prepare("SELECT secret_value FROM app_runtime_secrets WHERE secret_key = :key");
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();
        if (!is_string($value)) {
            $insert = $db->prepare("INSERT INTO app_runtime_secrets (secret_key, secret_value) VALUES (:key, :value) ON CONFLICT (secret_key) DO NOTHING");
            $insert->execute(['key' => $key, 'value' => bin2hex(random_bytes(32))]);
            $stmt->execute(['key' => $key]);
            $value = $stmt->fetchColumn();
        }
        if (!is_string($value) || strlen($value) < 32) {
            throw new \RuntimeException('Secure session configuration is unavailable.');
        }
        return $secret = $value;
    }

    private static function isServerlessCookieMode(): bool
    {
        return PHP_SAPI !== 'cli' && (
            !empty($_SERVER['VERCEL'])
            || !empty($_SERVER['HTTP_X_VERCEL_ID'])
            || (bool)getenv('VERCEL')
            || (bool)getenv('VERCEL_URL')
        );
    }

    public static function syncSessionCookie(): void
    {
        if (!self::isServerlessCookieMode() || headers_sent()) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $payload = base64_encode((string)json_encode($_SESSION ?? [], JSON_UNESCAPED_SLASHES));
        $sig = hash_hmac('sha256', $payload, self::sessionSecret());
        setcookie(self::COOKIE_SESSION_NAME, $payload . '.' . $sig, [
            'expires' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function clearSessionCookie(): void
    {
        if (!self::isServerlessCookieMode() || headers_sent()) {
            return;
        }
        setcookie(self::COOKIE_SESSION_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function ensureSession(): void
    {
        static $cookieRestored = false;
        if (self::isServerlessCookieMode() && !$cookieRestored) {
            $cookieRestored = true;
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            $raw = $_COOKIE[self::COOKIE_SESSION_NAME] ?? '';
            if (is_string($raw) && str_contains($raw, '.')) {
                [$payload, $sig] = explode('.', $raw, 2);
                $expected = hash_hmac('sha256', $payload, self::sessionSecret());
                if (hash_equals($expected, $sig)) {
                    $decoded = json_decode((string)base64_decode($payload, true), true);
                    if (is_array($decoded)) {
                        $_SESSION = $decoded;
                    }
                }
            }
        } elseif (!self::isServerlessCookieMode() && session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) == 443)
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            ini_set('session.use_strict_mode', '1');
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            $now = time();
            if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > self::SESSION_IDLE_TIMEOUT) {
                $_SESSION = [];
                self::clearSessionCookie();
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
                return;
            }
            $_SESSION['last_activity'] = $now;
            self::syncSessionCookie();
        }
    }

    public static function csrfToken(): string
    {
        self::ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            self::syncSessionCookie();
        }
        return (string)$_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::ensureSession();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($sessionToken === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    public static function isSafeRedirectPath(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }
        if ($path[0] !== '/' || str_starts_with($path, '//') || str_starts_with($path, '/\\')) {
            return false;
        }
        if (preg_match('/[\r\n\0]/', $path)) {
            return false;
        }
        return true;
    }

    /**
     * SQLite-backed rate limiter for auth endpoints.
     * Returns true if allowed, false if rate-limited.
     */
    public static function checkRateLimit(string $bucket, int $maxAttempts = 10, int $windowSeconds = 300): bool
    {
        try {
            $now = time();
            $row = Database::fetch("SELECT attempts, reset_at FROM rate_limits WHERE bucket = :bucket", ['bucket' => $bucket]);
            if (!$row || (int)$row['reset_at'] <= $now) {
                Database::query(
                    "INSERT INTO rate_limits (bucket, attempts, reset_at) VALUES (:bucket, 1, :reset_at)
                     ON CONFLICT(bucket) DO UPDATE SET attempts = 1, reset_at = :reset_at",
                    ['bucket' => $bucket, 'reset_at' => $now + $windowSeconds]
                );
                return true;
            }
            if ((int)$row['attempts'] >= $maxAttempts) {
                return false;
            }
            Database::query(
                "UPDATE rate_limits SET attempts = attempts + 1 WHERE bucket = :bucket",
                ['bucket' => $bucket]
            );
            return true;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function resetRateLimit(string $bucket): void
    {
        try {
            Database::query("DELETE FROM rate_limits WHERE bucket = :bucket", ['bucket' => $bucket]);
        } catch (\Throwable $e) {
        }
    }
}
