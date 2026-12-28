<?php
declare(strict_types=1);

namespace Tracelabs\Services;

use Tracelabs\Models\User;

final class DispatchPolicy
{
    /** First role is preferred; general investigators are a safe alternative. */
    public static function compatibleRoles(string $urgency): array
    {
        return match ($urgency) {
            'critical', 'support' => ['Incident Responder', 'Investigator'],
            'insider' => ['Threat Intel Analyst', 'Investigator'],
            'enterprise' => ['Investigator', 'Threat Intel Analyst'],
            'audit' => ['Investigator'],
            default => [],
        };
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
