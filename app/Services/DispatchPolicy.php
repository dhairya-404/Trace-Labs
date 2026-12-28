<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Models\User;

final class DispatchPolicy
{
    /** Every new docket goes to a primary Investigator. Specialists join that case later. */
    public static function compatibleRoles(string $urgency): array
    {
        return in_array($urgency,['critical','support','insider','enterprise','audit'],true) ? ['Investigator'] : [];
    }

    public static function permits(string $urgency, array $officer): bool
    {
        return User::isDispatchOfficer($officer)
            && in_array($officer['role'], self::compatibleRoles($urgency), true);
    }

    public static function rank(string $urgency, array $officers): array
    {
        $roles = self::compatibleRoles($urgency);
        $matches = array_values(array_filter($officers, static fn(array $u): bool =>
            in_array($u['role'], $roles, true)));
        usort($matches, static fn(array $a, array $b): int =>
            [array_search($a['role'], $roles), (int)$a['active_dockets'], (int)$a['id']]
            <=> [array_search($b['role'], $roles), (int)$b['active_dockets'], (int)$b['id']]);
        return $matches;
    }
}
