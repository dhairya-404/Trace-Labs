<?php
declare(strict_types=1);

namespace Tracelabs\Models;

use Tracelabs\Core\Database;

class User
{
    /** Demo identities are local/test fixtures only, never public-host credentials. */
    public static function demoAccountsEnabled(): bool
    {
        return !\Tracelabs\Services\StaffAccess::enabled() && !getenv('VERCEL') && !getenv('VERCEL_URL') && in_array(strtolower((string)getenv('APP_ENV')), ['development', 'test'], true)
            && getenv('TRACELAB_ENABLE_DEMO_ACCOUNTS') === '1';
    }

    public static function isDemoIdentity(string $email): bool
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
        return in_array($domain, ['tracelab.local', 'tracelabs.local', 'mi6.gov'], true);
    }

    /** Staff permissions are provisioned by the deployment operator, not public signup. */
    private static function listed(int $userId, string $variable): bool
    {
        $ids = array_filter(array_map('trim', explode(',', (string)getenv($variable))),
            static fn(string $id): bool => ctype_digit($id) && (int)$id > 0);
        return $userId > 0 && in_array((string)$userId, $ids, true);
    }

    public static function intakeAuthority(int $userId): ?string
    {
        $user = self::findPublicById($userId);
        if (!$user || (!self::demoAccountsEnabled() && self::isDemoIdentity((string)$user['email']))) {
            return null;
        }
        if (\Tracelabs\Services\StaffAccess::enabled()) {
            if (!\Tracelabs\Services\StaffAccess::active($userId)) return null;
            $authority=\Tracelabs\Services\StaffAccess::authority($userId);
            if (in_array($authority,['ADMIN','SUPER_ADMIN'],true)) return 'Authorized Intake Administrator';
            return $user['role']==='Lead Examiner' ? 'Authorized Lead Examiner' : null;
        }
        if (self::listed($userId, 'TRACELAB_INTAKE_ADMIN_USER_IDS')) {
            return 'Administrator';
        }
        if ($user['role'] === 'Lead Examiner' && self::listed($userId, 'TRACELAB_INTAKE_LEAD_USER_IDS')) {
            return 'Authorized Lead Examiner';
        }
        return null;
    }

    public static function canAccessIntake(int $userId): bool
    {
        return self::intakeAuthority($userId) !== null;
    }

    public static function isDispatchOfficer(array $user): bool
    {
        if (\Tracelabs\Services\StaffAccess::enabled()) {
            return $user['role']==='Investigator' && \Tracelabs\Services\StaffAccess::authority((int)$user['id'])==='STAFF';
        }
        return self::listed((int)$user['id'], 'TRACELAB_INTAKE_OFFICER_USER_IDS')
            && $user['role'] === 'Investigator'
            && !self::canAccessIntake((int)$user['id'])
            && (self::demoAccountsEnabled() || !self::isDemoIdentity((string)$user['email']));
    }

    public static function findByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        $user = Database::fetch("SELECT * FROM users WHERE LOWER(email) = :email", ['email' => $clean]);
        if ($user) {
            return $user;
        }

        // Check cross-domain alias (tracelabs.local vs tracelab.local)
        if (self::demoAccountsEnabled() && str_ends_with($clean, '@tracelabs.local')) {
            $alt = str_replace('@tracelabs.local', '@tracelab.local', $clean);
            $user = Database::fetch("SELECT * FROM users WHERE LOWER(email) = :email", ['email' => $alt]);
        } elseif (self::demoAccountsEnabled() && str_ends_with($clean, '@tracelab.local')) {
            $alt = str_replace('@tracelab.local', '@tracelabs.local', $clean);
            $user = Database::fetch("SELECT * FROM users WHERE LOWER(email) = :email", ['email' => $alt]);
        }

        return $user ?: null;
    }

    public static function authenticate(string $identifier, string $password): ?array
    {
        $id = strtolower(trim($identifier));
        
        // 1. Direct match by email or alias
        $user = self::findByEmail($id);

        // Shorthand aliases exist only in the explicitly enabled local demo.
        if (self::demoAccountsEnabled() && !$user && !str_contains($id, '@')) {
            $aliases = [
                'analyst' => 'analyst@tracelab.local',
                'admin' => 'analyst@tracelab.local',
                'lead' => 'analyst@tracelab.local',
                'investigator' => 'analyst@tracelab.local',
                'responder' => 'responder@tracelab.local',
                'alex' => 'responder@tracelab.local',
                'intel' => 'intel@tracelab.local',
                'maya' => 'intel@tracelab.local',
                'auditor' => 'auditor@tracelab.local',
                'sarah' => 'auditor@tracelab.local',
            ];
            if (isset($aliases[$id])) {
                $user = self::findByEmail($aliases[$id]);
            }
        }

        if (!$user) {
            return null;
        }

        if (!self::demoAccountsEnabled() && self::isDemoIdentity((string)$user['email'])) {
            return null;
        }
        return password_verify($password, (string)$user['password_hash']) ? $user : null;
    }

    public static function create(array $data): int
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        $role = trim((string)($data['role'] ?? 'Investigator'));

        $hash = password_hash($password, PASSWORD_DEFAULT);

        Database::query(
            "INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :hash, :role)",
            [
                'name' => $name,
                'email' => $email,
                'hash' => $hash,
                'role' => $role
            ]
        );

        return (int)Database::lastInsertId();
    }

    public static function seedDefaultUser(): void
    {
        if (!self::demoAccountsEnabled()) {
            return;
        }
        $users = [
            // Lead Investigator (both tracelab and tracelabs aliases)
            [
                'name' => 'Lead Investigator',
                'email' => 'analyst@tracelab.local',
                'fixture_password' => 'tracelab2026',
                'role' => 'Lead Examiner'
            ],
            [
                'name' => 'Lead Investigator',
                'email' => 'analyst@tracelabs.local',
                'fixture_password' => 'tracelab2026',
                'role' => 'Lead Examiner'
            ],
            // Incident Responder
            [
                'name' => 'Alex Rivera',
                'email' => 'responder@tracelab.local',
                'fixture_password' => 'responder2026',
                'role' => 'Incident Responder'
            ],
            [
                'name' => 'Alex Rivera',
                'email' => 'responder@tracelabs.local',
                'fixture_password' => 'responder2026',
                'role' => 'Incident Responder'
            ],
            // Threat Intel Analyst
            [
                'name' => 'Dr. Maya Lin',
                'email' => 'intel@tracelab.local',
                'fixture_password' => 'intel2026',
                'role' => 'Threat Intel Analyst'
            ],
            [
                'name' => 'Dr. Maya Lin',
                'email' => 'intel@tracelabs.local',
                'fixture_password' => 'intel2026',
                'role' => 'Threat Intel Analyst'
            ],
            // Legal Auditor
            [
                'name' => 'Sarah Sterling, Esq.',
                'email' => 'auditor@tracelab.local',
                'fixture_password' => 'auditor2026',
                'role' => 'Legal Auditor'
            ],
            [
                'name' => 'Sarah Sterling, Esq.',
                'email' => 'auditor@tracelabs.local',
                'fixture_password' => 'auditor2026',
                'role' => 'Legal Auditor'
            ],
            // MI6 Demo Accounts (Isolated Detective's Desks)
            [
                'name' => 'James Bond (007)',
                'email' => 'analyst@mi6.gov',
                'fixture_password' => 'BondJamesBond.@007',
                'role' => 'Lead Examiner'
            ],
            [
                'name' => 'Q (Quartermaster)',
                'email' => 'q.branch@mi6.gov',
                'fixture_password' => 'Gadgets&Telemetry#07',
                'role' => 'Threat Intel Analyst'
            ],
            [
                'name' => 'Eve Moneypenny',
                'email' => 'moneypenny@mi6.gov',
                'fixture_password' => 'ClearanceLevel@Alpha9',
                'role' => 'Incident Responder'
            ],
            [
                'name' => 'M (Director)',
                'email' => 'm.director@mi6.gov',
                'fixture_password' => 'Directorate@MI6#2026',
                'role' => 'Faculty Evaluator'
            ]
        ];

        foreach ($users as $u) {
            $existing = Database::fetch("SELECT id, password_hash FROM users WHERE LOWER(email) = :email", ['email' => strtolower($u['email'])]);
            if (!$existing) {
                try {
                    Database::query(
                        "INSERT INTO users (name, email, password_hash, role)
                         VALUES (:name, :email, :hash, :role)",
                        [
                            'name' => $u['name'],
                            'email' => $u['email'],
                            'hash' => password_hash($u['fixture_password'], PASSWORD_DEFAULT),
                            'role' => $u['role']
                        ]
                    );
                } catch (\Throwable $e) {}
            } elseif (!password_verify($u['fixture_password'], (string)$existing['password_hash'])) {
                // Only local disposable demo fixtures are reset; hosted users never enter this method.
                Database::query("UPDATE users SET password_hash = :hash WHERE id = :id", [
                    'hash' => password_hash($u['fixture_password'], PASSWORD_DEFAULT),
                    'id' => $existing['id'],
                ]);
            }
        }
    }

    public static function getAllPublic(): array
    {
        $users = Database::fetchAll('SELECT id, name, email, role, created_at FROM users ORDER BY name, id');
        return array_values(array_filter($users, static fn(array $user): bool =>
            self::demoAccountsEnabled() || !self::isDemoIdentity($user['email'])
        ));
    }

    public static function findPublicById(int $id): ?array
    {
        return Database::fetch(
            "SELECT id, name, email, role FROM users WHERE id = :id",
            ['id' => $id]
        );
    }

    public static function getOnboardingCompleted(int $userId): bool
    {
        try {
            $row = Database::fetch("SELECT onboarding_completed FROM users WHERE id = :id", ['id' => $userId]);
            return !empty($row['onboarding_completed']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function setOnboardingCompleted(int $userId, bool $completed): void
    {
        Database::query(
            "UPDATE users SET onboarding_completed = :val WHERE id = :id",
            ['val' => $completed ? 1 : 0, 'id' => $userId]
        );
    }
}
