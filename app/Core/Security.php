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
        return PHP_SAPI !== 'cli' && (getenv('VERCEL') || getenv('VERCEL_URL'));
    }

    private static function cookieOptions(): array
    {
        return [
            'path' => '/',
            'secure' => (bool)getenv('VERCEL') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    private static function sessionKey(string $token): string
    {
        return hash_hmac('sha256', $token, self::sessionSecret());
    }

    private static function csrfCookie(): string
    {
        return self::cookieOptions()['secure'] ? '__Host-tl_csrf' : 'tl_csrf';
    }

    /** Anonymous pages use a random double-submit token and require no database writes. */
    public static function syncSessionCookie(): void
    {
        if (!self::isServerlessCookieMode() || headers_sent()) {
            return;
        }
        $options = self::cookieOptions();
        if (empty($_SESSION['user_id'])) {
            setcookie(self::csrfCookie(), $_SESSION['csrf_token'], $options);
            return;
        }
        self::clearSessionCookie();
        $token = bin2hex(random_bytes(32));
        Database::query('INSERT INTO hosted_sessions (session_key, user_id, csrf_token, expires_at)
            VALUES (?, ?, ?, ?)', [
                self::sessionKey($token), $_SESSION['user_id'], $_SESSION['csrf_token'], time() + self::SESSION_IDLE_TIMEOUT
            ]);
        if (\Tracelabs\Services\StaffAccess::enabled()) {
            Database::query('INSERT INTO staff_session_versions(session_key,version) VALUES(?,?)',
                [self::sessionKey($token),(int)($_SESSION['staff_version'] ?? 0)]);
        }
        setcookie(self::COOKIE_SESSION_NAME, $token, $options);
    }

    public static function clearSessionCookie(): void
    {
        if (!self::isServerlessCookieMode()) {
            return;
        }
        $token = $_COOKIE[self::COOKIE_SESSION_NAME] ?? '';
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)) {
            Database::query('DELETE FROM hosted_sessions WHERE session_key = ?', [self::sessionKey($token)]);
        }
        if (!headers_sent()) {
            $options = self::cookieOptions() + ['expires' => time() - 3600];
            setcookie(self::COOKIE_SESSION_NAME, '', $options);
            setcookie(self::csrfCookie(), '', $options);
        }
    }

    public static function ensureSession(): void
    {
        static $started = false;
        if ($started) {
            return;
        }
        $started = true;
        $now = time();
        if (self::isServerlessCookieMode()) {
            $_SESSION = [];
            $csrf = $_COOKIE[self::csrfCookie()] ?? '';
            if (is_string($csrf) && preg_match('/^[a-f0-9]{64}$/D', $csrf)) {
                $_SESSION['csrf_token'] = $csrf;
            }
            $token = $_COOKIE[self::COOKIE_SESSION_NAME] ?? '';
            if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
                return;
            }
            $key = self::sessionKey($token);
            $row = Database::fetch('SELECT s.user_id, s.csrf_token, u.name, u.role, u.email
                FROM hosted_sessions s JOIN users u ON u.id = s.user_id
                WHERE s.session_key = ? AND s.expires_at > ?', [$key, $now]);
            if (!$row || \Tracelabs\Models\User::isDemoIdentity($row['email'])) {
                self::clearSessionCookie();
                $_SESSION = [];
                return;
            }
            $staffVersion = null;
            if (\Tracelabs\Services\StaffAccess::enabled()) {
                $staffVersion = Database::fetch('SELECT version FROM staff_session_versions WHERE session_key=?',[$key])['version'] ?? null;
                if ($staffVersion === null || !\Tracelabs\Services\StaffAccess::validSession((int)$row['user_id'],(int)$staffVersion)) {
                    self::clearSessionCookie(); $_SESSION=[]; return;
                }
            }
            $_SESSION = ['user_id' => (int)$row['user_id'], 'user_name' => $row['name'],
                'user_role' => $row['role'], 'csrf_token' => $row['csrf_token'], 'last_activity' => $now, 'staff_version' => $staffVersion === null ? null : (int)$staffVersion];
            Database::query('UPDATE hosted_sessions SET expires_at = ? WHERE session_key = ?', [$now + self::SESSION_IDLE_TIMEOUT, $key]);
            return;
        }
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_set_cookie_params(self::cookieOptions() + ['lifetime' => 0]);
            ini_set('session.use_strict_mode', '1');
            session_start();
        }
        if (isset($_SESSION['user_id'])) {
            $user = \Tracelabs\Models\User::findPublicById((int)$_SESSION['user_id']);
            if (!$user || !\Tracelabs\Services\StaffAccess::validSession((int)$_SESSION['user_id'],$_SESSION['staff_version'] ?? null) || (!\Tracelabs\Models\User::demoAccountsEnabled() && \Tracelabs\Models\User::isDemoIdentity($user['email']))
                || $now - (int)($_SESSION['last_activity'] ?? 0) >= self::SESSION_IDLE_TIMEOUT) {
                $_SESSION = [];
                session_regenerate_id(true);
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
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $path) || preg_match('~^/(?:%2f|%5c)~i', $path)) {
            return false;
        }
        return true;
    }

    /** One conditional write prevents concurrent requests from sharing an allowance. */
    public static function checkRateLimit(string $bucket, int $maxAttempts = 10, int $windowSeconds = 300): bool
    {
        $now = time();
        $stmt = Database::query(
            'INSERT INTO rate_limits (bucket, attempts, reset_at) VALUES (?, 1, ?)
             ON CONFLICT(bucket) DO UPDATE SET
                attempts = CASE WHEN rate_limits.reset_at <= ? THEN 1 ELSE rate_limits.attempts + 1 END,
                reset_at = CASE WHEN rate_limits.reset_at <= ? THEN excluded.reset_at ELSE rate_limits.reset_at END
             WHERE rate_limits.reset_at <= ? OR rate_limits.attempts < ?
             RETURNING attempts',
            [$bucket, $now + $windowSeconds, $now, $now, $now, $maxAttempts]
        );
        return $stmt->fetchColumn() !== false;
    }

    public static function resetRateLimit(string $bucket): void
    {
        Database::query("DELETE FROM rate_limits WHERE bucket = :bucket", ['bucket' => $bucket]);
    }
}
