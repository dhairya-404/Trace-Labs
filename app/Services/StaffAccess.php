<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Core\Database;
use Tracelabs\Models\User;

/** Account activation is not an investigation permission. Never infer admin from role or signup. */
final class StaffAccess
{
    public static function enabled(): bool { return getenv('TRACELAB_STAFF_MODE') === '1'; }

    /** The deployment operator must pin an existing identity, email AND creation cutoff. */
    private static function configuredOwner(array $user): bool
    {
        $id = (string)getenv('TRACELAB_SUPER_ADMIN_USER_ID');
        $email = strtolower(trim((string)getenv('TRACELAB_SUPER_ADMIN_EMAIL')));
        $cutoff = (string)getenv('TRACELAB_SUPER_ADMIN_CREATED_BEFORE');
        if (!ctype_digit($id) || (int)$id < 1 || !filter_var($email,FILTER_VALIDATE_EMAIL)
            || User::isDemoIdentity($email) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$cutoff)) return false;
        $created = strtotime((string)($user['created_at'] ?? '') . ' UTC');
        $before = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$cutoff,new \DateTimeZone('UTC'));
        return $created !== false && $before !== false && $before->format('Y-m-d\TH:i:s\Z')===$cutoff
            && $created < $before->getTimestamp()
            && (int)$user['id'] === (int)$id && strtolower((string)$user['email']) === $email
            && RoleProfile::isPublicRole((string)$user['role']);
    }

    private static function validOwnerConfiguration(): bool
    {
        $id = (string)getenv('TRACELAB_SUPER_ADMIN_USER_ID');
        if (!ctype_digit($id) || (int)$id<1) return false;
        $user=Database::fetch('SELECT id,email,role,created_at FROM users WHERE id=?',[(int)$id]);
        return $user !== null && self::configuredOwner($user);
    }

    private static function row(int $uid): ?array
    {
        return Database::fetch('SELECT m.*,u.email,u.role,u.created_at FROM staff_memberships m JOIN users u ON u.id=m.user_id WHERE m.user_id=?',[$uid]);
    }

    /** A configuration mismatch or role drift fails closed. */
    public static function membership(int $uid): ?array
    {
        if (!self::enabled() || $uid <= 0 || !self::validOwnerConfiguration()) return null;
        $row = self::row($uid);
        if (!$row || $row['state'] !== 'ACTIVE' || $row['approved_role'] !== $row['role']
            || !RoleProfile::isPublicRole((string)$row['role']) || User::isDemoIdentity($row['email'])) return null;
        if ($row['authority'] === 'SUPER_ADMIN' && !self::configuredOwner(['id'=>$uid]+$row)) return null;
        return $row;
    }

    public static function active(int $uid): bool
    {
        if (!self::enabled()) return true;
        $row=self::membership($uid);
        if (!$row) return false;
        // An in-flight request cannot resume a session invalidated by staff changes.
        return (int)($_SESSION['user_id']??0)!==$uid || (int)$row['version']===($_SESSION['staff_version']??null);
    }
    public static function authority(int $uid): ?string { return self::membership($uid)['authority'] ?? null; }
    public static function canManage(int $uid): bool { return self::active($uid) && in_array(self::authority($uid),['ADMIN','SUPER_ADMIN'],true); }
    public static function validSession(int $uid, mixed $version): bool
    {
        if (!self::enabled()) return true;
        $row = self::membership($uid);
        return $row !== null && is_int($version) && (int)$row['version'] === $version;
    }

    /** Acquire before case or docket mutations to serialize against activation changes. */
    public static function lockChanges(): void
    {
        if (!self::enabled()) return;
        if (!Database::getConnection()->inTransaction()) throw new \LogicException('Staff change lock requires a transaction.');
        Database::query('UPDATE staff_lock SET id=id WHERE id=1');
    }

    /** Serialize admin mutations and invitation redemption, including validation after waiting. */
    private static function locked(callable $action): mixed
    {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            self::lockChanges();
            $result=$action();
            $db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    private static function record(int $actor, ?int $target, string $action): void
    {
        Database::query('INSERT INTO staff_activity(id,actor_id,target_id,action) VALUES(?,?,?,?)',
            [bin2hex(random_bytes(16)),$actor,$target,$action]);
    }

    /** Call only after password authentication; not a signup or anonymous bootstrap. */
    public static function onAuthenticated(array $user): ?array
    {
        if (!self::enabled()) return null;
        $uid=(int)$user['id'];
        if (self::configuredOwner($user)) {
            self::locked(static function() use ($uid,$user) {
                $row=self::row($uid);
                if (!$row) {
                    Database::query("INSERT INTO staff_memberships(user_id,state,authority,approved_role,updated_by) VALUES(?,'ACTIVE','SUPER_ADMIN',?,?)",[$uid,$user['role'],$uid]);
                    self::record($uid,$uid,'BOOTSTRAP_OWNER');
                }
                // A previously approved staff member can become the pinned owner only
                // through explicit deployment configuration and valid credentials.
                elseif ($row['authority'] !== 'SUPER_ADMIN' && $row['approved_role'] === $user['role']) {
                    Database::query("UPDATE staff_memberships SET state='ACTIVE',authority='SUPER_ADMIN',approved_role=?,version=version+1,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE user_id=?",[$user['role'],$uid,$uid]);
                    self::record($uid,$uid,'BOOTSTRAP_OWNER');
                }
            });
        }
        return self::membership($uid);
    }

    public static function invite(int $actor,string $email,string $role): ?string
    {
        if (!self::enabled() || !self::validEmail($email) || !RoleProfile::isPublicRole($role)) return null;
        return self::locked(static function() use ($actor,$email,$role) {
            if (!self::canManage($actor) || User::findByEmail($email)) return null;
            // Only one outstanding invitation for each new identity.
            Database::query('UPDATE staff_invites SET revoked_at=CURRENT_TIMESTAMP WHERE email=? AND consumed_at IS NULL AND revoked_at IS NULL',[$email]);
            $token=bin2hex(random_bytes(32));
            Database::query('INSERT INTO staff_invites(token_hash,email,role,created_by,expires_at) VALUES(?,?,?,?,?)',
                [hash('sha256',$token),$email,$role,$actor,time()+86400]);
            self::record($actor,null,'INVITE_CREATED');
            return $token;
        });
    }

    public static function validEmail(string $email): bool
    {
        return $email === strtolower(trim($email)) && strlen($email)<=128
            && filter_var($email,FILTER_VALIDATE_EMAIL)!==false && !User::isDemoIdentity($email);
    }

    /** Never trust the posted role; the exact token/email pair determines it. */
    public static function redeem(string $token,string $email,string $name,string $password): ?array
    {
        if (!self::enabled() || !preg_match('/^[a-f0-9]{64}$/D',$token) || !self::validEmail($email)) return null;
        return self::locked(static function() use ($token,$email,$name,$password) {
            $hash=hash('sha256',$token);
            $invite=Database::fetch('SELECT * FROM staff_invites WHERE token_hash=?',[$hash]);
            if (!$invite || $invite['email']!==$email || $invite['revoked_at']!==null || $invite['consumed_at']!==null
                || (int)$invite['expires_at']<=time() || !self::canManage((int)$invite['created_by']) || User::findByEmail($email)) return null;
            $id=User::create(['email'=>$email,'name'=>$name,'password'=>$password,'role'=>$invite['role']]);
            Database::query("INSERT INTO staff_memberships(user_id,state,authority,approved_role,updated_by) VALUES(?,'ACTIVE','STAFF',?,?)",
                [$id,$invite['role'],(int)$invite['created_by']]);
            Database::query('UPDATE staff_invites SET consumed_at=CURRENT_TIMESTAMP WHERE token_hash=?',[$hash]);
            self::record((int)$invite['created_by'],$id,'INVITE_REDEEMED');
            return ['id'=>$id,'name'=>$name,'role'=>$invite['role'],'version'=>1];
        });
    }

    /** Revoke by exact recipient; plaintext token never reappears. */
    public static function revokeInvite(int $actor,string $email): bool
    {
        if (!self::enabled() || !self::validEmail($email)) return false;
        return self::locked(static function() use($actor,$email){
            if (!self::canManage($actor)) return false;
            $n=Database::query('UPDATE staff_invites SET revoked_at=CURRENT_TIMESTAMP WHERE email=? AND consumed_at IS NULL AND revoked_at IS NULL',[$email])->rowCount();
            if ($n) self::record($actor,null,'INVITE_REVOKED');
            return $n>0;
        });
    }

    /** Existing account ownership must be verified by the operator outside the app. */
    public static function change(int $actor,string $email,string $action,string $expectedRole): bool
    {
        if (!self::enabled() || !self::validEmail($email)) return false;
        return self::locked(static function() use ($actor,$email,$action,$expectedRole) {
            $authority=self::authority($actor);
            if (!self::canManage($actor) || !in_array($authority,['ADMIN','SUPER_ADMIN'],true)) return false;
            $user=User::findByEmail($email);
            if (!$user || (int)$user['id']===$actor || strtolower($user['email'])!==$email || $user['role']!==$expectedRole
                || !RoleProfile::isPublicRole($user['role']) || self::configuredOwner($user)) return false;
            $uid=(int)$user['id']; $row=self::row($uid);
            if (($row['authority']??null)==='SUPER_ADMIN') return false;
            if (($row['authority']??null)==='ADMIN' && $authority!=='SUPER_ADMIN') return false;
            switch ($action) {
                case 'APPROVE':
                    if ($row && ($row['state']==='ACTIVE' || $row['authority']!=='STAFF')) return false;
                    if (!$row) {
                        Database::query("INSERT INTO staff_memberships(user_id,state,authority,approved_role,updated_by) VALUES(?,'ACTIVE','STAFF',?,?)",[$uid,$user['role'],$actor]);
                    } else {
                        // No role changes via onboarding. Explicit reapproval cannot silently bless drift.
                        if ($row['approved_role']!==$user['role']) return false;
                        Database::query("UPDATE staff_memberships SET state='ACTIVE',version=version+1,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE user_id=?",[$actor,$uid]);
                    }
                    // Legacy case assignments are not silently restored upon first approval/reactivation.
                    Database::query('UPDATE case_members SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL',[$uid]);
                    break;
                case 'SUSPEND':
                    if (!$row || $row['state']!=='ACTIVE' || $row['authority']!=='STAFF') return false;
                    Database::query("UPDATE staff_memberships SET state='SUSPENDED',version=version+1,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE user_id=?",[$actor,$uid]);
                    Database::query('UPDATE case_members SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL',[$uid]);
                    Database::query('UPDATE staff_invites SET revoked_at=CURRENT_TIMESTAMP WHERE created_by=? AND revoked_at IS NULL AND consumed_at IS NULL',[$uid]);
                    break;
                case 'APPOINT_ADMIN':
                case 'REVOKE_ADMIN':
                    if ($authority!=='SUPER_ADMIN' || !$row || $row['state']!=='ACTIVE' || $row['approved_role']!==$user['role']) return false;
                    $promote=$action==='APPOINT_ADMIN';
                    if ($row['authority']!==($promote?'STAFF':'ADMIN')) return false;
                    Database::query('UPDATE staff_memberships SET authority=?,version=version+1,updated_by=?,updated_at=CURRENT_TIMESTAMP WHERE user_id=?',
                        [$promote?'ADMIN':'STAFF',$actor,$uid]);
                    if (!$promote) Database::query('UPDATE staff_invites SET revoked_at=CURRENT_TIMESTAMP WHERE created_by=? AND revoked_at IS NULL AND consumed_at IS NULL',[$uid]);
                    break;
                default: return false;
            }
            self::record($actor,$uid,$action);
            return true;
        });
    }

    public static function directory(int $actor): array
    {
        if (!self::canManage($actor)) return [];
        $rows=Database::fetchAll("SELECT u.id,u.name,u.email,u.role,m.authority,m.state,m.approved_role FROM users u LEFT JOIN staff_memberships m ON u.id=m.user_id ORDER BY u.name,u.id");
        if (self::authority($actor)==='SUPER_ADMIN') return $rows;
        // Ordinary administrators only manage ordinary staff; never expose protected identities.
        $owner=(int)getenv('TRACELAB_SUPER_ADMIN_USER_ID');
        return array_values(array_filter($rows,static fn(array $r): bool =>
            (int)$r['id']!==$owner && !in_array($r['authority'],['ADMIN','SUPER_ADMIN'],true)));
    }

    public static function pendingInvites(int $actor): array
    {
        if (!self::canManage($actor)) return [];
        return Database::fetchAll('SELECT email,role,expires_at FROM staff_invites WHERE consumed_at IS NULL AND revoked_at IS NULL AND expires_at>? ORDER BY email',[time()]);
    }
}
