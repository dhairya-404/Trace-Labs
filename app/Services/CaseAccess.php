<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;
use Tracelabs\Models\User;

/** Scope access to a specific owner or explicit, active grant with the actual account role. */
final class CaseAccess
{
    /** Trusted SQL alias, two positional parameters, both the signed-in account ID. */
    public static function predicate(string $alias = 'i'): string
    {
        return "({$alias}.user_id=? OR EXISTS (
            SELECT 1 FROM case_members cm JOIN users cu ON cu.id=cm.user_id
            WHERE cm.investigation_id={$alias}.id AND cm.user_id=? AND cm.revoked_at IS NULL
            AND cm.role=cu.role))";
    }

    public static function canRead(int $case, int $uid): bool
    {
        return StaffAccess::active($uid) && (bool)Database::fetch('SELECT i.id FROM investigations i WHERE i.id=? AND '.self::predicate(),[$case,$uid,$uid]);
    }

    public static function canWrite(int $case, int $uid): bool
    {
        return (User::findPublicById($uid)['role'] ?? null) === 'Investigator' && self::canRead($case,$uid);
    }

    /** Called only inside an investigation write transaction, after its lock. */
    public static function assertWriter(int $case, int $uid): void
    {
        if (!self::canWrite($case,$uid)) throw new CaseAccessDenied('Investigation access is no longer available.');
    }

    public static function canManage(array $case, int $uid): bool
    {
        return StaffAccess::active($uid) && (int)$case['user_id'] === $uid && RoleProfile::isPublicRole((string)(User::findPublicById($uid)['role'] ?? ''));
    }

    /** Exact identifier only; no search suggestions, aliases or account directory. */
    public static function recipient(string $email, string $role, int $uid): ?array
    {
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !RoleProfile::isPublicRole($role)) return null;
        $user = Database::fetch('SELECT id,name,email,role FROM users WHERE LOWER(email)=?', [strtolower($email)]);
        if (!$user || !StaffAccess::active((int)$user['id']) || (int)$user['id']===$uid || $user['role']!==$role
            || (!User::demoAccountsEnabled() && User::isDemoIdentity($user['email']))) return null;
        return $user;
    }

    /** Owner-only access-management metadata. Dormant grants remain visible so their
     * owner can revoke them; this listing never grants the recipient actual access.
     */
    public static function members(int $case): array
    {
        $rows=Database::fetchAll('SELECT cm.user_id,cm.role,cm.granted_at,u.name,u.email,u.role AS current_role
            FROM case_members cm JOIN users u ON u.id=cm.user_id
            WHERE cm.investigation_id=? AND cm.revoked_at IS NULL ORDER BY cm.role,u.name,cm.user_id',[$case]);
        foreach ($rows as &$row) {
            $row['active']=$row['role']===$row['current_role'] && StaffAccess::active((int)$row['user_id']);
            unset($row['current_role']);
        }
        unset($row);
        return $rows;
    }

    /** Caller holds the case lock, so only one active lead can be assigned at a time. */
    public static function grant(int $case, int $owner, array $recipient): bool
    {
        if (!StaffAccess::active($owner) || !StaffAccess::active((int)$recipient['id'])) return false;
        if ($recipient['role']==='Lead Examiner') {
            if ((User::findPublicById($owner)['role']??null)==='Lead Examiner'
                || Database::fetch("SELECT cm.user_id FROM case_members cm JOIN users u ON u.id=cm.user_id AND u.role=cm.role
                    WHERE cm.investigation_id=? AND cm.revoked_at IS NULL AND cm.role='Lead Examiner' AND cm.user_id<>?",
                    [$case,(int)$recipient['id']])) return false;
        }
        Database::query('INSERT INTO case_members(investigation_id,user_id,role,granted_by)
            VALUES(?,?,?,?) ON CONFLICT(investigation_id,user_id) DO UPDATE
            SET role=excluded.role,granted_by=excluded.granted_by,granted_at=CURRENT_TIMESTAMP,grant_version=case_members.grant_version+1,revoked_at=NULL
            WHERE case_members.revoked_at IS NOT NULL OR case_members.role<>excluded.role',
            [$case,(int)$recipient['id'],$recipient['role'],$owner]);
        return true;
    }

    public static function revoke(int $case, int $member): bool
    {
        return Database::query('UPDATE case_members SET revoked_at=CURRENT_TIMESTAMP
            WHERE investigation_id=? AND user_id=? AND revoked_at IS NULL',[$case,$member])->rowCount()===1;
    }
}
