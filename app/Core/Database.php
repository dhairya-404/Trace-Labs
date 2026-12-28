<?php
declare(strict_types=1);

namespace Tracelabs\Core;

use PDO;
use RuntimeException;
use Tracelabs\Models\User;

final class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $db = self::connect();
            self::migrate($db);
            self::migrateRoleWorkspaces($db);
            self::migrateIntakeDispatch($db);
            self::migrateCaseMembers($db);
            if (\Tracelabs\Services\StaffAccess::enabled()) self::migrateStaffOnboarding($db);
            self::$instance = $db;
        }
        return self::$instance;
    }

    /** Read-only readiness probe. Never bootstrap a hosted database from GET /health. */
    public static function healthy(): bool
    {
        $config = (require __DIR__ . '/../../config/config.php')['db'];
        if ($config['driver'] === 'sqlite' && !getenv('VERCEL')) {
            return self::getConnection()->query('SELECT 1')->fetchColumn() === 1;
        }
        $db = self::connect();
        // Exercise the same transaction and statement lifecycle as a private request.
        // Never apply migrations, acquire write locks or read customer rows here.
        $db->beginTransaction();
        try {
            if ($db->query('SHOW transaction_read_only')->fetchColumn() !== 'off') {
                return false;
            }
            $db->exec('SET TRANSACTION READ ONLY');
            $db->query('SELECT id FROM users WHERE FALSE');
            $db->query('SELECT id FROM events WHERE FALSE');
            $db->query('SELECT bucket, attempts, reset_at FROM rate_limits WHERE FALSE');
            $db->query('SELECT id, docket_code FROM inquiries WHERE FALSE');
            $check = $db->prepare("SELECT has_table_privilege(?, 'INSERT')
                AND has_table_privilege('rate_limits', 'INSERT')
                AND has_table_privilege('rate_limits', 'UPDATE')");
            $check->execute(['inquiries']);
            $allowed = $check->fetchColumn();
            unset($check);
            return $allowed && $db->query('SELECT 1')->fetchColumn() === 1;
        } finally {
            $db->rollBack();
        }
    }

    private static function connect(): PDO
    {
        $config = (require __DIR__ . '/../../config/config.php')['db'];
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        if ($config['driver'] === 'pgsql') {
            $parts = parse_url($config['url']);
            if (!$parts || !in_array($parts['scheme'] ?? '', ['postgresql', 'postgres'], true) || empty($parts['host'])) {
                throw new RuntimeException('Invalid database configuration.');
            }
            $host = $parts['host'];
            $port = $parts['port'] ?? 5432;
            $name = rawurldecode(ltrim($parts['path'] ?? '', '/'));
            parse_str($parts['query'] ?? '', $query);
            $ssl = $query['sslmode'] ?? 'require';
            $local = in_array($host, ['127.0.0.1', 'localhost', '[::1]'], true);
            if (!$name || preg_match('/[;\s\x00]/', $name . $host)
                || (!in_array($ssl, ['require', 'verify-ca', 'verify-full'], true) && !($local && $ssl === 'disable'))) {
                throw new RuntimeException('Invalid database configuration.');
            }
            $dsn = "pgsql:host={$host};port={$port};dbname={$name};sslmode={$ssl};connect_timeout=5";
            // Use libpq parameter binding without session-scoped statement names.
            // A pooler can remap names and PDO's DEALLOCATE can abort the transaction.
            $options[PDO::PGSQL_ATTR_DISABLE_PREPARES] = true;
            return new PDO($dsn, rawurldecode($parts['user'] ?? ''), rawurldecode($parts['pass'] ?? ''), $options);
        }
        if (getenv('VERCEL') || getenv('VERCEL_URL')) {
            throw new RuntimeException('Persistent storage is required.');
        }
        $path = $config['database'];
        if ($path === '' || !is_dir(dirname($path)) || !is_writable(dirname($path))) {
            throw new RuntimeException('Local database path is unavailable.');
        }
        $db = new PDO('sqlite:' . $path, null, null, $options);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
        return $db;
    }

    private static function migrate(PDO $db): void
    {
        $pg = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $ready = $pg ? "SELECT to_regclass('public.active_findings')"
            : "SELECT 1 FROM sqlite_master WHERE type='view' AND name='active_findings'";
        if ($db->query($ready)->fetchColumn()) {
            return;
        }
        $db->beginTransaction();
        try {
            if ($pg) {
                $db->query('SELECT pg_advisory_xact_lock(86745291)');
            } else {
                $db->exec('CREATE TABLE IF NOT EXISTS schema_versions (version INTEGER PRIMARY KEY)');
            }
            if (!$db->query($ready)->fetchColumn()) {
                $fresh = !$db->query($pg ? "SELECT to_regclass('public.users')"
                    : "SELECT 1 FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
                $suffix = $pg ? '.pgsql.sql' : '.sql';
                self::applyScript($db, 'schema' . $suffix);
                // A legacy workspace with no recorded owner must never be granted to user 1.
                foreach ([
                    'investigations' => ['user_id' => 'INTEGER REFERENCES users(id)'],
                    'users' => ['onboarding_completed' => 'INTEGER NOT NULL DEFAULT 0'],
                    'inquiries' => ['assigned_user_id' => 'INTEGER', 'investigation_id' => 'INTEGER'],
                    'findings' => ['run_id' => 'VARCHAR(32)'],
                ] as $table => $columns) {
                    $existing = $pg ? [] : array_column($db->query("PRAGMA table_info($table)")->fetchAll(), 'name');
                    foreach ($columns as $column => $type) {
                        if (!in_array($column, $existing, true)) {
                            $ifMissing = $pg ? 'IF NOT EXISTS ' : '';
                            $db->exec("ALTER TABLE $table ADD COLUMN $ifMissing$column $type");
                        }
                    }
                }
                self::applyScript($db, 'analysis.sql');
                if ($fresh && User::demoAccountsEnabled()) {
                    self::applyScript($db, 'seed' . $suffix);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /** Additive upgrade for existing databases, independent of the analysis migration. */
    private static function migrateRoleWorkspaces(PDO $db): void
    {
        $pg = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $ready = $pg ? "SELECT to_regclass('public.role_workflow_records')"
            : "SELECT 1 FROM sqlite_master WHERE type='table' AND name='role_workflow_records'";
        if ($db->query($ready)->fetchColumn()) {
            return;
        }
        $db->beginTransaction();
        try {
            if ($pg) {
                $db->query('SELECT pg_advisory_xact_lock(86745292)');
            }
            self::applyScript($db, 'role-workspaces.sql');
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /** Add a dispatch event ledger without modifying historical inquiries or evidence. */
    private static function migrateIntakeDispatch(PDO $db): void
    {
        $pg = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $ready = $pg ? "SELECT to_regclass('public.intake_dispatch_events')"
            : "SELECT 1 FROM sqlite_master WHERE type='table' AND name='intake_dispatch_events'";
        if ($db->query($ready)->fetchColumn()) return;
        $db->beginTransaction();
        try {
            if ($pg) $db->query('SELECT pg_advisory_xact_lock(86745293)');
            self::applyScript($db, 'intake-dispatch.sql');
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /** Add case-specific access grants without granting any historical case automatically. */
    private static function migrateCaseMembers(PDO $db): void
    {
        $pg = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $ready = $pg ? "SELECT to_regclass('public.case_members')"
            : "SELECT 1 FROM sqlite_master WHERE type='table' AND name='case_members'";
        if ($db->query($ready)->fetchColumn()) return;
        $db->beginTransaction();
        try {
            if ($pg) $db->query('SELECT pg_advisory_xact_lock(86745294)');
            self::applyScript($db, 'case-members.sql');
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /** Opt-in additive staff schema; never touch it in legacy deployments. */
    private static function migrateStaffOnboarding(PDO $db): void
    {
        $pg = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
        $ready = $pg ? "SELECT to_regclass('public.staff_activity')"
            : "SELECT 1 FROM sqlite_master WHERE type='table' AND name='staff_activity'";
        if ($db->query($ready)->fetchColumn()) return;
        $db->beginTransaction();
        try {
            if ($pg) $db->query('SELECT pg_advisory_xact_lock(86745295)');
            self::applyScript($db, 'staff-onboarding.sql');
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    private static function applyScript(PDO $db, string $file): void
    {
        $sql = file_get_contents(__DIR__ . '/../../database/' . $file);
        if (!$sql) {
            throw new RuntimeException('Schema file is unavailable.');
        }
        $db->exec($sql);
    }

    /** Serialize a workspace's short write transactions on either supported driver. */
    public static function lockInvestigation(int $id): void
    {
        $db = self::getConnection();
        if (!$db->inTransaction()) {
            throw new \LogicException('A write transaction is required.');
        }
        \Tracelabs\Services\StaffAccess::lockChanges();
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            self::query('SELECT id FROM investigations WHERE id = ? FOR UPDATE', [$id]);
        } else {
            self::query('UPDATE investigations SET updated_at = updated_at WHERE id = ?', [$id]);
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
