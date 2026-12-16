<?php
declare(strict_types=1);

namespace Tracelabs\Core;

class Security
{
    private const SESSION_IDLE_TIMEOUT = 7200; // 2 hours

    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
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
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
                return;
            }
            $_SESSION['last_activity'] = $now;
        }
    }

    public static function csrfToken(): string
    {
        self::ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
