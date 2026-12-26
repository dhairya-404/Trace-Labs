<?php
declare(strict_types=1);

namespace Tracelabs\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../../config/config.php';
            $dbConfig = $config['db'];

            try {
                if ($dbConfig['driver'] === 'pgsql') {
                    $parts = parse_url((string)$dbConfig['url']);
                    if ($parts === false || empty($parts['host'])) {
                        throw new PDOException('Invalid DATABASE_URL format.');
                    }
                    $host = $parts['host'];
                    $port = $parts['port'] ?? 5432;
                    $dbName = ltrim($parts['path'] ?? '', '/');
                    $user = isset($parts['user']) ? urldecode($parts['user']) : '';
                    $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
                    parse_str($parts['query'] ?? '', $queryParams);
                    $sslmode = $queryParams['sslmode'] ?? 'require';

                    $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslmode}";
                    self::$instance = new PDO($dsn, $user, $pass);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                    self::initializePostgresSchema(self::$instance);
                } elseif ($dbConfig['driver'] === 'sqlite') {
                    $dbPath = $dbConfig['database'];
                    $dbDir = dirname($dbPath);
                    if (!is_dir($dbDir)) {
                        mkdir($dbDir, 0777, true);
                    }
                    $isNew = !file_exists($dbPath);

                    self::$instance = new PDO("sqlite:" . $dbPath);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    self::$instance->exec('PRAGMA foreign_keys = ON;');

                    if ($isNew || filesize($dbPath) === 0) {
                        self::initializeSchema(self::$instance);
                    } else {
                        self::ensureMigrations(self::$instance);
                    }
                } else {
                    $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['database']};charset={$dbConfig['charset']}";
                    self::$instance = new PDO($dsn, $dbConfig['user'], $dbConfig['password']);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                error_log('TraceLab DB connection error: ' . $e->getMessage());
                http_response_code(503);
                die("Service temporarily unavailable.");
            }
        }

        return self::$instance;
    }

    private static function initializePostgresSchema(PDO $pdo): void
    {
        $flagFile = sys_get_temp_dir() . '/.tl_pg_ready_v3_' . hash('sha256', (string)(getenv('DATABASE_URL') ?: getenv('POSTGRES_URL')));
        if (file_exists($flagFile)) {
            return;
        }
        $exists = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
        if (!$exists) {
            $schemaFile = __DIR__ . '/../../database/schema.pgsql.sql';
            $seedFile = __DIR__ . '/../../database/seed.pgsql.sql';
            if (file_exists($schemaFile)) {
                $pdo->exec((string)file_get_contents($schemaFile));
            }
            if (\Tracelabs\Models\User::demoAccountsEnabled() && file_exists($seedFile)) {
                $pdo->exec((string)file_get_contents($seedFile));
            }
        }
        @file_put_contents($flagFile, '1');
    }

    private static function initializeSchema(PDO $pdo): void
    {
        $schemaFile = __DIR__ . '/../../database/schema.sql';
        $seedFile = __DIR__ . '/../../database/seed.sql';

        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            $pdo->exec($sql);
        }

        if (\Tracelabs\Models\User::demoAccountsEnabled() && file_exists($seedFile)) {
            $seedSql = file_get_contents($seedFile);
            $pdo->exec($seedSql);
        }
    }

    /**
     * Apply idempotent schema migrations for existing SQLite databases.
     */
    private static function ensureMigrations(PDO $pdo): void
    {
        try {
            $cols = $pdo->query("PRAGMA table_info(investigations)")->fetchAll(PDO::FETCH_ASSOC);
            $hasUserId = false;
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'user_id') {
                    $hasUserId = true;
                    break;
                }
            }
            if (!$hasUserId) {
                $pdo->exec("ALTER TABLE investigations ADD COLUMN user_id INTEGER NOT NULL DEFAULT 1");
            }

            $userCols = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
            $hasOnboarding = false;
            foreach ($userCols as $col) {
                if (($col['name'] ?? '') === 'onboarding_completed') {
                    $hasOnboarding = true;
                    break;
                }
            }
            if (!$hasOnboarding) {
                $pdo->exec("ALTER TABLE users ADD COLUMN onboarding_completed INTEGER NOT NULL DEFAULT 0");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
                bucket VARCHAR(128) PRIMARY KEY,
                attempts INTEGER NOT NULL DEFAULT 0,
                reset_at INTEGER NOT NULL
            )");
        } catch (\Throwable $e) {
            // Ignore if table doesn't exist yet
        }
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $res = self::query($sql, $params)->fetch();
        return $res ?: null;
    }

    public static function lastInsertId(): string
    {
        return self::getConnection()->lastInsertId();
    }
}
